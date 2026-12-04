<?php

namespace App\CoreD\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementAttachment extends Model
{
    protected $table = 'cored_requirement_attachments';

    protected $guarded = [];

    protected $casts = ['expires_at' => 'datetime', 'reviewed_at' => 'datetime'];

    /** Fields a client may see about its own upload. */
    public function toClient(): array
    {
        return ['id' => $this->public_id, 'state' => $this->state, 'reason' => $this->state_reason, 'bytes' => (int) $this->bytes,
            'name' => $this->display_name, 'category' => $this->category];
    }
}
