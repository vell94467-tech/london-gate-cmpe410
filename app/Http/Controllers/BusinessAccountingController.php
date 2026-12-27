<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Accounting\Documents;
use App\Accounting\Ledger;
use App\Accounting\Money;
use App\Accounting\Payments;
use App\Accounting\Reports;
use App\Models\User;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\ClosePeriodRequest;
use App\Http\Requests\ReversePaymentRequest;
use App\Http\Requests\SaveAccountingDocumentRequest;
use App\Http\Requests\SaveAccountingSettingsRequest;
use App\Http\Requests\SaveItemRequest;
use App\Http\Requests\SaveJournalRequest;
use App\Http\Requests\SaveLedgerAccountRequest;
use App\Http\Requests\SavePartyRequest;
use App\Http\Requests\SavePaymentRequest;
use App\Http\Requests\SaveStaffUserRequest;
use App\Http\Requests\UpdateLocaleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Mpdf\Mpdf;

class BusinessAccountingController extends Controller
{
    public function __construct(private Ledger $ledger, private Documents $documents, private Payments $payments, private Reports $reports) {}

    private function can(Request $r, string $p): bool
    {
        return in_array($p, Access::permissions($r->user()), true);
    }

    private function currency(Request $r): string
    {
        return $r->validate(['currency' => 'nullable|in:USD,IQD'])['currency'] ?? 'USD';
    }

    private function docAccess(Request $r, string $kind, bool $write = false): void
    {
        Access::check($r->user(), in_array($kind, ['bill', 'expense', 'purchase_return']) ? 'purchase' : ($kind === 'credit_note' ? 'refunds' : ($write ? 'sales' : 'read')));
    }

    private function done(string $path, string $message)
    {
        return redirect('/admin/books'.$path)->with('success', $message);
    }

    private function lookups(Request $r): array
    {
        $items = DB::table('acct_items')->where('active', true)->orderBy('name')->get();
        if (! $this->can($r, 'costs')) {
            $items->transform(function ($item) {
                unset($item->stock_value);

                return $item;
            });
        }
        $accounts = DB::table('acct_accounts')->where('active', true);
        if (! $this->can($r, 'journals')) {
            $accounts->whereIn('category', ['cash', 'bank']);
        }
        $parties = DB::table('acct_parties')->orderBy('name');
        if (! $this->can($r, 'costs')) {
            $parties->where('kind', 'customer');
        }

        return ['parties' => $parties->get(), 'items' => $items, 'accounts' => $accounts->orderBy('code')->get(), 'today' => now()->toDateString()];
    }

    public function dashboard(Request $r)
    {
        Access::check($r->user(), 'read');
        $c = $this->currency($r);
        $today = now()->toDateString();
        $aged = $this->reports->aged('customer', $c, $today);
        $report = $this->can($r, 'profits') ? $this->reports->financial($c, now()->startOfMonth()->toDateString(), $today) : null;
        $supplier = $this->can($r, 'costs') ? $this->reports->aged('supplier', $c, $today) : null;
        $recent = DB::table('acct_documents as d')->leftJoin('acct_parties as p', 'p.id', '=', 'd.party_id')->select('d.*', 'p.name as party_name')->where('d.currency', $c)->orderByDesc('id')->limit(8);
        if (! $this->can($r, 'costs')) {
            $recent->whereIn('d.kind', ['invoice', 'quotation']);
        }

        return Inertia::render('Admin/Books/Dashboard', ['currency' => $c, 'report' => $report, 'aged' => $aged, 'supplier' => $supplier,
            'recent' => $recent->get()->map(fn ($d) => $this->documents->decorate($d)),
            'reminders' => array_values(array_filter($aged['rows'], fn ($d) => $d['due_date'] <= now()->addDays(7)->toDateString()))]);
    }

    public function documents(Request $r)
    {
        $f = $r->validate(['kind' => 'nullable|in:invoice,quotation,bill,expense,credit_note,purchase_return', 'status' => 'nullable|in:draft,posted,reversed', 'search' => 'nullable|string|max:100', 'currency' => 'nullable|in:USD,IQD']);
        $kind = $f['kind'] ?? 'invoice';
        $this->docAccess($r, $kind);
        $q = DB::table('acct_documents as d')->leftJoin('acct_parties as p', 'p.id', '=', 'd.party_id')->select('d.*', 'p.name as party_name')->where('d.kind', $kind);
        if (! empty($f['status'])) {
            $q->where('d.status', $f['status']);
        }
        if (! empty($f['currency'])) {
            $q->where('d.currency', $f['currency']);
        }
        if (! empty($f['search'])) {
            $q->where(fn ($q) => $q->where('d.number', 'like', '%'.$f['search'].'%')->orWhere('p.name', 'like', '%'.$f['search'].'%'));
        }

        return Inertia::render('Admin/Books/Documents', ['rows' => $q->orderByDesc('d.id')->paginate(20)->withQueryString()->through(fn ($d) => $this->documents->decorate($d)), 'filters' => $f + ['kind' => $kind]]);
    }

