<?php

namespace App\Http\Controllers\Billing;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\PaymentRecord;
use App\Models\StudentRecord;
use App\Services\BillingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PortalBillingController extends Controller
{
    protected BillingService $billing;

    public function __construct(BillingService $billing)
    {
        $this->billing = $billing;
    }

    /**
     * Student self-service billing portal (strictly read-only).
     */
    public function studentPortal($year = null)
    {
        if (!Qs::userIsStudent()) {
            abort(403);
        }

        $studentId = (int) Auth::id();
        if (!Gate::allows('billing.view-ledger', $studentId)) {
            abort(403);
        }

        $ledger = $this->billing->getStudentLedger($studentId, $year);
        $ledger['isAccountant'] = false;
        $ledger['isSuperAdmin'] = false;
        $ledger['parentChildren'] = collect();

        return view('billing.portal.ledger', $ledger);
    }

    /**
     * Parent family fee overview across all linked children.
     */
    public function parentPortal()
    {
        if (!Qs::userIsParent()) {
            abort(403);
        }

        $students = StudentRecord::with(['user', 'my_class', 'section'])
            ->where('my_parent_id', Auth::id())
            ->get();

        if ($students->count() === 1) {
            return redirect()->route('payments.invoice', [Qs::hash($students->first()->user_id), Qs::getCurrentSession()]);
        }

        $session = Qs::getCurrentSession();
        $summaries = [];

        foreach ($students as $sr) {
            $records = PaymentRecord::active()
                ->with('payment')
                ->where('student_id', $sr->user_id)
                ->where('year', $session)
                ->get();

            $summaries[$sr->user_id] = [
                'billed' => round((float) $records->sum(fn (PaymentRecord $rec) => $rec->gross_amount), 2),
                'discount' => round((float) $records->sum(fn (PaymentRecord $rec) => (float) ($rec->discount_amt ?? 0)), 2),
                'paid' => round((float) $records->sum(fn (PaymentRecord $rec) => (float) ($rec->amt_paid ?? 0)), 2),
                'balance' => round((float) $records->sum(fn (PaymentRecord $rec) => (float) ($rec->balance ?? 0)), 2),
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
