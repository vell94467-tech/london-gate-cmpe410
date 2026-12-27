<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class InvoiceAmounts
{
    public static function cents(string|int|float|null $value): int
    {
        $value = (string) ($value ?? 0);
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $value))
            throw ValidationException::withMessages(['amount' => 'Enter a positive amount with up to two decimal places.']);
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function calculate(array $items, mixed $discount): array
    {
        $subtotal = 0;
        foreach ($items as &$item) {
            $unit = self::cents($item['unit_price']);
            $line = $unit * (int) $item['quantity'];
            $subtotal += $line;
            $item['unit_price'] = self::decimal($unit);
            $item['total'] = self::decimal($line);
        }
        unset($item);
        $discount = self::cents($discount);
        if ($discount > $subtotal) throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the subtotal.']);
        if ($subtotal > 999999999999) throw ValidationException::withMessages(['items' => 'The invoice total exceeds the supported amount.']);
        return ['items' => $items, 'subtotal' => self::decimal($subtotal), 'discount' => self::decimal($discount), 'total' => self::decimal($subtotal - $discount)];
    }
}
