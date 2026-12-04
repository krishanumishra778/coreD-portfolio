<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementSession extends Model
{
    protected $table = 'cored_requirement_sessions';

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime'];
}
