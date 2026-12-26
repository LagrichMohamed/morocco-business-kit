<?php

namespace LagrichMohamed\MoroccoBusinessKit;

class TvaDeductionIssue
{
    public function __construct(
        public ?int $line,
        public string $field,
        public TvaDeductionIssueCode $code,
    ) {}

    public function message(?string $locale = null): string
    {
        return $this->code->message($locale);
    }
}
