<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CableVariation extends Model
{
    protected $fillable = [
        'variation_id',
        'service_name',
        'service_id',
        'package_bouquet',
        'price',
        'percentage_charge',
        'payment_price',
        'availability',
    ];
}
