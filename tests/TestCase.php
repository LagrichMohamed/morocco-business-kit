<?php

namespace LagrichMohamed\MoroccoBusinessKit\Tests;

use Illuminate\Foundation\Application;
use LagrichMohamed\MoroccoBusinessKit\MoroccoBusinessKitServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            MoroccoBusinessKitServiceProvider::class,
        ];
    }
}
