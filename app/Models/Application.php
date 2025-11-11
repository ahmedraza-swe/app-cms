<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'created_by_user_id',
        'name',
        'slug',
        'description',
        'enabled_modules',
        'is_active',
    ];

    protected $casts = [
        'enabled_modules' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relationships
     */

    // Each application belongs to a tenant
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    // The user who created the application
    public function creator()
    {
        return $this->belongsTo(TenantUser::class, 'created_by_user_id');
    }
}
