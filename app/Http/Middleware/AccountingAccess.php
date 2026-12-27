<?php

namespace App\Http\Middleware;

use App\Accounting\Access;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AccountingAccess
{
    public function handle(Request $request, Closure $next)
    {
        $path = '/'.$request->path();
        if ($request->user() && Schema::hasTable('acct_company')) {
            $redirects = [
                '/admin/dashboard.php' => '/admin/books', '/admin/accounting' => '/admin/books', '/admin/accounting/export' => '/admin/books/reports',
                '/admin/invoices/list.php' => '/admin/books/documents?kind=invoice', '/admin/invoices/create.php' => '/admin/books/documents/create?kind=invoice',
                '/admin/payments/list.php' => '/admin/books/payments', '/admin/payments/receive.php' => '/admin/books/payments/create?kind=customer_receipt',
                '/admin/payments/pay_supplier.php' => '/admin/books/payments/create?kind=supplier_payment', '/admin/expenses/list.php' => '/admin/books/documents?kind=expense',
                '/admin/expenses/create.php' => '/admin/books/documents/create?kind=expense', '/admin/customers/list.php' => '/admin/books/parties?kind=customer',
                '/admin/customers/create.php' => '/admin/books/parties?kind=customer&create=1', '/admin/suppliers/list.php' => '/admin/books/parties?kind=supplier',
                '/admin/suppliers/create.php' => '/admin/books/parties?kind=supplier&create=1', '/admin/capital/investments.php' => '/admin/books/journals',
                '/admin/capital/receivables.php' => '/admin/books/aging', '/admin/reminders/unpaid.php' => '/admin/books/aging',
                '/admin/reports/monthly.php' => '/admin/books/reports', '/admin/reports/profit.php' => '/admin/books/reports', '/admin/reports/charts.php' => '/admin/books/reports',
            ];
            if (isset($redirects[$path])) {
                if (! $request->isMethod('get')) {
                    abort(409, 'Use the accounting workspace to record this transaction.');
                }

                return redirect($redirects[$path]);
            }
            if (! str_starts_with($path, '/admin/books') && (str_starts_with($path, '/admin/') || str_starts_with($path, '/api/') || str_starts_with($path, '/whatsapp/')) && ! in_array($path, ['/admin/login.php', '/admin/logout.php', '/api/currency.php'])) {
                Access::check($request->user(), 'costs');
                if (preg_match('~^/admin/(invoices|payments|expenses|capital)/~', $path) || in_array($path, ['/api/payment_update.php', '/api/reminders.php'])) {
                    // The previous financial records remain available only for reference.
                    abort_unless($request->isMethod('get') && ! preg_match('/delete|payment|state/', $path) && ! $request->hasAny(['delete', 'mark_received', 'add']), 409, 'Use linked corrections in the accounting workspace.');
                }
            }
        }

        return $next($request);
    }
}
