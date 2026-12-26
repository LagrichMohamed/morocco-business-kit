<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use Illuminate\Support\Str;

class InvoiceCheck
{
    /** @param array<int, InvoiceItem> $missing */
    protected function __construct(
        protected array $missing,
    ) {}

    /** @param array<string, mixed> $invoice */
    public static function for(
        array $invoice,
        bool $clientIsBusiness = true,
        bool $tvaExempt = false,
        bool $sellerInTradeRegister = true,
    ): self {
        $required = array_filter(
            InvoiceItem::cases(),
            fn (InvoiceItem $item) => match ($item->condition()) {
                InvoiceCondition::ClientIsBusiness => $clientIsBusiness,
                InvoiceCondition::SellerInTradeRegister => $sellerInTradeRegister,
                InvoiceCondition::TvaCharged => ! $tvaExempt,
                InvoiceCondition::TvaExempt => $tvaExempt,
                null => true,
            },
        );

        return new self(
            missing: array_values(array_filter(
                $required,
                fn (InvoiceItem $item) => self::isBlank($invoice[$item->value] ?? null),
            )),
        );
    }

    public function isComplete(): bool
    {
        return $this->missing === [];
    }

    /** @return array<int, InvoiceItem> */
    public function missing(): array
    {
        return $this->missing;
    }

    protected static function isBlank(mixed $value): bool
    {
        if (is_string($value)) {
            return Str::trim($value) === '';
        }

        return $value === null || $value === [];
    }
}
