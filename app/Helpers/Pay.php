<?php

namespace App\Helpers;

use App\Models\PaymentRecord;

class Pay
{
    public static function getYears($st_id)
    {
        return PaymentRecord::where(['student_id' => $st_id])->pluck('year')->unique();
    }

    public static function genRefCode()
    {
        do {
            $code = date('Y') . '/' . mt_rand(10000, 999999);
        } while (\App\Models\Payment::where('ref_no', $code)->exists());

        return $code;
    }
}