<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One admin-editable setting. Read through App\Support\SiteSettings (cached), not directly. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
