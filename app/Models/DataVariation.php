<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DataVariation extends Model
{
    protected $fillable = [
        'variation_id',
        'service_name',
        'service_id',
        'data_plan',
        'price',
        'percentage_charge',
        'payment_price',
        'availability',
    ];
}
