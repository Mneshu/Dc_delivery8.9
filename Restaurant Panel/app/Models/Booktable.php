<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookTable extends Model
{
    use HasFactory;

    protected $table = 'booktable';

    protected $fillable = [
        'restaurant_id',
        'user_id',
        'name',
        'email',
        'phone',
        'date',
        'time',
        'guests',
        'table_number',
        'special_request',
        'status'
    ];

    protected $casts = [
        'date' => 'date',
        'time' => 'datetime:H:i',
        'guests' => 'integer'
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_COMPLETED = 'completed';

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}