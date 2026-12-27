<?php

namespace App\Accounting;

use App\Models\User;

class Access
{
    public static function role(?User $user): string
    {
        return $user?->accounting_role ?? ($user?->role === 'admin' ? 'super_admin' : 'employee');
    }

    public static function permissions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return match (self::role($user)) {
            'super_admin' => ['read', 'sales', 'parties', 'payments', 'costs', 'profits', 'refunds', 'reports', 'journals', 'settings', 'users', 'inventory', 'purchase', 'inquiries'],
            'accountant' => ['read', 'sales', 'parties', 'payments', 'costs', 'profits', 'refunds', 'reports', 'journals', 'inventory', 'purchase', 'inquiries'],
            'employee' => ['read', 'sales', 'parties', 'payments', 'inquiries'],
            'viewer' => ['read'],
            default => [],
        };
    }

    public static function checkDocument(?User $user, string $kind, bool $write = false): void
    {
        $permission = match ($kind) {
            'bill', 'expense', 'purchase_return' => 'purchase',
            'credit_note' => 'refunds',
            default => $write ? 'sales' : 'read',
        };

        self::check($user, $permission);
    }

    public static function check(?User $user, string $ability): void
    {
        abort_unless(in_array($ability, self::permissions($user), true), 403, 'Your role does not allow this action.');
    }
}
