<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssue;
use RuntimeException;

class InvalidTvaDeductions extends RuntimeException
{
    /** @var array<int, TvaDeductionIssue> */
    public array $errors = [];

    /** @param array<int, TvaDeductionIssue> $errors */
    public static function withErrors(array $errors): self
    {
        $first = $errors[0];
        $place = $first->line === null ? $first->field : "line {$first->line}, {$first->field}";

        $exception = new self(sprintf(
            'The file cannot be made. Number of errors: %d. The first one is at %s: %s',
            count($errors),
            $place,
            $first->message(),
        ));

        $exception->errors = $errors;

        return $exception;
    }
}
