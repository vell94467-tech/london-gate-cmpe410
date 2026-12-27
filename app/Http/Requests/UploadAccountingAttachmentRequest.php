<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UploadAccountingAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = DB::table('acct_documents')->find((int) $this->route('id'));
        abort_unless($document, 404);

        Access::checkDocument($this->user(), $document->kind, write: true);

        return true;
    }

    public function rules(): array
    {
        return ['file' => 'required|file|mimes:pdf,png,jpg,jpeg,webp|max:10240'];
    }
}
