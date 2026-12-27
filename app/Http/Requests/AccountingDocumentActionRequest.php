<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class AccountingDocumentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = DB::table('acct_documents')->find((int) $this->route('id'));
        abort_unless($document, 404);

        Access::checkDocument($this->user(), $document->kind, write: true);

        if (in_array($this->input('action'), ['reverse', 'allocate_credit'], true)) {
            Access::check($this->user(), 'refunds');
        }

        return true;
    }

    public function rules(): array
    {
        $reversing = $this->input('action') === 'reverse';
        $allocating = $this->input('action') === 'allocate_credit';

        return [
            'action' => 'required|in:post,reverse,allocate_credit',
            'date' => $reversing ? 'required|date_format:Y-m-d|before_or_equal:today' : 'nullable|date_format:Y-m-d',
            'reason' => ($reversing ? 'required' : 'nullable').'|string|min:5|max:2000',
            'account_id' => 'nullable|integer|exists:acct_accounts,id',
            'document_id' => ($allocating ? 'required' : 'nullable').'|integer|exists:acct_documents,id',
            'amount' => ($allocating ? 'required' : 'nullable').'|decimal:0,2|gt:0|max:9999999999.99',
        ];
    }
}
