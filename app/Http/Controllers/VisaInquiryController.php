<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Accounting\Ledger;
use App\Http\Requests\VisaFollowUpRequest;
use App\Models\VisaInquiry;
use App\Support\CallbackPhone;
use App\Http\Requests\FilterVisaInquiriesRequest;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VisaInquiryController extends Controller
{
    public function index(FilterVisaInquiriesRequest $request)
    {
        $filters = $request->validated();
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';
        $inquiries = VisaInquiry::query()
            ->select(['id', 'applicant_name', 'phone', 'country', 'visa_type', 'catalogue_name', 'catalogue_type', 'reference_number', 'notes', 'created_at', 'follow_up_status', 'follow_up_notes', 'followed_up_at'])
            ->when($status, fn ($query) => $query->where('follow_up_status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                foreach (['applicant_name', 'phone', 'country', 'catalogue_name', 'reference_number'] as $field) {
                    $query->orWhere($field, 'like', '%'.$search.'%');
                }
            }))
            ->orderByDesc('id')->paginate(20)->withQueryString();
        $inquiries->through(function ($inquiry) {
            $inquiry->setAttribute('call_url', CallbackPhone::link($inquiry->phone));

            return $inquiry;
        });

        return Inertia::render('Admin/Books/VisaInquiries', [
            'inquiries' => $inquiries,
            'filters' => ['search' => $search, 'status' => $status],
            'counts' => DB::table('visa_requests')->selectRaw('follow_up_status, COUNT(*) AS total')->groupBy('follow_up_status')->pluck('total', 'follow_up_status'),
        ]);
    }

    public function update(VisaFollowUpRequest $request, int $id, Ledger $ledger)
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $id, $data, $ledger) {
            $inquiry = VisaInquiry::query()->lockForUpdate()->findOrFail($id);
            $inquiry->update($data + ['followed_up_at' => now(), 'followed_up_by' => $request->user()->id]);
            $ledger->audit($request->user()->id, 'follow_up', 'visa_inquiry', $id, 'Visa inquiry follow-up updated', ['status' => $data['follow_up_status']]);
        });

        return back()->with('success', 'Visa inquiry updated.');
    }
}