    public function createDocument(Request $r)
    {
        $kind = $r->validate(['kind' => 'nullable|in:invoice,quotation,bill,expense,credit_note,purchase_return'])['kind'] ?? 'invoice';
        $this->docAccess($r, $kind, true);
        $source = null;
        if ($r->filled('source')) {
            $source = DB::table('acct_documents')->find((int) $r->query('source'));
            abort_unless($source, 404);
            $this->docAccess($r, $source->kind);
            $source = (array) $source;
            $source['lines'] = DB::table('acct_document_lines')->where('document_id', $source['id'])->get();
        }
        $editing = null;
        if ($r->filled('edit')) {
            $editing = DB::table('acct_documents')->find((int) $r->query('edit'));
            abort_unless($editing, 404);
            $this->docAccess($r, $editing->kind, true);
            abort_unless($editing->status === 'draft', 409, 'Only drafts can be edited.');
            $editing = (array) $editing;
            $kind = $editing['kind'];
            $editing['lines'] = DB::table('acct_document_lines')->where('document_id', $editing['id'])->get();
            $editing['installments'] = DB::table('acct_installments')->where('document_id', $editing['id'])->get();
        }
        if (in_array($kind, ['credit_note', 'purchase_return'])) {
            if (! $source && ! empty($editing['source_id'])) {
                $source = (array) DB::table('acct_documents')->find($editing['source_id']);
            }
            if ($source) {
                $source['lines'] = $this->documents->returnLines($source['id'])->filter(fn ($l) => $l->remaining_quantity > 0)->values();
                if ($source['lines']->isEmpty()) {
                    return $this->done('/documents/'.$source['id'], 'This document has already been fully returned.');
                }
            }
        }
        if (! $this->can($r, 'costs')) {
            foreach (['source', 'editing'] as $key) {
                if (${$key}) {
                    ${$key}['lines']->transform(function ($l) {
                        unset($l->cost);

                        return $l;
                    });
                }
            }
        }
        $sources = in_array($kind, ['credit_note', 'purchase_return']) ? DB::table('acct_documents')->where('kind', $kind === 'credit_note' ? 'invoice' : 'bill')->where('status', 'posted')->orderByDesc('id')->get(['id', 'number']) : [];

        return Inertia::render('Admin/Books/DocumentForm', $this->lookups($r) + compact('kind', 'source', 'editing', 'sources') + ['selectedCurrency' => $this->currency($r)]);
    }

    public function saveDocument(SaveAccountingDocumentRequest $r)
    {
        $data = $r->validated();
        $this->docAccess($r, $data['kind'], true);
        if (! empty($data['id'])) {
            $this->docAccess($r, DB::table('acct_documents')->find($data['id'])->kind, true);
        }
        $id = $this->documents->save($data, $r->user()->id, $data['id'] ?? null);

        return $this->done('/documents/'.$id, 'Draft saved. Review it before posting.');
    }

    public function showDocument(Request $r, int $id)
    {
        $doc = DB::table('acct_documents as d')->leftJoin('acct_parties as p', 'p.id', '=', 'd.party_id')->where('d.id', $id)->select('d.*', 'p.name as party_name')->first();
        abort_unless($doc, 404);
        $this->docAccess($r, $doc->kind);
        $doc = $this->documents->decorate($doc);
        $lines = DB::table('acct_document_lines')->where('document_id', $id)->get();
        if (! $this->can($r, 'costs')) {
            $lines->transform(function ($l) {
                unset($l->cost);

                return $l;
            });
        }
        $doc['lines'] = $lines;
        $doc['returnable'] = in_array($doc['kind'], ['invoice', 'bill']) && $this->documents->returnLines($id)->contains(fn ($l) => $l->remaining_quantity > 0);
        $doc['snapshot'] = $doc['snapshot'] ? json_decode($doc['snapshot'], true) : ['company' => (array) DB::table('acct_company')->find(1), 'party' => (array) DB::table('acct_parties')->find($doc['party_id'])];
        $doc['installments'] = DB::table('acct_installments')->where('document_id', $id)->orderBy('due_date')->get();
        $doc['attachments'] = DB::table('acct_attachments')->where('document_id', $id)->get(['id', 'name']);
        $doc['payments'] = DB::table('acct_allocations as a')->join('acct_payments as p', 'p.id', '=', 'a.payment_id')->where('a.document_id', $id)->select('p.id', 'p.number', 'p.date', 'p.status', 'a.amount')->get();
        $doc['credits'] = DB::table('acct_credit_allocations as a')->join('acct_documents as d', 'd.id', '=', 'a.credit_id')->where('a.document_id', $id)->select('d.id', 'd.number', 'd.status', 'a.amount')->get();
        $doc['audit'] = DB::table('acct_audit as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')->where('a.entity_type', 'document')->where('a.entity_id', $id)->orderByDesc('a.id')->select('a.action', 'a.reason', 'a.created_at', 'u.full_name')->get();
        $creditTargets = in_array($doc['kind'], ['credit_note', 'purchase_return']) ? DB::table('acct_documents')->where('party_id', $doc['party_id'])->where('currency', $doc['currency'])->where('kind', $doc['kind'] === 'credit_note' ? 'invoice' : 'bill')->where('status', 'posted')->get()->map(fn ($d) => $this->documents->decorate($d))->filter(fn ($d) => $d['balance'] > 0)->values() : [];

        return Inertia::render('Admin/Books/DocumentShow', $this->lookups($r) + ['document' => $doc, 'creditTargets' => $creditTargets]);
    }

