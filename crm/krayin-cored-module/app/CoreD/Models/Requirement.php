<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requirement extends Model
{
    protected $table = 'cored_requirements';

    protected $guarded = [];

    protected $casts = ['services' => 'array', 'answers' => 'array', 'display' => 'array', 'links' => 'array', 'consent' => 'array',
        'help_me_choose' => 'boolean', 'submitted_at' => 'datetime'];

    public function attachments(): HasMany
    {
        return $this->hasMany(RequirementAttachment::class, 'requirement_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RequirementEvent::class, 'requirement_id')->orderByDesc('id');
    }

    /** Limit to the records the signed-in CRM user may see (Krayin view permission: global / group / individual). */
    public function scopeVisibleTo($q)
    {
        $ids = function_exists('bouncer') ? bouncer()->getAuthorizedUserIds() : null;

        return $ids === null ? $q : $q->whereIn($this->qualifyColumn('user_id'), $ids);
    }
}
