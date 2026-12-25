<?php

namespace LagrichMohamed\MoroccoBusinessKit\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \LagrichMohamed\MoroccoBusinessKit\MoroccoBusinessKit
 */
class MoroccoBusinessKit extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LagrichMohamed\MoroccoBusinessKit\MoroccoBusinessKit::class;
    }
}
