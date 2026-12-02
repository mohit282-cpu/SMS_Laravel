<?php

namespace App\Http\Controllers\Billing;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\StudentRecord;
use App\Repositories\MyClassRepo;
use App\Repositories\StudentRepo;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use PDF;

class AccountantBillingController extends Controller
{
    protected BillingService $billing;
    protected MyClassRepo $myClass;
    protected StudentRepo $studentRepo;

    public function __construct(BillingService $billing, MyClassRepo $myClass, StudentRepo $studentRepo)
    {
        $this->billing = $billing;
        $this->myClass = $myClass;
        $this->studentRepo = $studentRepo;

        $this->middleware('teamAccount')->except(['ledger', 'snapshot', 'receipt', 'pdfReceipt', 'legacyReceipts', 'legacyPdfReceipts']);
    }

    /**
     * Accountant class/student fee collection selector.
     */
    public function manage($classId = null)
    {
        $d['my_classes'] = $this->myClass->all();
        $d['selected'] = false;

        if ($classId) {
            $students = $this->studentRepo->getRecord(['my_class_id' => $classId])->with(['user', 'my_class', 'section'])->get();
            if ($students->isEmpty()) {
                return Qs::goWithDanger('payments.manage', __('msg.rnf'));
            }

            $studentIds = $students->pluck('user_id')->all();
            $balances = PaymentRecord::active()
                ->whereIn('student_id', $studentIds)
                ->selectRaw('student_id, SUM(balance) as remaining_due, SUM(amt_paid) as total_paid, COUNT(*) as items_count')
                ->groupBy('student_id')
                ->get()
                ->keyBy('student_id');

            $d['students'] = $students;
            $d['balances'] = $balances;
            $d['selected'] = true;
            $d['my_class_id'] = $classId;
        }

        return view('billing.accountant.manage', $d);
    }

    /**
     * Handle class selection POST and initialize any missing class fee structures for students.
     */
    public function selectClass(Request $req)
    {
        $req->validate([
            'my_class_id' => 'required|exists:my_classes,id',
        ], [], ['my_class_id' => 'Class']);

        $classId = (int) $req->my_class_id;
        $session = Qs::getCurrentSession();

        $payments = \App\Models\Payment::where('year', $session)
            ->where(function ($q) use ($classId) {
                $q->where('my_class_id', $classId)->orWhereNull('my_class_id');
            })
            ->get();

        $students = $this->studentRepo->getRecord(['my_class_id' => $classId])->get();

        if ($payments->isNotEmpty() && $students->isNotEmpty()) {
            foreach ($payments as $p) {
                foreach ($students as $st) {
                    if (!$p->appliesToStudentRecord($st)) {
                        continue;
                    }
                    try {
                        $this->billing->assignFeeItem((int) $st->user_id, (int) $p->id, [], (int) Auth::id());
                    } catch (InvalidArgumentException $e) {
                        // Already assigned; skip cleanly
                    }
                }
            }
        }

        return Qs::goToRoute(['payments.manage', $classId]);
    }

    /**
     * Unified ledger route: routes Accountant to Accountant Workbench,
     * and Student/Parent to their strictly read-only Billing Portal.
     */
    public function ledger($studentId, $year = null)
    {
        $resolvedId = (int) (Qs::decodeHash($studentId) ?: $studentId);
        if ($resolvedId <= 0) {
            return Qs::goWithDanger();
        }

        if (!Gate::allows('billing.view-ledger', $resolvedId)) {
            abort(403);
        }

        $sr = StudentRecord::with(['user', 'my_class', 'section'])->where('user_id', $resolvedId)->first();
        if (!$sr) {
            return Qs::userIsTeamAccount()
                ? Qs::goWithDanger('payments.manage')
                : abort(404);
        }

        $ledger = $this->billing->getStudentLedger($resolvedId, $year);
        $ledger['paymentMethods'] = BillingService::PAYMENT_METHODS;
        $ledger['isAccountant'] = Qs::userIsTeamAccount();
        $ledger['isSuperAdmin'] = Qs::userIsSuperAdmin();

        if (Qs::userIsTeamAccount()) {
            return view('billing.accountant.ledger', $ledger);
        }

        $ledger['parentChildren'] = Qs::userIsParent()
            ? StudentRecord::with(['user', 'my_class', 'section'])
                ->where('my_parent_id', Auth::id())
                ->get()
            : collect();

        return view('billing.portal.ledger', $ledger);
    }

