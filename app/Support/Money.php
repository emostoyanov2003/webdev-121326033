<?php
namespace App\Support;

use InvalidArgumentException;

final class Money
{
    /** Convert a non-negative decimal price to integer cents without binary floating-point arithmetic. */
    public static function cents(string|int $amount): int
    {
        $s = (string)$amount;
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$s)) throw new InvalidArgumentException('Невалидна парична стойност.');
        [$whole,$fraction]=array_pad(explode('.',$s,2),2,'');
        return (int)$whole*100+(int)str_pad($fraction,2,'0');
    }
    public static function decimal(int $cents): string
    {
        if ($cents < 0) throw new InvalidArgumentException('Отрицателна стойност.');
        return intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
    }
    public static function format(int $cents): string
    { return number_format($cents/100, 2, ',', ' ').' €'; }
}
