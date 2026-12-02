<?php

namespace App\Models;

use App\User;
use Eloquent;

class Receipt extends Eloquent
{
    protected $fillable = [
        'pr_id',
        'receipt_no',
        'year',
        'balance',
        'amt_paid',
        'payment_method',
        'reference_no',
        'remarks',
        'received_by',
        'sent_to_student',
        'sent_to_parent',
        'sent_at',
        'paid_at',
    ];

    protected $casts = [
        'amt_paid' => 'float',
        'balance' => 'float',
        'sent_to_student' => 'boolean',
        'sent_to_parent' => 'boolean',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function pr()
    {
        return $this->belongsTo(PaymentRecord::class, 'pr_id');
    }

    public function paymentRecord()
    {
        return $this->belongsTo(PaymentRecord::class, 'pr_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
