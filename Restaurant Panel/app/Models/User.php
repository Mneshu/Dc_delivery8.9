<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'isSubscribed'
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // ADD THIS RELATIONSHIP
    public function vendorUser()
    {
        return $this->hasOne(VendorUsers::class, 'user_id', 'id');
    }

    // The getvendorId method probably already exists, but if not, add it:
    public function getvendorId()
    {
        return $this->vendorUser ? $this->vendorUser->id : null;
    }

    // Or if it's an attribute accessor:
    public function getvendorIdAttribute()
    {
        return $this->vendorUser ? $this->vendorUser->id : null;
    }
}