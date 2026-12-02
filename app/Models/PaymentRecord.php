<?php

namespace App\Models;

use App\Services\NepaliDateService;
use App\User;
use Eloquent;

class PaymentRecord extends Eloquent
{
    protected $fillable = [
        'student_id',
        'payment_id',
        'amount_override',
        'amt_paid',
        'year',
        'paid',
        'voided_at',
        'void_reason',
        'balance',
        'ref_no',
        'bs_year',
        'bs_month',
        'due_date',
        'due_date_bs',
        'discount_amt',
        'waiver_reason',
        'remarks',
        'updated_by',
    ];

    protected $casts = [
        'amount_override' => 'float',
        'amt_paid' => 'float',
        'balance' => 'float',
        'discount_amt' => 'float',
        'paid' => 'integer',
        'voided_at' => 'datetime',
    ];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function receipt()
    {
        return $this->hasMany(Receipt::class, 'pr_id');
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class, 'pr_id');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('voided_at');
    }

    public function scopeForBsPeriod($query, $year, $month)
    {
        return $query->where('bs_year', $year)->where('bs_month', $month);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereNull('voided_at')->where('paid', 0);
    }

    public function scopePaid($query)
    {
        return $query->whereNull('voided_at')->where('paid', 1);
    }

    public function getGrossAmountAttribute(): float
    {
        if (!is_null($this->amount_override)) {
            return round((float) $this->amount_override, 2);
        }

        return round((float) optional($this->payment)->amount, 2);
    }

    public function getNetAmountAttribute(): float
    {
        return max(0.0, round($this->gross_amount - (float) ($this->discount_amt ?? 0), 2));
    }

    public function getBillingStatusAttribute(): string
    {
        if (!is_null($this->voided_at)) {
            return 'voided';
        }
        if ((int) $this->paid === 1 || (float) $this->balance <= 0.0) {
            return 'paid';
        }
        if ((float) $this->amt_paid > 0.0) {
            return 'partial';
        }

        return 'unpaid';
    }

    public function getBsMonthNameAttribute(): string
    {
        if (empty($this->bs_month)) {
            return '';
        }

        return NepaliDateService::NEPALI_MONTHS[$this->bs_month]['en'] ?? '';
    }

    public function getBsMonthNameNeAttribute(): string
    {
        if (empty($this->bs_month)) {
            return '';
        }

        return NepaliDateService::NEPALI_MONTHS[$this->bs_month]['ne'] ?? '';
    }
}
