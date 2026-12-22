<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrgAccount extends Model
{
    protected $table = 'org_accounts';

    public $timestamps = false;

    protected $fillable = [
        'email', 'org_id', 'name', 'name_ar', 'mobile', 'enable',
        'created_by', 'updated_by', 'created_at', 'updated_at',
    ];

    protected $casts = [
        'enable' => 'boolean',
    ];

    public function org(): BelongsTo
    {
        return $this->belongsTo(Org::class, 'org_id', 'org_id');
    }
}
