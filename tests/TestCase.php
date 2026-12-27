<?php

namespace DynamikaSolucoesWeb\Utilitarios\Tests;

use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function defineEnvironment($app): void
    {
        $app['config']->set(['app.key' => 'base64:' . base64_encode(str_repeat('k', 32)), 'database.default' => 'testing']);
    }
}
