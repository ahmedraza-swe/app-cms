<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModuleVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'module_id',
        'version',
        'laravel_min',
        'laravel_max',
        'app_min',
        'app_max',
        'requires',
        'changelog',
        'sha256',
        'status',
    ];

    protected $casts = [
        'requires' => 'array',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
