<?php

namespace Systha\Jwellery\Domains\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EcommFile extends Model
{
    use HasFactory;

    protected $table = 'ecomm_files';

    protected $guarded = [];
    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_deleted' => 'boolean',
            'deleted_at' => 'datetime',
            'table_id' => 'integer',
            'userc_id' => 'integer',
            'useru_id' => 'integer',
            'userd_id' => 'integer',
        ];
    }

    public function getUrlAttribute(): ?string
    {
        $folder = $this->table_name;
        $fileName = $this->file_name;

        if (! is_string($folder) || $folder === '' || ! is_string($fileName) || $fileName === '') {
            return route('img.noimage');
        }

        return route('img.show', [
            'folder_name' => $folder,
            'file_name' => $fileName,
        ]);
    }

}
