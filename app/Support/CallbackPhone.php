<?php

namespace App\Support;

class CallbackPhone
{
    public static function normalize(string $phone): string
    {
        $phone = strtr($phone, array_combine(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));

        return preg_replace('/[\s().\-]+/u', '', $phone);
    }

    public static function link(?string $phone): ?string
    {
        $number = self::normalize($phone ?? '');

        return preg_match('/^\+?[0-9]{7,15}$/D', $number) ? 'tel:'.$number : null;
    }
}