    public function documentAction(Request $r, int $id)
    {
        $d = $r->validate(['action' => 'required|in:post,reverse,allocate_credit', 'date' => 'nullable|date_format:Y-m-d', 'reason' => 'nullable|string|min:5|max:2000', 'account_id' => 'nullable|integer|exists:acct_accounts,id', 'document_id' => 'nullable|integer|exists:acct_documents,id', 'amount' => 'nullable|decimal:0,2|gt:0|max:9999999999.99']);
        $doc = DB::table('acct_documents')->find($id);
        abort_unless($doc, 404);
        $this->docAccess($r, $doc->kind, true);
        if ($d['action'] === 'post') {
            $this->documents->post($id, $r->user()->id, $d['account_id'] ?? null);
        } else {
            Access::check($r->user(), 'refunds');
            if ($d['action'] === 'reverse') {
                $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:today', 'reason' => 'required|string|min:5|max:2000']);
                $this->documents->reverse($id, $d['date'], $d['reason'], $r->user()->id);
            } else {
                $r->validate(['document_id' => 'required|integer', 'amount' => 'required']);
                $this->documents->allocateCredit($id, (int) $d['document_id'], Money::cents($d['amount']), $r->user()->id);
            }
        }

        return back()->with('success', 'Accounting transaction recorded.');
    }

    public function parties(Request $r)
    {
        Access::check($r->user(), 'read');
        $kind = $r->validate(['kind' => 'nullable|in:customer,supplier'])['kind'] ?? 'customer';
        if ($kind === 'supplier') {
            Access::check($r->user(), 'costs');
        }
        $c = $this->currency($r);
        $rows = DB::table('acct_parties')->where('kind', $kind)->orderBy('name')->get()->map(function ($p) use ($c) {
            $a = $this->ledger->account($p->kind === 'customer' ? 'receivable' : 'payable', $c);

            return (array) $p + ['balance' => $this->ledger->balance($a, $p->id) * ($p->kind === 'customer' ? 1 : -1), 'deposit' => $this->ledger->deposit($p->id, $p->kind, $c)];
        });

        return Inertia::render('Admin/Books/Parties', compact('rows', 'kind') + ['currency' => $c, 'today' => now()->toDateString()]);
    }

