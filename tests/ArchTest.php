<?php

use LagrichMohamed\MoroccoBusinessKit\MoroccoBusinessKitServiceProvider;

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('only the MCP server needs laravel/mcp')
    ->expect('Laravel\Mcp')
    ->toOnlyBeUsedIn(['LagrichMohamed\MoroccoBusinessKit\Mcp', MoroccoBusinessKitServiceProvider::class]);

it('marks every support class as internal', function (string $class) {
    expect((new ReflectionClass("LagrichMohamed\\MoroccoBusinessKit\\Support\\{$class}"))->getDocComment())
        ->toContain('@internal');
})->with(array_map(
    fn (string $file) => basename($file, '.php'),
    glob(__DIR__.'/../src/Support/*.php'),
));
