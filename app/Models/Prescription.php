<?php

namespace App\Models;
use App\Traits\BelongsToTenant;
use App\Traits\LogsTenantActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
class Prescription extends Model
{
    use BelongsToTenant,LogsTenantActivity;
    protected $fillable=[
        'tenant_id',
        'appointment_id',
        'patient_id',
        'doctor_id',
        'prescription_number',
        'diagnosis',
        'advice',
        'follow_up_date',
    ];
    protected $casts=['follow_up_date'=>'date'];
    public static function booted():void
    {
       static::creating(function (Prescription $prescription){
           if(empty($prescription->prescription_number)){
               $prescription->prescription_number='RX-'.now()->year.'-'.strtoupper(Str::random(6));
           }

       });
    }
    public function appointment():BelongsTo{
        return $this->belongsTo(Appointment::class);
    }
    public function patient():BelongsTo{
        return $this->belongsTo(Patient::class);
    }
    public function doctor():BelongsTo{
        return $this->belongsTo(Doctor::class);
    }
    public function items():HasMany{
        return $this->hasMany(PrescriptionItem::class);
    }


}
