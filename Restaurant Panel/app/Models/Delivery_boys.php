<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deliveryman extends Model
{
    use HasFactory;

    protected $table = 'deliverymen';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'id_number',
        'license_number',
        'vehicle_type',
        'vehicle_number',
        'profile_image',
        'status',
        'is_online',
        'current_latitude',
        'current_longitude'
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_online' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function restaurants()
    {
        return $this->belongsToMany(Restaurant::class, 'restaurant_deliverymen');
    }
}