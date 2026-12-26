<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum TvaWithholding: string
{
    case WithCertificate = 'with_certificate';
    case WithoutCertificate = 'without_certificate';

    public function rate(): int
    {
        return match ($this) {
            self::WithCertificate => 75,
            self::WithoutCertificate => 100,
        };
    }

    public function article(): string
    {
        return match ($this) {
            self::WithCertificate => 'CGI, art. 117-V',
            self::WithoutCertificate => 'CGI, art. 117-IV et 117-V',
        };
    }

    public function label(?string $locale = null): string
    {
        return trans("morocco-business-kit::withholding.tva.{$this->value}", locale: $locale);
    }
}
