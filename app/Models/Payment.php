<?php

namespace App\Models;

use App\Services\NepaliDateService;
use App\User;
use Eloquent;

class Payment extends Eloquent
{
    public const TARGET_ALL = 'all';
    public const TARGET_BUS = 'bus';
    public const TARGET_HOSTEL = 'hostel';
    public const TARGET_SPECIFIC = 'specific';

    protected $fillable = [
        'title',
        'amount',
        'my_class_id',
        'target_scope',
        'description',
        'year',
        'ref_no',
        'method',
        'period_type',
        'fee_category',
        'bs_year',
        'bs_month',
        'due_date',
        'due_date_bs',
    ];

    protected $casts = [
        'amount' => 'float',
    ];

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function payment_records()
    {
        return $this->hasMany(PaymentRecord::class, 'payment_id');
    }

    public function targetStudents()
    {
        return $this->belongsToMany(User::class, 'payment_target_students', 'payment_id', 'student_id')
            ->withTimestamps();
    }

    /**
     * Determine whether this fee structure applies to a given student record.
     */
    public function appliesToStudentRecord(StudentRecord $sr): bool
    {
        if ($this->my_class_id && (int) $this->my_class_id !== (int) $sr->my_class_id) {
            return false;
        }

        $scope = $this->target_scope ?: self::TARGET_ALL;

        if ($scope === self::TARGET_BUS) {
            return StudentTransport::where('student_record_id', $sr->id)
                ->where('is_active', true)
                ->exists();
        }

        if ($scope === self::TARGET_HOSTEL) {
            return !empty($sr->dorm_id) || HostelAllocation::where('student_record_id', $sr->id)
                ->where('status', 'active')
                ->exists();
        }

        if ($scope === self::TARGET_SPECIFIC) {
            return $this->targetStudents()->where('users.id', $sr->user_id)->exists();
        }

        return true;
    }

    public function scopeMonthly($query)
    {
        return $query->where('period_type', 'monthly');
    }

    public function scopeForBsPeriod($query, $year, $month)
    {
        return $query->where('bs_year', $year)->where('bs_month', $month);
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
