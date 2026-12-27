<?php

namespace App\Accounting;

class Language
{
    private const WORDS = [
        'invoice' => ['پسووڵە', 'فاتورة'], 'quotation' => ['پێشنیاری نرخ', 'عرض سعر'], 'bill' => ['پسووڵەی کڕین', 'فاتورة شراء'], 'expense' => ['خەرجی', 'مصروف'], 'credit_note' => ['بەڵگەی گەڕاندنەوە', 'إشعار دائن'], 'purchase_return' => ['گەڕاندنەوەی کڕین', 'مرتجع شراء'],
        'Date' => ['بەروار', 'التاريخ'], 'Due date' => ['بەرواری پارەدان', 'تاريخ الاستحقاق'], 'Number' => ['ژمارە', 'الرقم'], 'Description' => ['وەسف', 'الوصف'], 'Quantity' => ['ژمارە', 'الكمية'], 'Unit price' => ['نرخی یەکە', 'سعر الوحدة'], 'Total' => ['کۆی گشتی', 'الإجمالي'], 'Subtotal' => ['کۆی بەشی', 'المجموع الفرعي'], 'Discount' => ['داشکاندن', 'الخصم'], 'Tax' => ['باج', 'الضريبة'], 'Balance' => ['ماوە', 'الرصيد'], 'Outstanding' => ['ماوەی پارەدان', 'المتبقي'],
        'Customer copy' => ['کۆپی کڕیار', 'نسخة العميل'], 'Company copy' => ['کۆپی کۆمپانیا', 'نسخة الشركة'], 'Statement' => ['کەشفی حساب', 'كشف الحساب'], 'Debit' => ['قەرزدار', 'مدين'], 'Credit' => ['قەرزدەر', 'دائن'], 'Deposit / advance' => ['پێشەکی', 'وديعة / دفعة مقدمة'], 'Print' => ['چاپ', 'طباعة'], 'Document status' => ['دۆخی بەڵگە', 'حالة المستند'], 'draft' => ['ڕەشنووس', 'مسودة'], 'posted' => ['تۆمارکراو', 'مرحّل'], 'reversed' => ['پێچەوانەکراو', 'معكوس'],
    ];

    public static function label(string $key, string $locale): string
    {
        return $locale === 'en' ? ucfirst($key) : (self::WORDS[$key][$locale === 'ckb' ? 0 : 1] ?? $key);
    }
}
