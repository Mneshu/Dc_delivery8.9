<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    use HasFactory;

    protected $table = 'advertisements';

    protected $fillable = [
        'restaurant_id',
        'title',
        'description',
        'image',
        'type',
        'position',
        'link',
        'start_date',
        'end_date',
        'views',
        'clicks',
        'status'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'views' => 'integer',
        'clicks' => 'integer',
        'status' => 'boolean'
    ];

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }
}