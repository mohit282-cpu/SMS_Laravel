<?php

namespace App\Repositories;

use App\Helpers\Qs;
use App\Models\Payment;

class PaymentRepo
{
    public function all()
    {
        return Payment::all();
    }

    public function getPayment($data)
    {
        return Payment::where($data)->with('my_class');
    }

    public function getGeneralPayment($data)
    {
        return Payment::whereNull('my_class_id')->where($data)->with('my_class');
    }

    public function getActivePayments()
    {
        return $this->getPayment(['year' => Qs::getCurrentSession()]);
    }

    public function getPaymentYears()
    {
        $years = Payment::select('year')->distinct()->pluck('year')->toArray();

        try {
            $ay = \App\Models\AcademicYear::pluck('name')->toArray();
            $years = array_unique(array_filter(array_merge($years, $ay)));
        } catch (\Exception $e) {
            // fallback
        }

        if (empty($years)) {
            $years = [Qs::getCurrentSession()];
        }

        return collect($years)->map(function ($y) {
            return (object) ['year' => $y];
        });
    }

    public function find($id)
    {
        return Payment::find($id);
    }

    public function create($data)
    {
        return Payment::create($data);
    }

    public function update($id, $data)
    {
        return Payment::find($id)->update($data);
    }

    public function delete($id)
    {
        return Payment::destroy($id);
    }
}
