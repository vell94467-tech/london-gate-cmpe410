<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    public $timestamps = false;
    protected $fillable = ['username', 'password', 'full_name', 'email', 'role', 'accounting_role'];
    protected $hidden = ['password', 'remember_token'];
    public function followedUpInquiries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VisaInquiry::class, 'followed_up_by');
    }

    public function getRememberTokenName() { return ''; }
}
