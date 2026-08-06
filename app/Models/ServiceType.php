<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'turnaround_hours',
        'image_url', // <-- THIS MUST BE HERE
    ];

    public function pricingRules()
    {
        return $this->hasMany(PricingRule::class);
    }
}