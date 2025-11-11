<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'vendor',
        'name',
        'description',
        'icon_url',
        'homepage_url',
        'type',
        'visibility',
        'is_enabled', // added based on migration
    ];
    
    public function versions()
    {
        return $this->hasMany(ModuleVersion::class);
    }

    public function latestVersion()
    {
        // Uses created_at to determine "latest"
        return $this->hasOne(ModuleVersion::class)->latestOfMany('created_at');
    }
}
    