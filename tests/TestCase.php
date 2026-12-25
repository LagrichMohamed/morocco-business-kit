<?php

namespace LagrichMohamed\MoroccoBusinessKit\Tests;

use Illuminate\Foundation\Application;
use LagrichMohamed\MoroccoBusinessKit\MoroccoBusinessKitServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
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
            McpServiceProvider::class,
            MoroccoBusinessKitServiceProvider::class,
        ];
    }
}
