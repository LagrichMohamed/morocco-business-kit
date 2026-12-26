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
}
