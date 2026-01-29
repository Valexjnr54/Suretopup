<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = ['userid', 'service', 'type', 'amount', 'ref', 'date', 'status', 'info', 'old_balance', 'new_balance', 'metadata', 'network', 'megabytes'];

    // Add this relationship method
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }
}
