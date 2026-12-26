<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaRate;
use LagrichMohamed\MoroccoBusinessKit\Ice;
use LagrichMohamed\MoroccoBusinessKit\TvaDeduction;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssue;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductionIssueCode;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

/** @internal */
class TvaDeductionsCheck
{
    /** @param array<int, TvaDeduction> $lines */
    public function __construct(
        protected string $taxId,
        protected TvaRegime $regime,
        protected int $year,
        protected int $period,
        protected array $lines,
    ) {}

    /** @return array<int, TvaDeductionIssue> */
    public function errors(): array
    {
        $issues = $this->issues(null, $this->declarationErrors());

        foreach ($this->lines as $index => $line) {
            array_push($issues, ...$this->issues($index + 1, $this->lineErrors($line)));
        }

        return $issues;
    }

    /** @return array<int, TvaDeductionIssue> */
    public function warnings(): array
    {
        $issues = [];
        $payments = [];

        foreach ($this->lines as $index => $line) {
            array_push($issues, ...$this->issues($index + 1, $this->lineWarnings($line)));

            $keys = $this->paymentKeys($line);

            if (array_intersect_key($payments, $keys) !== []) {
                $issues[] = new TvaDeductionIssue($index + 1, 'invoiceNumber', TvaDeductionIssueCode::DuplicateInvoice);
            }

            $payments += $keys;
        }

        return $issues;
    }

    /**
     * @param  iterable<string, TvaDeductionIssueCode>  $codes
     * @return array<int, TvaDeductionIssue>
     */
    protected function issues(?int $line, iterable $codes): array
    {
        $issues = [];

        foreach ($codes as $field => $code) {
            $issues[] = new TvaDeductionIssue($line, $field, $code);
        }

        return $issues;
    }

    /** @return iterable<string, TvaDeductionIssueCode> */
    protected function declarationErrors(): iterable
    {
        if (! ctype_digit($this->taxId)) {
            yield 'taxId' => TvaDeductionIssueCode::InvalidTaxId;
        }

        if ($this->year < 2000 || $this->year > 2099) {
            yield 'year' => TvaDeductionIssueCode::InvalidYear;
        }

        if ($this->hasPeriod()) {
            return;
        }

        if ($this->regime === TvaRegime::Monthly) {
            yield 'month' => TvaDeductionIssueCode::InvalidMonth;

            return;
        }

        yield 'quarter' => TvaDeductionIssueCode::InvalidQuarter;
    }

    /** @return iterable<string, TvaDeductionIssueCode> */
    protected function lineErrors(TvaDeduction $line): iterable
    {
        $required = [
            'invoiceNumber' => TvaDeductionIssueCode::MissingInvoiceNumber,
            'description' => TvaDeductionIssueCode::MissingDescription,
            'supplierName' => TvaDeductionIssueCode::MissingSupplierName,
        ];

        foreach ($required as $field => $code) {
            if ($line->$field === '') {
                yield $field => $code;
            }
        }

        if ($line->supplierTaxId === '' && $line->supplierIce === '') {
            yield 'supplierTaxId' => TvaDeductionIssueCode::MissingSupplierId;
        }

        foreach ([...array_keys($required), 'supplierTaxId', 'supplierIce'] as $field) {
            if (! $this->fitsInXml($line->$field)) {
                yield $field => TvaDeductionIssueCode::ForbiddenCharacter;
            }
        }

        foreach (['ht', 'tva'] as $field) {
            if (Centimes::tryParse($line->$field) === null) {
                yield $field => TvaDeductionIssueCode::InvalidAmount;
            }
        }

        if ($this->percentOf($line) === null) {
            yield 'rate' => TvaDeductionIssueCode::InvalidRate;
        }

        if (! $this->hasValidProrata($line)) {
            yield 'prorata' => TvaDeductionIssueCode::InvalidProrata;
        }
    }

    /** @return iterable<string, TvaDeductionIssueCode> */
    protected function lineWarnings(TvaDeduction $line): iterable
    {
        if ($line->supplierIce !== '' && Ice::tryFrom($line->supplierIce) === null) {
            yield 'supplierIce' => TvaDeductionIssueCode::MalformedIce;
        }

        if ($line->supplierTaxId === '' && $line->supplierIce !== '') {
            yield 'supplierTaxId' => TvaDeductionIssueCode::MissingSupplierTaxId;
        }

        if ($line->supplierIce === '' && $line->supplierTaxId !== '') {
            yield 'supplierIce' => TvaDeductionIssueCode::MissingSupplierIce;
        }

        if ($this->hasUnexpectedTva($line)) {
            yield 'tva' => TvaDeductionIssueCode::UnexpectedTva;
        }

        if ($line->paidOn->format('Y-m-d') < $line->invoicedOn->format('Y-m-d')) {
            yield 'paidOn' => TvaDeductionIssueCode::PaidBeforeInvoice;
        }

        if ($this->hasPeriod() && $line->paidOn->format('Y-m') > $this->lastMonth()) {
            yield 'paidOn' => TvaDeductionIssueCode::PaidAfterPeriod;
        }
    }

    protected function hasPeriod(): bool
    {
        return $this->period >= 1 && $this->period <= $this->regime->periodsInYear();
    }

    protected function lastMonth(): string
    {
        return sprintf('%04d-%02d', $this->year, $this->regime->lastMonthOf($this->period));
    }

    protected function hasUnexpectedTva(TvaDeduction $line): bool
    {
        $ht = Centimes::tryParse($line->ht);
        $tva = Centimes::tryParse($line->tva);
        $percent = $this->percentOf($line);

        if ($ht === null || $tva === null || $percent === null) {
            return false;
        }

        return abs($tva - Centimes::fraction($ht, $percent, 100)) > 100;
    }

    protected function percentOf(TvaDeduction $line): ?int
    {
        try {
            return Percent::from($line->rate);
        } catch (InvalidTvaRate) {
            return null;
        }
    }

    protected function hasValidProrata(TvaDeduction $line): bool
    {
        if ($line->prorata === null) {
            return true;
        }

        $prorata = Centimes::tryParse((string) $line->prorata);

        return $prorata !== null && $prorata <= 100 * 100;
    }

    protected function fitsInXml(string $text): bool
    {
        return preg_match('/\A[\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]*+\z/u', $text) === 1;
    }

    /**
     * An invoice has one line per TVA rate and per payment.
     *
     * @return array<string, true>
     */
    protected function paymentKeys(TvaDeduction $line): array
    {
        if ($line->invoiceNumber === '') {
            return [];
        }

        $suppliers = array_filter(['if' => $line->supplierTaxId, 'ice' => $line->supplierIce], fn (string $id) => $id !== '');
        $rate = $line->rate instanceof TvaRate ? $line->rate->value : $line->rate;
        $keys = [];

        foreach ($suppliers as $type => $id) {
            $keys["{$type} {$id} {$rate} {$line->paidOn->format('Y-m-d')} {$line->invoiceNumber}"] = true;
        }

        return $keys;
    }
}
