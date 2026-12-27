<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AccountingItem extends Model
{
    protected $table = 'acct_items';

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(AccountingDocument::class, 'acct_document_lines', 'item_id', 'document_id')
            ->withPivot('id', 'description', 'quantity', 'unit_price');
    }
}
