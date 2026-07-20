<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Billing extends Model
{
    protected $table = 'billing';

    protected $fillable = [
        'appointment_id', 'client_id', 'service_fee', 'medicine_fee',
        'other_fee', 'payment_status', 'payment_date',
    ];

    public function appointment() { return $this->belongsTo(Appointment::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }

    public function getTotalAmountAttribute()
    {
        return $this->service_fee + $this->medicine_fee + $this->other_fee;
    }
}
