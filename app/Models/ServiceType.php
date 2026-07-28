<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 
        'description', 
        'image', 
        'turnaround_hours'
    ];

    public function pricingRules(): HasMany
    {
        return $this->hasMany(PricingRule::class);
    }
}