<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCaseHistory;

class admitted extends Model
{
    use HasFactory, HasCaseHistory;

    protected $table = 'admitteds';

    protected $fillable = [
        'admittedno', 'top', 'driver', 'apprehending_officer',
        'violation', 'transaction_no', 'date_received',
        'contact_no', 'plate_no', 'remarks', 'file_attach',
        'history', 'status', 'typeofvehicle', 'fine_fee', 'symbols',
    ];

    protected $casts = [
        'history'       => 'json',
        'date_received' => 'date',
        'fine_fee'      => 'decimal:2',
    ];

    public function relatedOfficer()
    {
        return $this->hasOne(ApprehendingOfficer::class, 'officer');
    }

    public function relatedViolations()
    {
        return $this->hasMany(TrafficViolation::class, 'code');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
