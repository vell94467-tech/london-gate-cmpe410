<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaInquiry extends Model
{
    use HasFactory;

    protected $table = 'visa_requests';

    public const UPDATED_AT = null;

    protected $fillable = [
        'applicant_name', 'phone', 'country', 'visa_type', 'catalogue_id',
        'catalogue_name', 'catalogue_type', 'notes', 'reference_number',
        'follow_up_status', 'follow_up_notes', 'followed_up_at', 'followed_up_by',
    ];

    public function followedUpBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'followed_up_by');
    }
}
