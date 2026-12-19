<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use App\Traits\LogsTenantActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use BelongsToTenant,LogsTenantActivity;
    public const STATUS_UNPAID='unpaid';
    public const STATUS_PARTIAL='partial';
    public const STATUS_PAID ='paid';
    protected $fillable=[
        'tenant_id',
        'patient_id',
        'appointment_id',
        'invoice_number',
        'subtotal',
        'discount',
        'total_amount',
        'paid_amount',
        'status',
        'payment_method',
        'paid_at',
        'notes',
    ];
    protected $casts=[
        'subtotal'=>'decimal:2',
        'discount'=>'decimal:2',
        'total_amount'=>'decimal:2',
        'paid_amount'=>'decimal:2',
        'paid_at'=>'datetime',
    ];
    public static function booted():void
    {
        static::creating(function(Invoice $invoice){
            if(empty($invoice->tenant_id)&& auth()->check()){
                $invoice->tenant_id=auth()->user()->tenant_id;

            }
            if(empty($invoice->invoice_number)){
                $invoice->invoice_number='INV-'.now()->year.'-'.strtoupper(Str::random(6));
            }

        });
    }
    public function tenant():BelongsTo{
        return $this->belongsTo(Tenant::class);
    }

    public function patient():BelongsTo{
        return $this->belongsTo(Patient::class);
    }
    public function appointment():BelongsTo{
        return $this->belongsTo(Appointment::class);
    }
    public function items():HasMany{
        return $this->hasMany(InvoiceItem::class);
    }
    public function getBalanceDueAttribute():float{
        return max(0,(float)$this->total_amount-(float)$this->paid_amount);
    }
}
