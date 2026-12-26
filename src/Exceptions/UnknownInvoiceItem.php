<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;

class UnknownInvoiceItem extends InvalidArgumentException
{
    public static function named(string $key): self
    {
        $keys = implode(', ', array_column(InvoiceItem::cases(), 'value'));

        return new self("\"{$key}\" is not an invoice item. Use only these keys: {$keys}.");
    }
}
