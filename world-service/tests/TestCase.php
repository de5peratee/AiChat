<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Docker передаёт env из .env/секретов в окружение процесса; PHPUnit <env force>
     * пишет в $_ENV, а Laravel читает $_SERVER первым (ServerConstAdapter). Синхронизируем,
     * чтобы тесты шли с тестовыми настройками (testing / sqlite / array / *_test DB),
     * а не с боевыми значениями контейнера.
     */
    public function createApplication()
    {
        foreach ($_ENV as $key => $value) {
            if (is_string($value)) {
                $_SERVER[$key] = $value;
            }
        }

        return parent::createApplication();
    }
}
