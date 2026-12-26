<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;
use LagrichMohamed\MoroccoBusinessKit\Support\InvoiceLine;

class InvoiceTotals
{
    /**
     * @param  array<int, string>  $lines
     * @param  array<int, array{rate: int, ht: string, tva: string}>  $rates
     */
    protected function __construct(
        public string $ht,
        public string $tva,
        public string $ttc,
        public array $lines,
        public array $rates,
    ) {}

    /** @param array<mixed> $lines */
    public static function for(array $lines): self
    {
        $lines = array_values($lines);
        $lines = array_map(InvoiceLine::from(...), $lines, array_map(fn (int $index) => $index + 1, array_keys($lines)));

        $htByRate = [];

        foreach ($lines as $line) {
            $htByRate[$line->rate] = Centimes::sum([$htByRate[$line->rate] ?? 0, $line->ht]);
        }

        krsort($htByRate);

        $tvaByRate = array_map(
            fn (int $ht, int $rate) => Centimes::fraction($ht, $rate, 100),
            $htByRate,
            array_keys($htByRate),
        );

        $ht = Centimes::sum($htByRate);
        $tva = Centimes::sum($tvaByRate);

        return new self(
            ht: Centimes::format($ht),
            tva: Centimes::format($tva),
            ttc: Centimes::format(Centimes::sum([$ht, $tva])),
            lines: array_map(fn (InvoiceLine $line) => Centimes::format($line->ht), $lines),
            rates: array_map(
                fn (int $rate, int $ht, int $tva) => [
                    'rate' => $rate,
                    'ht' => Centimes::format($ht),
                    'tva' => Centimes::format($tva),
                ],
                array_keys($htByRate),
                $htByRate,
                $tvaByRate,
            ),
        );
    }
}
