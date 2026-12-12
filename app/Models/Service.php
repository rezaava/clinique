<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'cat_id',
        'short_description',
        'seo_content',
        'article_content',
        'consultation_price',
        'duration_minutes',
        'is_active',
        'deposit_percentage',
        'review_count',
    ];

    protected $casts = [
        'consultation_price' => 'integer',
        'duration_minutes' => 'integer',
        'is_active' => 'boolean',
        'deposit_percentage' => 'integer',
        'review_count' => 'integer',
    ];

    public function faqs()
    {
        return $this->hasMany(FAQ::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'cat_id');
    }

    public function suitabilities()
    {
        return $this->hasMany(ServiceSuitability::class);
    }

    public function treatmentSteps()
    {
        return $this->hasMany(ServiceTreatmentStep::class)->orderBy('sort_order');
    }

    public function expectations()
    {
        return $this->hasMany(ServiceExpectation::class)->orderBy('sort_order');
    }

    public function aftercares()
    {
        return $this->hasMany(ServiceAftercare::class)->orderBy('sort_order');
    }

    public function userServices()
    {
        return $this->hasMany(UserService::class);
    }

    public function staff()
    {
        return $this->belongsToMany(User::class, 'user_service')
            ->withPivot('price')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}