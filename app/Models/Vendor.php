<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    public function transactions(): HasMany
    {
        return $this->hasMany(VendorTransaction::class);
    }
}
