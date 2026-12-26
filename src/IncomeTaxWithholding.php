<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum IncomeTaxWithholding: string
{
    case Company = 'company';
    case Individual = 'individual';

    public function rate(): int
    {
        return match ($this) {
            self::Company => 5,
            self::Individual => 10,
        };
    }

    public function article(): string
    {
        return match ($this) {
            self::Company => 'CGI, art. 19-IV-A',
            self::Individual => 'CGI, art. 73-II-B-8°',
        };
    }

    public function label(?string $locale = null): string
    {
        return trans("morocco-business-kit::withholding.income_tax.{$this->value}", locale: $locale);
    }
}
