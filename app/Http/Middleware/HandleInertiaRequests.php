<?php

namespace App\Http\Middleware;

use App\Accounting\Access;
use App\Models\WebsiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $company = $request->user() && Schema::hasTable('acct_company') ? DB::table('acct_company')->find(1) : null;
        app()->setLocale($request->session()->get('locale', $company?->locale ?? 'en'));
        $publicCompany = $company ? collect((array) $company)->only(['name', 'address', 'phone', 'invoice_footer', 'locale', 'business_type', 'inventory_enabled', 'financial_year_month', 'default_tax_bps', 'payment_terms_days'])->all() + ['has_logo' => (bool) $company->logo] : null;

        return [...parent::share($request), 'baseUrl' => $request->getBaseUrl(), 'csrfToken' => csrf_token(),
            'auth' => ['user' => $request->user()?->only('id', 'username', 'full_name', 'role')],
            'permissions' => Access::permissions($request->user()), 'accountingRole' => Access::role($request->user()),
            'company' => $publicCompany, 'locale' => $request->session()->get('locale', $company?->locale ?? 'en'),
            'website' => fn () => WebsiteContent::current(),
            'visaInquiryCount' => fn () => in_array('inquiries', Access::permissions($request->user()), true)
                && Schema::hasTable('visa_requests') && Schema::hasColumn('visa_requests', 'follow_up_status')
                    ? DB::table('visa_requests')->where('follow_up_status', 'new')->count() : 0,
            'flash' => ['success' => fn () => $request->session()->get('success')]];
    }
}
