<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PcsAccount extends Model
{
    protected $fillable = ['bank', 'account_no', 'account_name', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
