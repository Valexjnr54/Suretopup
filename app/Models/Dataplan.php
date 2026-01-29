<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dataplan extends Model
{
    protected $table = 'dataplans';

    protected $fillable = ['network', 'code', 'service', 'data_amount', 'price', 'duration', 'status', 'api_price'];
}
