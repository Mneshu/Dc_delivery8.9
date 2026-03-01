<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Restaurant extends Model
{
    use HasFactory;

    protected $table = 'restaurants';

    protected $fillable = [
        'vendor_user_id',
        'name',
        'slug',
        'description',
        'address',
        'latitude',
        'longitude',
        'phone',
        'email',
        'logo',
        'cover_image',
        'opening_time',
        'closing_time',
        'delivery_time',
        'delivery_charge',
        'minimum_order',
        'status',
        'is_featured',
        'commission_rate'
    ];

    protected $casts = [
        'opening_time' => 'datetime:H:i',
        'closing_time' => 'datetime:H:i',
        'is_featured' => 'boolean',
        'status' => 'boolean',
        'delivery_charge' => 'decimal:2',
        'minimum_order' => 'decimal:2',
        'commission_rate' => 'decimal:2'
    ];

    public function vendorUser()
    {
        return $this->belongsTo(VendorUsers::class, 'vendor_user_id');
    }

    public function foods()
    {
        return $this->hasMany(Food::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'restaurant_categories');  // FIXED: Categories → Category
    }

    public function coupons()
    {
        return $this->hasMany(Coupon::class);  // FIXED: Coupons → Coupon
    }

    public function deliverymen()
    {
        return $this->belongsToMany(Deliveryman::class, 'restaurant_deliverymen');  // FIXED: Delivery_boys → Deliveryman
    }
}