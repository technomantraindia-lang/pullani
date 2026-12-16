<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GstRule extends Model
{
    use HasUuids;

    protected $table = 'gst_rules';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rate' => 'float',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
