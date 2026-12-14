<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeDetail extends Model
{
    use HasFactory;

    public const STATUSES = [
        'active'   => ['label' => 'Active',   'badge' => 'success'],
        'on_leave' => ['label' => 'On Leave', 'badge' => 'warning'],
        'left'     => ['label' => 'Left',     'badge' => 'secondary'],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'joining_date' => 'date',
        'leaving_date' => 'date',
        'basic_salary' => 'decimal:2',
        'allowance'    => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function monthlyPay(): float
    {
        return (float) $this->basic_salary + (float) $this->allowance;
    }
}
