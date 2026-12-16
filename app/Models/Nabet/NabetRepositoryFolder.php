<?php

namespace App\Models\Nabet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NabetRepositoryFolder extends Model
{
    protected $table = 'nabet_repository_folders';

    public const GROUP_REPOSITORY = 'repository';
    public const GROUP_INVOICE_DOC = 'invoice_doc';

    protected $fillable = [
        'group_key',
        'serial_no',
        'category_code',
        'category_name',
        'category_color',
        'folder_code',
        'folder_name',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'serial_no'  => 'integer',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(NabetDocument::class, 'repository_folder_id');
    }
}
