<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AccountingDocument extends Model
{
    protected $table = 'acct_documents';

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(AccountingItem::class, 'acct_document_lines', 'document_id', 'item_id')
            ->withPivot('id', 'description', 'quantity', 'unit_price');
    }
}
