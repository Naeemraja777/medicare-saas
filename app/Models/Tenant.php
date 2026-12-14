<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    public const PLAN_STARTER='starter';
    public const PLAN_GROWTH='growth';
    public const PLAN_ENTERPRISE='enterprise';



    protected $fillable = [
        'name',
        'slug',
        'plan',
        'is_active',
    ];
    protected $casts=[
        'is_active' =>'boolean',
    ];
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
    public function planLimits():array{
        return match ($this->plan){
            self::PLAN_GROWTH=>['doctors'=>10,'patients'=>1000,'label'=>'growth'],
            self::PLAN_ENTERPRISE=>['doctors'=>NULL,'patients'=>NULL,'label'=>'Enterprise'],
            default=>['doctors'=>'2','patients'=>100,'label'=>'Starter']

        };
    }
    public function canAddDoctor():bool
    {
        $limit = $this->planLimits()['doctors'];
        return is_null($limit)||$this->doctors()->withoutGlobalScopes()->count()<$limit;
    }
    public function canAddPatient():bool
    {
        $limit = $this->planLimits()['doctors'];
        return is_null($limit)||$this->patients()->withoutGlobalScopes()->count()<$limit;
    }



}
