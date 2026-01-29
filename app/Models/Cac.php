<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cac extends Model
{
    protected $table = 'cac';
    
    /**
     * Get the user that owns the CAC submission.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }
}
