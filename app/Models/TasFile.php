<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasCaseHistory;

class TasFile extends Model
{
    use HasFactory, HasCaseHistory;

    protected $table = 'tas_files';

    protected $fillable = [
        'case_no', 'top', 'driver', 'apprehending_officer',
        'violation', 'transaction_no', 'date_received',
        'contact_no', 'plate_no', 'remarks', 'file_attach',
        'typeofvehicle', 'fine_fee', 'history', 'status', 'symbols',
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
