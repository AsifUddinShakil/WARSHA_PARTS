<?php

namespace App\Models\Cms;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsTemplateDatum extends Model
{
    use HasUuids;

    protected $table = 'cms_template_data';

    protected $primaryKey = 'data_id';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'template_id',
        'previous_data',
        'present_data',
        'version',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'previous_data' => 'array',
            'present_data' => 'array',
            'version' => 'integer',
        ];
    }

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['data_id'];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CmsTemplate::class, 'template_id', 'template_id');
    }
}
