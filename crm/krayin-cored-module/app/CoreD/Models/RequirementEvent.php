<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'cored_requirement_events';

    protected $guarded = [];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(\Webkul\User\Models\User::class, 'user_id');
    }
}
