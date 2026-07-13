<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'name',
        'type',
        'manufacturer',
        'model',
        'description',
        'is_reachable',
    ];

    protected $casts = [
        'is_reachable' => 'boolean',
    ];

    /**
     * Users associated with this device.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('state')->withTimestamps();
    }
}
