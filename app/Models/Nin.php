<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nin extends Model
{
    protected $table = 'nin';
    
    /**
     * Get the user that owns the NIN submission.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }
}
