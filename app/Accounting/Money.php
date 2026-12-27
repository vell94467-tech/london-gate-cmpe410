<?php

namespace App\Accounting;

use Illuminate\Validation\ValidationException;

class Money
{
    public const MAX = 999999999999;

    public static function cents(mixed $value): int
    {
        $value = (string) $value;
        if (! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
            self::fail('amount', 'Enter a non-negative amount with at most two decimal places.');
        }
        [$whole,$fraction] = array_pad(explode('.', $value), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function limit(int $value): int
    {
        if ($value < 0 || $value > self::MAX) {
            self::fail('amount', 'The amount is outside the supported range.');
        }

        return $value;
    }

    public static function format(int $value): string
    {
        $negative = $value < 0;
        $value = abs($value);

        return ($negative ? '-' : '').number_format(intdiv($value, 100), 0, '.', ',').($value % 100 ? '.'.rtrim(str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT), '0') : '');
    }

    public static function proportion(int $amount, int $part, int $whole): int
    {
        // Integer multiplication/division without overflowing intermediate products.
        if ($whole <= 0) {
            return 0;
        }
        $q = 0;
        $r = 0;
        $tq = intdiv($amount, $whole);
        $tr = $amount % $whole;
        while ($part > 0) {
            if ($part % 2) {
                $q += $tq;
                $r += $tr;
                $q += intdiv($r, $whole);
                $r %= $whole;
            }
            $part = intdiv($part, 2);
            if ($part) {
                $tq *= 2;
                $tr *= 2;
                $tq += intdiv($tr, $whole);
                $tr %= $whole;
            }
        }

        return $q;
    }

    public static function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
