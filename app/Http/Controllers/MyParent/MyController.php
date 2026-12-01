<?php

namespace App\Http\Controllers\MyParent;
use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\PaymentRecord;
use App\Repositories\StudentRepo;
use Illuminate\Support\Facades\Auth;

class MyController extends Controller
{
    protected $student;
    public function __construct(StudentRepo $student)
    {
        $this->student = $student;
    }

    public function children()
    {
        $data['students'] = $this->student->getRecord(['my_parent_id' => Auth::user()->id])->with(['my_class', 'section'])->get();

        return view('pages.parent.children', $data);
    }

    public function fees()
    {
        $students = $this->student->getRecord(['my_parent_id' => Auth::user()->id])->with(['user', 'my_class', 'section'])->get();

        if ($students->count() === 1) {
            return redirect()->route('payments.invoice', [Qs::hash($students->first()->user_id), Qs::getCurrentSession()]);
        }

        $summaries = [];
        $session = Qs::getCurrentSession();
        foreach ($students as $sr) {
            $records = PaymentRecord::with('payment')
                ->where('student_id', $sr->user_id)
                ->where('year', $session)
                ->get();

            $summaries[$sr->user_id] = [
                'billed' => $records->sum(function ($rec) {
                    return (float) optional($rec->payment)->amount;
                }),
                'discount' => $records->sum(function ($rec) {
                    return (float) ($rec->discount_amt ?? 0);
                }),
                'paid' => $records->sum(function ($rec) {
                    return (float) ($rec->amt_paid ?? 0);
                }),
                'balance' => $records->sum(function ($rec) {
                    return (float) ($rec->balance ?? 0);
                }),
                'unpaid_count' => $records->where('paid', 0)->count(),
            ];
        }

        return view('pages.parent.fees', [
            'students' => $students,
            'summaries' => $summaries,
            'session' => $session,
        ]);
    }

}