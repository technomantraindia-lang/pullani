<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CrmTaxSetting extends Model
{
    use HasUuids;

    protected $table = 'crm_tax_settings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'gst_enabled' => 'boolean',
        ];
    }
}
