<?php

namespace LagrichMohamed\MoroccoBusinessKit;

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
}
