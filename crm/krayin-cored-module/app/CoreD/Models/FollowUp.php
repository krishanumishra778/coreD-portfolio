<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;

class FollowUp extends Model
{
    protected $table = 'cored_follow_ups';

    protected $guarded = [];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];
}
