<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();

        return $row !== null ? $row->value : $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $val = static::getValue($key);

        return $val !== null && is_numeric($val) ? (int) $val : $default;
    }

    public static function setValue(
        string $key,
        mixed $value,
        string $group = 'general',
        ?string $description = null
    ): self {
        $payload = [
            'value' => $value !== null ? (string) $value : null,
            'group' => $group,
        ];

        if ($description !== null) {
            $payload['description'] = $description;
        }

        return static::updateOrCreate(['key' => $key], $payload);
    }
}

