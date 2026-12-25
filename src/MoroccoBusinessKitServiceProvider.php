<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use LagrichMohamed\MoroccoBusinessKit\Commands\MoroccoBusinessKitCommand;

class MoroccoBusinessKitServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('morocco-business-kit')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_migration_table_name_table')
            ->hasCommand(MoroccoBusinessKitCommand::class);
    }
}
