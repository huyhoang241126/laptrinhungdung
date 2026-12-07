<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ProductOptionService
{
    /**
     * Kiểm tra tính hợp lệ của bộ tùy chọn cho 1 dòng món và tính tổng giá cộng thêm từ CSDL.
     * Tuyệt đối không tin giá từ client.
     *
     * @param  array<int, int|string>|null  $rawOptionIds
     * @return array{
     *     extra_price_total: int,
     *     signature: string,
     *     snapshots: array<int, array{option_id: int, group_name: string, option_name: string, extra_price: int}>
     * }
     */
    public function resolveOptionsForItem(
        Product $product,
        ?array $rawOptionIds,
        bool $optionKeyProvided
    ): array {
        $product->loadMissing(['activeOptionGroups.activeOptions']);

        /** @var Collection<int, ProductOptionGroup> $activeGroups */
        $activeGroups = $product->activeOptionGroups;

        if ($optionKeyProvided) {
            $normalizedIds = array_map(static fn ($id) => (int) $id, $rawOptionIds ?? []);
            $uniqueIds = array_values(array_unique($normalizedIds));

            if (count($normalizedIds) !== count($uniqueIds)) {
                throw ValidationException::withMessages([
                    'option_ids' => ['Không được chọn trùng lặp cùng một tùy chọn trên một dòng món.'],
                ]);
            }

            $selectedOptions = collect();
            if (! empty($uniqueIds)) {
                $foundOptions = ProductOption::with('group')
                    ->whereIn('id', $uniqueIds)
                    ->get()
                    ->keyBy('id');

                foreach ($uniqueIds as $requestedId) {
                    /** @var ProductOption|null $opt */
                    $opt = $foundOptions->get($requestedId);

                    if (
                        ! $opt
                        || ! $opt->is_active
                        || ! $opt->group
                        || ! $opt->group->is_active
                        || (int) $opt->group->product_id !== (int) $product->id
                    ) {
                        throw ValidationException::withMessages([
                            'option_ids' => ["Tùy chọn đã chọn không hợp lệ hoặc không thuộc món \"{$product->name}\"."],
                        ]);
                    }

                    $selectedOptions->push($opt);
                }
            }

            $groupedSelections = $selectedOptions->groupBy('group_id');

            foreach ($activeGroups as $group) {
                $count = $groupedSelections->get($group->id, collect())->count();
                $minRequired = $this->effectiveMin($group);
                $maxAllowed = $this->effectiveMax($group);

                if ($count < $minRequired) {
                    throw ValidationException::withMessages([
                        'option_ids' => ["Vui lòng chọn tối thiểu {$minRequired} tùy chọn cho nhóm bắt buộc \"{$group->name}\" của món \"{$product->name}\"."],
                    ]);
                }

                if ($count > $maxAllowed) {
                    throw ValidationException::withMessages([
                        'option_ids' => ["Nhóm \"{$group->name}\" của món \"{$product->name}\" chỉ cho phép chọn tối đa {$maxAllowed} tùy chọn."],
                    ]);
                }
            }

            return $this->buildResolutionPayload($selectedOptions);
        }

        // Trường hợp request kế thừa không gửi khóa option_ids:
        // Tự động áp dụng các tùy chọn is_default của từng nhóm; nếu nhóm bắt buộc không đủ default thì vẫn từ chối 422.
        $defaultSelections = collect();

        foreach ($activeGroups as $group) {
            $minRequired = $this->effectiveMin($group);
            $maxAllowed = $this->effectiveMax($group);

            $defaults = $group->activeOptions
                ->where('is_default', true)
                ->values();

            if ($group->type === 'single' && $defaults->count() > 1) {
                $defaults = $defaults->take(1);
            } elseif ($defaults->count() > $maxAllowed) {
                $defaults = $defaults->take($maxAllowed);
            }

            if ($defaults->count() < $minRequired) {
                throw ValidationException::withMessages([
                    'option_ids' => ["Vui lòng chọn tùy chọn bắt buộc cho nhóm \"{$group->name}\" của món \"{$product->name}\"."],
                ]);
            }

            foreach ($defaults as $opt) {
                $opt->setRelation('group', $group);
                $defaultSelections->push($opt);
            }
        }

        return $this->buildResolutionPayload($defaultSelections);
    }

    protected function effectiveMin(ProductOptionGroup $group): int
    {
        if ($group->is_required) {
            return max(1, (int) $group->min_select);
        }

        return max(0, (int) $group->min_select);
    }

    protected function effectiveMax(ProductOptionGroup $group): int
    {
        if ($group->type === 'single') {
            return 1;
        }

        $max = (int) $group->max_select;

        return $max > 0 ? $max : PHP_INT_MAX;
    }

    /**
     * @param  Collection<int, ProductOption>  $options
     * @return array{
     *     extra_price_total: int,
     *     signature: string,
     *     snapshots: array<int, array{option_id: int, group_name: string, option_name: string, extra_price: int}>
     * }
     */
    protected function buildResolutionPayload(Collection $options): array
    {
        $sortedForDisplay = $options->sort(function (ProductOption $a, ProductOption $b): int {
            return ((int) ($a->group?->sort_order ?? 0) <=> (int) ($b->group?->sort_order ?? 0))
                ?: ((int) $a->group_id <=> (int) $b->group_id)
                ?: ((int) $a->sort_order <=> (int) $b->sort_order)
                ?: ((int) $a->id <=> (int) $b->id);
        })->values();

        $sortedIds = $options->pluck('id')
            ->map(static fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $extraTotal = 0;
        $snapshots = [];

        foreach ($sortedForDisplay as $opt) {
            $extra = max(0, (int) $opt->extra_price);
            $extraTotal += $extra;

            $snapshots[] = [
                'option_id' => (int) $opt->id,
                'group_name' => (string) ($opt->group?->name ?? ''),
                'option_name' => (string) $opt->name,
                'extra_price' => $extra,
            ];
        }

        return [
            'extra_price_total' => $extraTotal,
            'signature' => implode(',', $sortedIds),
            'snapshots' => $snapshots,
        ];
    }
}
