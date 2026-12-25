<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use Laravel\Mcp\Facades\Mcp;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MoroccoBusinessKitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('morocco-business-kit')
            ->hasTranslations();
    }

    public function packageBooted(): void
    {
        Mcp::local('morocco-business-kit', MoroccoBusinessServer::class);
    }
}