    public function saveParty(SavePartyRequest $r)
    {
        $data = $r->validated();
        if ($data['kind'] === 'supplier') {
            Access::check($r->user(), 'purchase');
        }
        $id = DB::transaction(function () use ($data, $r) {
            DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            $id = $data['id'] ?? null;
            unset($data['id']);
            $existing = $id ? DB::table('acct_parties')->find($id) : null;
            if ($existing && $existing->kind !== $data['kind']) {
                Money::fail('kind', 'The party type cannot be changed.');
            }
            $legacyTable = $data['kind'] === 'customer' ? 'customers' : 'suppliers';
            $legacy = ['phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null, 'email' => $data['email'] ?? null, 'notes' => $data['notes'] ?? null, ($data['kind'] === 'customer' ? 'name' : 'company_name') => $data['name']];
            if ($existing?->legacy_id) {
                DB::table($legacyTable)->where('id', $existing->legacy_id)->update($legacy);
                $legacyId = $existing->legacy_id;
            } else {
                $legacyId = DB::table($legacyTable)->insertGetId($legacy);
            }
            if ($id) {
                DB::table('acct_parties')->where('id', $id)->update($data + ['legacy_id' => $legacyId, 'updated_at' => now()]);
            } else {
                $id = DB::table('acct_parties')->insertGetId($data + ['legacy_id' => $legacyId, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->ledger->audit($r->user()->id, 'save', 'party', $id, 'Party details saved');

            return $id;
        });

        return $this->done('/parties/'.$id, 'Contact saved.');
    }

    public function party(Request $r, int $id)
    {
        Access::check($r->user(), 'read');
        $party = DB::table('acct_parties')->find($id);
        abort_unless($party, 404);
        if ($party->kind === 'supplier') {
            Access::check($r->user(), 'costs');
        }

        return Inertia::render('Admin/Books/Party', $this->reports->party($party, $this->currency($r)) + ['today' => now()->toDateString()]);
    }

    public function payments(Request $r)
    {
        Access::check($r->user(), 'read');
        $c = $this->currency($r);
        $q = DB::table('acct_payments as p')->join('acct_parties as c', 'c.id', '=', 'p.party_id')->where('p.currency', $c)->select('p.*', 'c.name as party_name');
        if (! $this->can($r, 'costs')) {
            $q->where('p.kind', 'customer_receipt');
        }

        return Inertia::render('Admin/Books/Payments', ['rows' => $q->orderByDesc('p.id')->paginate(20)->withQueryString(), 'currency' => $c, 'today' => now()->toDateString()]);
    }

    public function createPayment(Request $r)
    {
        Access::check($r->user(), 'payments');
        $kind = $r->validate(['kind' => 'nullable|in:customer_receipt,supplier_payment,customer_refund,supplier_refund,customer_apply,supplier_apply'])['kind'] ?? 'customer_receipt';
        if (str_ends_with($kind, 'refund')) {
            Access::check($r->user(), 'refunds');
        }
        if (str_starts_with($kind, 'supplier')) {
            Access::check($r->user(), 'purchase');
        }
        $q = DB::table('acct_documents')->where('status', 'posted');
        if (! $this->can($r, 'costs')) {
            $q->where('kind', 'invoice');
        }

        return Inertia::render('Admin/Books/PaymentForm', $this->lookups($r) + ['kind' => $kind, 'selectedParty' => (int) $r->query('party_id'), 'selectedCurrency' => $this->currency($r),
            'documents' => $q->get()->map(fn ($d) => $this->documents->decorate($d))->filter(fn ($d) => $d['balance'] > 0)->values()]);
    }

    public function savePayment(SavePaymentRequest $r)
    {
        $data = $r->validated();
        if (str_ends_with($data['kind'], 'refund')) {
            Access::check($r->user(), 'refunds');
        }
        if (str_starts_with($data['kind'], 'supplier')) {
            Access::check($r->user(), 'purchase');
        }
        $this->payments->post($data, $r->user()->id);

        return $this->done('/payments', 'Payment posted and balances updated.');
    }

    public function reversePayment(ReversePaymentRequest $r, int $id)
    {
        $d = $r->validated();
        $this->payments->reverse($id, $d['date'], $d['reason'], $r->user()->id);

        return back()->with('success', 'Payment reversed through a linked journal.');
    }

    public function reports(Request $r)
    {
        Access::check($r->user(), 'reports');
        $d = $r->validate(['start' => 'nullable|date_format:Y-m-d', 'end' => 'nullable|date_format:Y-m-d|after_or_equal:start', 'account_id' => 'nullable|integer|exists:acct_accounts,id']);
        $c = $this->currency($r);
        $month = (int) DB::table('acct_company')->where('id', 1)->value('financial_year_month');
        $year = now()->year - (now()->month < $month ? 1 : 0);
        $start = $d['start'] ?? sprintf('%04d-%02d-01', $year, $month);
        $end = $d['end'] ?? now()->toDateString();
        if ($end < $start) {
            Money::fail('end', 'The end date must follow the start date.');
        }
        $report = $this->reports->financial($c, $start, $end);
        $ledger = [];
        $account = null;
        if (! empty($d['account_id'])) {
            $account = DB::table('acct_accounts')->find($d['account_id']);
            if ($account->currency !== $c) {
                Money::fail('account_id', 'Select an account in the reporting currency.');
            }
            $ledger = DB::table('acct_journal_lines as l')->join('acct_journals as j', 'j.id', '=', 'l.journal_id')->leftJoin('acct_parties as p', 'p.id', '=', 'l.party_id')->where('j.status', 'posted')->where('l.account_id', $account->id)->whereBetween('j.date', [$start, $end])->orderBy('j.date')->orderBy('j.id')->select('j.*', 'l.debit', 'l.credit', 'p.name as party_name')->get();
        }

        return Inertia::render('Admin/Books/Reports', compact('report', 'ledger', 'account'));
    }

    public function aging(Request $r)
    {
        Access::check($r->user(), 'read');
        $kind = $r->validate(['kind' => 'nullable|in:customer,supplier'])['kind'] ?? 'customer';
        if ($kind === 'supplier') {
            Access::check($r->user(), 'costs');
        }

        return Inertia::render('Admin/Books/Aging', ['aged' => $this->reports->aged($kind, $this->currency($r), now()->toDateString())]);
    }

    public function exportReports(Request $r)
    {
        Access::check($r->user(), 'reports');
        $d = $r->validate(['start' => 'required|date_format:Y-m-d', 'end' => 'required|date_format:Y-m-d|after_or_equal:start', 'currency' => 'required|in:USD,IQD']);
        $report = $this->reports->financial($d['currency'], $d['start'], $d['end']);

        return response()->streamDownload(function () use ($report) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Code', 'Account', 'Type', 'Currency', 'Opening debit/(credit)', 'Period debit', 'Period credit', 'Closing debit/(credit)']);
            foreach ($report['rows'] as $row) {
                $safeName = preg_match('/^[=+@-]/', ltrim($row['name'])) ? "'".$row['name'] : $row['name'];
                fputcsv($stream, [$row['code'], $safeName, $row['type'], $report['currency'], Money::format($row['opening']), Money::format($row['debit']), Money::format($row['credit']), Money::format($row['closing'])]);
            }
            fclose($stream);
        }, 'Ledger-'.$d['currency'].'-'.$d['end'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function journals(Request $r)
    {
        Access::check($r->user(), 'journals');
        $c = $this->currency($r);
        $rows = DB::table('acct_journals')->where('currency', $c)->orderByDesc('id')->paginate(20)->withQueryString();
        $rows->through(function ($j) {
            $j->lines = DB::table('acct_journal_lines as l')->join('acct_accounts as a', 'a.id', '=', 'l.account_id')->leftJoin('acct_parties as p', 'p.id', '=', 'l.party_id')->where('l.journal_id', $j->id)->select('l.*', 'a.name as account_name', 'a.code', 'p.name as party_name')->get();
            $j->reversed = DB::table('acct_journals')->where('reverses_id', $j->id)->exists();

            return $j;
        });

        return Inertia::render('Admin/Books/Journals', $this->lookups($r) + ['rows' => $rows, 'currency' => $c, 'periods' => DB::table('acct_periods')->orderByDesc('end')->get()]);
    }

    public function saveJournal(SaveJournalRequest $r)
    {
        $d = $r->validated();
        $lines = array_map(fn ($l) => ['account_id' => (int) $l['account_id'], 'party_id' => $l['party_id'] ?? null, 'debit' => Money::cents($l['debit']), 'credit' => Money::cents($l['credit'])], $d['lines']);
        foreach ($lines as $line) {
            $a = DB::table('acct_accounts')->find($line['account_id']);
            if (in_array($a->category, ['inventory', 'receivable', 'payable', 'customer_deposit', 'supplier_advance'])) {
                Money::fail('lines', 'Use stock adjustments, party opening balances, invoices, or payments for control accounts.');
            }
        }
        DB::transaction(fn () => $this->ledger->post($d['date'], $d['currency'], 'manual', null, $d['description'], $lines, $r->user()->id));

        return back()->with('success', 'Balanced journal posted.');
    }

    public function reverseJournal(Request $r, int $id)
    {
        Access::check($r->user(), 'journals');
        $j = DB::table('acct_journals')->find($id);
        abort_unless($j && in_array($j->source_type, ['manual', 'opening']), 409, 'Reverse this journal from its source document.');
        $d = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:today', 'reason' => 'required|string|min:5|max:2000']);
        DB::transaction(function () use ($id, $d, $j, $r) {
            $this->ledger->lock($d['date']);
            $document = DB::table('acct_documents')->where('journal_id', $id)->first();
            if ($document) {
                $this->documents->reverse($document->id, $d['date'], $d['reason'], $r->user()->id);

                return;
            }
            if ($j->source_type === 'opening') {
                $party = DB::table('acct_parties')->find($j->source_id);
                $category = $party->kind === 'customer' ? 'customer_deposit' : 'supplier_advance';
                $original = DB::table('acct_journal_lines')->where('journal_id', $id)->where('account_id', $this->ledger->account($category, $j->currency))->first();
                $value = $party->kind === 'customer' ? (int) $original->credit : (int) $original->debit;
                if ($value > $this->ledger->deposit($party->id, $party->kind, $j->currency)) {
                    Money::fail('reason', 'The opening deposit or advance has already been used. Reverse its allocation first.');
                }
            }
            $this->ledger->reverse($id, $d['date'], $d['reason'], $r->user()->id);
        });

        return back()->with('success', 'Journal reversed.');
    }

    public function opening(Request $r, int $id)
    {
        Access::check($r->user(), 'journals');
        $party = DB::table('acct_parties')->find($id);
        abort_unless($party, 404);
        $d = $r->validate(['date' => 'required|date_format:Y-m-d|before_or_equal:today', 'currency' => 'required|in:USD,IQD', 'amount' => 'required|decimal:0,2|gt:0|max:9999999999.99', 'direction' => 'required|in:debt,deposit', 'reason' => 'required|string|min:5|max:2000']);
        DB::transaction(function () use ($d, $party, $r) {
            $this->ledger->lock($d['date']);
            if (DB::table('acct_journals')->where('source_type', 'opening')->where('source_id', $party->id)->where('currency', $d['currency'])->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('acct_journals as r')->whereColumn('r.reverses_id', 'acct_journals.id'))->exists()) {
                Money::fail('amount', 'An opening balance already exists for this party and currency. Correct it with a linked reversal.');
            }
            $amount = Money::cents($d['amount']);
            $customer = $party->kind === 'customer';
            $deposit = $d['direction'] === 'deposit';
            $category = $deposit ? ($customer ? 'customer_deposit' : 'supplier_advance') : ($customer ? 'receivable' : 'payable');
            $debit = $customer !== $deposit;
            $journal = $this->ledger->post($d['date'], $d['currency'], 'opening', $party->id, $d['reason'], [
                $this->ledger->line($category, $d['currency'], $debit ? $amount : 0, $debit ? 0 : $amount, $party->id), $this->ledger->line('opening', $d['currency'], $debit ? 0 : $amount, $debit ? $amount : 0),
            ], $r->user()->id);
            if (! $deposit) {
                // Opening debts are allocatable documents as well as balanced journals.
                $id = DB::table('acct_documents')->insertGetId(['number' => $this->ledger->number('OB', $d['date']), 'kind' => $customer ? 'invoice' : 'bill', 'party_id' => $party->id, 'date' => $d['date'], 'due_date' => $d['date'], 'currency' => $d['currency'], 'notes' => 'Opening balance: '.$d['reason'],
                    'subtotal' => $amount, 'total' => $amount, 'status' => 'draft', 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('acct_document_lines')->insert(['document_id' => $id, 'description' => 'Opening balance', 'kind' => 'service', 'quantity' => 1, 'unit_price' => $amount, 'net' => $amount]);
                DB::table('acct_documents')->where('id', $id)->update(['status' => 'posted', 'journal_id' => $journal, 'posted_by' => $r->user()->id, 'posted_at' => now(), 'snapshot' => json_encode(['company' => (array) DB::table('acct_company')->find(1), 'party' => (array) $party])]);
            }
        });

        return back()->with('success', 'Opening balance posted.');
    }

    public function closePeriod(ClosePeriodRequest $r)
    {
        $d = $r->validated();
        DB::transaction(function () use ($d, $r) {
            DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            if (DB::table('acct_periods')->where('start', '<=', $d['end'])->where('end', '>=', $d['start'])->exists()) {
                Money::fail('end', 'This period overlaps an existing closed period.');
            }
            $id = DB::table('acct_periods')->insertGetId($d + ['closed_by' => $r->user()->id]);
            $this->ledger->audit($r->user()->id, 'close_period', 'period', $id, $d['reason'], $d);
        });

        return back()->with('success', 'Period closed. Further postings in these dates are blocked.');
    }

    public function items(Request $r)
    {
        Access::check($r->user(), 'read');
        $q = DB::table('acct_items')->orderBy('name');
        $rows = $q->get();
        if (! $this->can($r, 'costs')) {
            $rows->transform(function ($i) {
                unset($i->stock_value);

                return $i;
            });
        }
        $movements = $this->can($r, 'inventory') ? DB::table('acct_stock_movements as m')->join('acct_items as i', 'i.id', '=', 'm.item_id')->orderByDesc('m.id')->limit(50)->select('m.*', 'i.name', 'i.currency')->get() : [];

        return Inertia::render('Admin/Books/Items', compact('rows', 'movements') + ['today' => now()->toDateString()]);
    }

    public function saveItem(SaveItemRequest $r)
    {
        $d = $r->validated();
        DB::transaction(function () use ($d, $r) {
            $company = DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            if ($d['kind'] === 'product' && ! $company->inventory_enabled) {
                Money::fail('kind', 'Enable inventory first.');
            }
            $id = $d['id'] ?? null;
            unset($d['id']);
            $d['sale_price'] = Money::cents($d['sale_price']);
            if (DB::table('acct_items')->where('sku', $d['sku'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                Money::fail('sku', 'The SKU is already in use.');
            }
            if ($id) {
                $old = DB::table('acct_items')->find($id);
                if (($old->kind !== $d['kind'] || $old->currency !== $d['currency']) && DB::table('acct_document_lines')->where('item_id', $id)->exists()) {
                    Money::fail('kind', 'The type and currency cannot change after an item is used.');
                }
                DB::table('acct_items')->where('id', $id)->update($d + ['updated_at' => now()]);
            } else {
                $id = DB::table('acct_items')->insertGetId($d + ['created_at' => now(), 'updated_at' => now()]);
            }
            $this->ledger->audit($r->user()->id, 'save', 'item', $id, 'Item saved');
        });

        return back()->with('success', 'Item saved.');
    }

    public function stock(AdjustStockRequest $r)
    {
        $d = $r->validated();
        $this->documents->adjustStock($d, $r->user()->id);

        return back()->with('success', 'Stock adjustment and balanced journal posted.');
    }

    public function settings(Request $r)
    {
        Access::check($r->user(), 'settings');

        return Inertia::render('Admin/Books/Settings', ['settings' => DB::table('acct_company')->find(1), 'users' => User::orderBy('full_name')->get(['id', 'username', 'full_name', 'email', 'accounting_role']),
            'accounts' => DB::table('acct_accounts')->orderBy('currency')->orderBy('code')->get(), 'audit' => DB::table('acct_audit as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')->orderByDesc('a.id')->limit(100)->select('a.*', 'u.full_name')->get()]);
    }

    public function saveSettings(SaveAccountingSettingsRequest $r)
    {
        $d = $r->validated();
        DB::transaction(function () use ($d, $r) {
            DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            if (! $d['inventory_enabled'] && DB::table('acct_items')->where('on_hand', '>', 0)->exists()) {
                Money::fail('inventory_enabled', 'Sell or adjust remaining inventory before disabling it.');
            }
            if ($d['business_type'] === 'services' && $d['inventory_enabled']) {
                Money::fail('inventory_enabled', 'Choose products or both to enable inventory.');
            }
            unset($d['logo']);
            $d['default_tax_bps'] = Money::cents($d['default_tax_rate']);
            unset($d['default_tax_rate']);
            if ($r->hasFile('logo')) {
                $d['logo'] = $r->file('logo')->store('company-logos', 'local');
            }
            DB::table('acct_company')->where('id', 1)->update($d);
            $this->ledger->audit($r->user()->id, 'settings', 'company', 1, 'Company settings updated');
        });

        return back()->with('success', 'Company settings saved.');
    }

    public function locale(UpdateLocaleRequest $r)
    {
        $d = $r->validated();
        $r->session()->put('locale', $d['locale']);

        return back();
    }

    public function saveUser(SaveStaffUserRequest $r)
    {
        $d = $r->validated();
        DB::transaction(function () use ($d, $r) {
            DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            $id = $d['id'] ?? null;
            unset($d['id']);
            if (DB::table('users')->where('username', $d['username'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                Money::fail('username', 'This username is already in use.');
            }
            if ($id && $d['accounting_role'] !== 'super_admin' && User::find($id)->accounting_role === 'super_admin' && User::where('accounting_role', 'super_admin')->count() <= 1) {
                Money::fail('accounting_role', 'Keep at least one Super Admin account.');
            }
            if (! $id && empty($d['password'])) {
                Money::fail('password', 'A new user needs a password.');
            }
            if (! empty($d['password'])) {
                $d['password'] = Hash::make($d['password']);
            } else {
                unset($d['password']);
            }
            $d['role'] = in_array($d['accounting_role'], ['super_admin', 'accountant']) ? 'admin' : 'staff';
            if ($id) {
                DB::table('users')->where('id', $id)->update($d);
            } else {
                $id = DB::table('users')->insertGetId($d);
            }
            $this->ledger->audit($r->user()->id, 'user_permissions', 'user', $id, 'User access updated', ['role' => $d['accounting_role']]);
        });

        return back()->with('success', 'User saved.');
    }

    public function saveAccount(SaveLedgerAccountRequest $r)
    {
        $d = $r->validated();
        if (in_array($d['category'], ['cash', 'bank']) && $d['type'] !== 'asset') {
            Money::fail('type', 'Cash and bank accounts must be assets.');
        }
        if (DB::table('acct_accounts')->where('code', $d['code'])->where('currency', $d['currency'])->exists()) {
            Money::fail('code', 'This account code is already in use.');
        }
        DB::transaction(function () use ($d, $r) {
            $id = DB::table('acct_accounts')->insertGetId($d);
            $this->ledger->audit($r->user()->id, 'create', 'account', $id, 'Account added');
        });

        return back()->with('success', 'Account added to chart of accounts.');
    }

    public function upload(Request $r, int $id)
    {
        $doc = DB::table('acct_documents')->find($id);
        abort_unless($doc, 404);
        $this->docAccess($r, $doc->kind, true);
        $r->validate(['file' => 'required|file|mimes:pdf,png,jpg,jpeg,webp|max:10240']);
        DB::transaction(function () use ($r, $id) {
            $doc = DB::table('acct_documents')->where('id', $id)->lockForUpdate()->first();
            if ($doc->status !== 'draft') {
                Money::fail('file', 'Add attachments before posting the document.');
            }
            $path = $r->file('file')->store('accounting-attachments', 'local');
            $attachment = DB::table('acct_attachments')->insertGetId(['document_id' => $id, 'name' => $r->file('file')->getClientOriginalName(), 'path' => $path, 'created_by' => $r->user()->id]);
            $this->ledger->audit($r->user()->id, 'attach', 'document', $id, 'Attachment added', ['attachment_id' => $attachment]);
        });

        return back()->with('success', 'Attachment added.');
    }

    public function download(Request $r, int $id)
    {
        $file = DB::table('acct_attachments')->find($id);
        abort_unless($file, 404);
        $doc = DB::table('acct_documents')->find($file->document_id);
        $this->docAccess($r, $doc->kind);

        return Storage::disk('local')->download($file->path, $file->name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function logo(Request $r, ?int $id = null)
    {
        Access::check($r->user(), 'read');
        if ($id) {
            $doc = DB::table('acct_documents')->find($id);
            abort_unless($doc, 404);
            $this->docAccess($r, $doc->kind);
            $path = $doc->snapshot ? (json_decode($doc->snapshot, true)['company']['logo'] ?? null) : DB::table('acct_company')->where('id', 1)->value('logo');
        } else {
            $path = DB::table('acct_company')->where('id', 1)->value('logo');
        }
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['X-Content-Type-Options' => 'nosniff']);
    }

    public function printDocument(Request $r, int $id)
    {
        $doc = DB::table('acct_documents')->find($id);
        abort_unless($doc, 404);
        $this->docAccess($r, $doc->kind);
        $data = $this->documents->decorate($doc);
        $data['lines'] = DB::table('acct_document_lines')->where('document_id', $id)->get();
        $snapshot = $doc->snapshot ? json_decode($doc->snapshot, true) : ['company' => (array) DB::table('acct_company')->find(1), 'party' => (array) DB::table('acct_parties')->find($doc->party_id)];
        $copy = $r->validate(['copy' => 'nullable|in:customer,company'])['copy'] ?? 'customer';
        $this->ledger->audit($r->user()->id, $r->boolean('pdf') ? 'export_pdf' : 'print', 'document', $id, ucfirst($copy).' copy requested');

        return $this->output($r, 'accounting.document', ['document' => $data, 'snapshot' => $snapshot, 'copy' => $copy, 'locale' => $r->session()->get('locale', $snapshot['company']['locale'] ?? 'en')], $doc->number);
    }

    public function printStatement(Request $r, int $id)
    {
        Access::check($r->user(), 'read');
        $party = DB::table('acct_parties')->find($id);
        abort_unless($party, 404);
        if ($party->kind === 'supplier') {
            Access::check($r->user(), 'costs');
        }

        return $this->output($r, 'accounting.statement', $this->reports->party($party, $this->currency($r)) + ['company' => (array) DB::table('acct_company')->find(1), 'locale' => $r->session()->get('locale', 'en')], 'Statement-'.$id);
    }

    private function output(Request $r, string $view, array $data, string $filename)
    {
        if (! $r->boolean('pdf')) {
            return response()->view($view, $data);
        }
        $temp = storage_path('app/private/pdf-temp');
        if (! is_dir($temp)) {
            mkdir($temp, 0755, true);
        }
        $pdf = new Mpdf(['tempDir' => $temp, 'format' => 'A4', 'default_font' => 'dejavusans', 'autoScriptToLang' => true, 'autoLangToFont' => true]);
        if ($data['locale'] !== 'en') {
            $pdf->SetDirectionality('rtl');
        }
        $pdf->WriteHTML(view($view, $data + ['pdf' => true])->render());

        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^A-Za-z0-9_-]/','',$filename).'.pdf"']);
    }
}
