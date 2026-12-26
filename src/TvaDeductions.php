<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\CannotSaveZip;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaDeductions;
use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;
use LagrichMohamed\MoroccoBusinessKit\Support\TvaDeductionsCheck;
use LagrichMohamed\MoroccoBusinessKit\Support\TvaDeductionsXml;
use LagrichMohamed\MoroccoBusinessKit\Support\TvaRegime;
use ZipArchive;

/**
 * Built from the tax office's specification V2.0 and annex V4.0. Not yet tested on the Simpl-TVA portal.
 * Loading the file there replaces what is already in the draft declaration for that period.
 */
class TvaDeductions
{
    /** @var array<int, TvaDeduction> */
    protected array $lines = [];

    protected function __construct(
        protected string $taxId,
        protected TvaRegime $regime,
        protected int $year,
        protected int $period,
    ) {}

    public static function monthly(string $taxId, int $year, int $month): self
    {
        return new self($taxId, TvaRegime::Monthly, $year, $month);
    }

    public static function quarterly(string $taxId, int $year, int $quarter): self
    {
        return new self($taxId, TvaRegime::Quarterly, $year, $quarter);
    }

    public function add(TvaDeduction $line): self
    {
        $this->lines[] = $line;

        return $this;
    }

    /** @return array<int, TvaDeductionIssue> */
    public function errors(): array
    {
        return $this->check()->errors();
    }

    /** @return array<int, TvaDeductionIssue> */
    public function warnings(): array
    {
        return $this->check()->warnings();
    }

    /** @return array{ht: string, tva: string, ttc: string} */
    public function totals(): array
    {
        $ht = Centimes::sum(array_map(fn (TvaDeduction $line) => Centimes::parse($line->ht), $this->lines));
        $tva = Centimes::sum(array_map(fn (TvaDeduction $line) => Centimes::parse($line->tva), $this->lines));

        return [
            'ht' => Centimes::format($ht),
            'tva' => Centimes::format($tva),
            'ttc' => Centimes::format(Centimes::sum([$ht, $tva])),
        ];
    }

    public function toXml(): string
    {
        $errors = $this->errors();

        if ($errors !== []) {
            throw InvalidTvaDeductions::withErrors($errors);
        }

        return TvaDeductionsXml::for($this->taxId, $this->regime, $this->year, $this->period, $this->lines);
    }

    public function saveZip(string $path): void
    {
        $xml = $this->toXml();

        if (! class_exists(ZipArchive::class)) {
            throw CannotSaveZip::extensionMissing();
        }

        if (! is_dir(dirname($path))) {
            throw CannotSaveZip::notWritable($path);
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw CannotSaveZip::notWritable($path);
        }

        $zip->addFromString($this->fileName(), $xml);

        if (! $zip->close()) {
            throw CannotSaveZip::notWritable($path);
        }
    }

    /** The tax office recommends a name that shows the company, the declaration and the year. */
    protected function fileName(): string
    {
        return "releve-deductions-{$this->taxId}-{$this->year}-{$this->regime->periodName($this->period)}.xml";
    }

    protected function check(): TvaDeductionsCheck
    {
        return new TvaDeductionsCheck($this->taxId, $this->regime, $this->year, $this->period, $this->lines);
    }
}
