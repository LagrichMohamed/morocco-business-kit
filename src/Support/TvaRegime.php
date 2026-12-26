<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

/** @internal */
enum TvaRegime: int
{
    case Monthly = 1;
    case Quarterly = 2;

    public function periodsInYear(): int
    {
        return match ($this) {
            self::Monthly => 12,
            self::Quarterly => 4,
        };
    }

    public function lastMonthOf(int $period): int
    {
        return match ($this) {
            self::Monthly => $period,
            self::Quarterly => $period * 3,
        };
    }

    public function periodName(int $period): string
    {
        return match ($this) {
            self::Monthly => sprintf('%02d', $period),
            self::Quarterly => "T{$period}",
        };
    }
}
