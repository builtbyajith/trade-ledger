<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndianState extends Model
{
    protected $fillable = ['code', 'name', 'is_union_territory'];

    protected $casts = [
        'is_union_territory' => 'boolean',
    ];
}