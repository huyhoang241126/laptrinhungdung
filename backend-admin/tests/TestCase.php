<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * An toàn: RefreshDatabase chạy migrate:fresh (xóa mọi bảng). Chỉ cho phép chạy
     * trên database có tên kết thúc bằng "_test" (ltapp_test), tuyệt đối không phải ltapp.
     */
    protected function setUpTraits()
    {
        $name = (string) $this->app['config']->get('database.connections.'.$this->app['config']->get('database.default').'.database');

        if ($name !== ':memory:' && ! str_ends_with($name, '_test')) {
            throw new \RuntimeException("Từ chối chạy test trên database '{$name}'. Dùng database có hậu tố _test (vd. ltapp_test).");
        }

        return parent::setUpTraits();
    }
}
