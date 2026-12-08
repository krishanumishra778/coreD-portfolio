<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;

class AlertLog extends Model
{
    protected $table = 'cored_alert_log';

    protected $guarded = [];

    protected $casts = ['payload' => 'array', 'last_attempt_at' => 'datetime', 'sent_at' => 'datetime'];
}