    /**
     * Live-sync JSON snapshot endpoint (shared by Accountant and Student/Parent).
     */
    public function snapshot($studentId, $year = null)
    {
        $resolvedId = (int) (Qs::decodeHash($studentId) ?: $studentId);
        if ($resolvedId <= 0) {
            abort(404);
        }

        if (!Gate::allows('billing.view-ledger', $resolvedId)) {
            abort(403);
        }

        return response()->json($this->billing->getLedgerSnapshot($resolvedId, $year))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Accountant: Assign an existing fee structure item to a student's ledger.
     */
    public function assignFee(Request $req, $studentId)
    {
        $resolvedId = (int) (Qs::decodeHash($studentId) ?: $studentId);
        $validated = $req->validate([
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'amount_override' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'discount_amt' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'waiver_reason' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'due_date_bs' => ['nullable', 'string', 'max:20'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->billing->assignFeeItem(
                $resolvedId,
                (int) $validated['payment_id'],
                $validated,
                (int) Auth::id()
            );

            if ($req->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'msg' => __('Fee item added to student ledger.'),
                    'record_id' => $record->id,
                ]);
            }

            return back()->with('flash_success', __('Fee item added to student ledger.'));
        } catch (InvalidArgumentException $e) {
            if ($req->expectsJson()) {
                return response()->json(['msg' => $e->getMessage()], 422);
            }

            return back()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Accountant: Edit/update a student billing entry and recalculate remaining due.
     */
    public function updateEntry(Request $req, $recordId)
    {
        $resolvedId = (int) (Qs::decodeHash($recordId) ?: $recordId);
        $validated = $req->validate([
            'amount_override' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'discount_amt' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],
            'waiver_reason' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'due_date_bs' => ['nullable', 'string', 'max:20'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->billing->updateBillingEntry($resolvedId, $validated, (int) Auth::id());

            if ($req->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'msg' => __('Billing entry updated and dues recalculated.'),
                    'record' => [
                        'id' => $record->id,
                        'balance' => $record->balance,
                        'paid' => $record->paid,
                    ],
                ]);
            }

            return back()->with('flash_success', __('Billing entry updated and dues recalculated.'));
        } catch (InvalidArgumentException $e) {
            if ($req->expectsJson()) {
                return response()->json(['msg' => $e->getMessage()], 422);
            }

            return back()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Accountant: Record full or partial payment and immediately issue a paid receipt.
     */
    public function recordPayment(Request $req, $recordId)
    {
        $resolvedId = (int) (Qs::decodeHash($recordId) ?: $recordId);
        $validated = $req->validate([
            'amt_paid' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], [], ['amt_paid' => 'Amount Paid']);

        $idempotencyKey = $req->input('idempotency_key') ?: $req->header('X-Idempotency-Key');

        try {
            $result = $this->billing->recordPayment($resolvedId, $validated, (int) Auth::id(), $idempotencyKey);

            if ($req->expectsJson() || $req->ajax() || $req->routeIs('payments.pay_now')) {
                return response()->json($result['body'], $result['status_code']);
            }

            if ($result['status_code'] >= 400) {
                return back()->with('flash_danger', $result['body']['msg'] ?? __('Payment failed.'));
            }

            return back()->with('flash_success', $result['body']['msg'] ?? __('Payment recorded and receipt issued.'));
        } catch (InvalidArgumentException $e) {
            if ($req->expectsJson() || $req->ajax() || $req->routeIs('payments.pay_now')) {
                return response()->json(['msg' => $e->getMessage()], 422);
            }

            return back()->with('flash_danger', $e->getMessage());
        }
    }

    /**
     * Super Admin / Accountant: Reverse/void a billing entry.
     * Note: `payments.reset_record` remains strictly Super Admin only.
     */
    public function reverseEntry(Request $req, $recordId)
    {
        if (!Qs::userIsSuperAdmin() && $req->routeIs('payments.reset_record')) {
            abort(403);
        }

        $resolvedId = (int) (Qs::decodeHash($recordId) ?: $recordId);
        $reason = trim((string) $req->input('reason', 'Administrative reversal'));
        $voidRecord = (bool) $req->boolean('void_record', false);

        $this->billing->reverseEntry($resolvedId, $reason ?: 'Administrative reversal', (int) Auth::id(), $voidRecord);

        if ($req->expectsJson()) {
            return response()->json(['ok' => true, 'msg' => __('Billing entry reversed.')]);
        }

        return back()->with('flash_success', __('msg.update_ok'));
    }

    /**
     * View an individual official paid receipt.
     */
    public function receipt($receiptId)
    {
        $data = $this->resolveSingleReceiptData($receiptId);

        return view('billing.receipt', $data);
    }

    /**
     * Download PDF of an individual official paid receipt.
     */
    public function pdfReceipt($receiptId)
    {
        $data = $this->resolveSingleReceiptData($receiptId);
        $pdfName = ($data['receipt']->receipt_no ?: 'Receipt_' . $data['receipt']->id) . '.pdf';

        return PDF::loadView('billing.receipt', $data)->download($pdfName);
    }

    /**
     * Legacy grouped receipt view by PaymentRecord ID (authorized via BillingPolicy).
     */
    public function legacyReceipts($prId)
    {
        $data = $this->resolveRecordReceiptsData($prId);
        if ($data instanceof \Illuminate\Http\RedirectResponse) {
            return $data;
        }

        return view('billing.receipt', $data);
    }

    /**
     * Legacy grouped PDF receipt download by PaymentRecord ID.
     */
    public function legacyPdfReceipts($prId)
    {
        $data = $this->resolveRecordReceiptsData($prId);
        if ($data instanceof \Illuminate\Http\RedirectResponse) {
            return $data;
        }

        $pdfName = 'Receipt_' . $data['pr']->ref_no . '.pdf';

        return PDF::loadView('billing.receipt', $data)->download($pdfName);
    }

    protected function resolveSingleReceiptData($receiptId): array
    {
        $resolvedId = (int) (Qs::decodeHash($receiptId) ?: $receiptId);
        $receipt = Receipt::with(['pr.payment', 'pr.student', 'receiver'])->findOrFail($resolvedId);

        if (!Gate::allows('billing.view-receipt', $receipt)) {
            abort(403, __('Receipt is only available after a payment is recorded at the Accounts Desk.'));
        }

        $pr = $receipt->pr;
        $sr = StudentRecord::with(['user', 'my_class', 'section'])->where('user_id', $pr->student_id)->first();
        $settings = Setting::all()->flatMap(fn ($s) => [$s->type => $s->description]);

        return [
            'receipt' => $receipt,
            'pr' => $pr,
            'receipts' => collect([$receipt]),
            'payment' => $pr->payment,
            'sr' => $sr,
            's' => $settings,
        ];
    }

    protected function resolveRecordReceiptsData($prId)
    {
        $resolvedId = (int) (Qs::decodeHash($prId) ?: $prId);
        $pr = PaymentRecord::with(['payment', 'receipts.receiver', 'student'])->find($resolvedId);

        if (!$pr) {
            return back()->with('flash_danger', __('msg.rnf'));
        }

        if (!Gate::allows('billing.view-record-receipts', $pr)) {
            abort(403, __('Receipt is only available after a payment is recorded at the Accounts Desk.'));
        }

        $sr = StudentRecord::with(['user', 'my_class', 'section'])->where('user_id', $pr->student_id)->first();
        $settings = Setting::all()->flatMap(fn ($s) => [$s->type => $s->description]);

        return [
            'receipt' => $pr->receipts->sortByDesc('id')->first(),
            'pr' => $pr,
            'receipts' => $pr->receipts()->orderByDesc('id')->get(),
            'payment' => $pr->payment,
            'sr' => $sr,
            's' => $settings,
        ];
    }
}
