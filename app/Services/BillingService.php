<?php

namespace App\Services;

use App\Helpers\NepaliHelper;
use App\Helpers\Pay;
use App\Helpers\Qs;
use App\Models\FinanceLedger;
use App\Models\FiscalYear;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\StudentRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class BillingService
{
    public const PAYMENT_METHODS = ['Cash', 'Bank Transfer', 'eSewa', 'Khalti', 'ConnectIPS', 'Cheque', 'Online'];

    /**
     * Build the authoritative, real-time billing ledger for a student.
     */
    public function getStudentLedger(int $studentId, ?string $year = null): array
    {
        $sr = StudentRecord::with(['user', 'my_class', 'section', 'my_parent'])
            ->where('user_id', $studentId)
            ->firstOrFail();

        $activeYear = $year ?: Qs::getCurrentSession();

        $recordsQuery = PaymentRecord::with(['payment', 'receipts.receiver', 'updatedBy'])
            ->where('student_id', $studentId);

        if ($year) {
            $recordsQuery->where('year', $year);
        }

        $allRecords = $recordsQuery->orderByDesc('created_at')->orderByDesc('id')->get();

        $activeRecords = $allRecords->filter(fn (PaymentRecord $r) => is_null($r->voided_at))->values();
        $voidedRecords = $allRecords->filter(fn (PaymentRecord $r) => !is_null($r->voided_at))->values();

        // Ensure balance consistency on read without side effects
        $mappedRecords = $activeRecords->map(function (PaymentRecord $r) {
            $gross = $r->gross_amount;
            $discount = round((float) ($r->discount_amt ?? 0), 2);
            $net = max(0.0, round($gross - $discount, 2));
            $paid = round((float) ($r->amt_paid ?? 0), 2);
            $remaining = max(0.0, round($net - $paid, 2));
            $status = $remaining <= 0.0 ? 'paid' : ($paid > 0.0 ? 'partial' : 'unpaid');

            return [
                'id' => $r->id,
                'hash' => Qs::hash($r->id),
                'payment_id' => $r->payment_id,
                'ref_no' => $r->ref_no,
                'title' => optional($r->payment)->title ?? __('Fee Item'),
                'fee_category' => optional($r->payment)->fee_category,
                'period_type' => optional($r->payment)->period_type,
                'bs_year' => $r->bs_year ?: optional($r->payment)->bs_year,
                'bs_month' => $r->bs_month ?: optional($r->payment)->bs_month,
                'bs_month_name' => $r->bs_month_name ?: optional($r->payment)->bs_month_name,
                'year' => $r->year,
                'due_date' => $r->due_date ?: optional($r->payment)->due_date,
                'due_date_bs' => $r->due_date_bs ?: optional($r->payment)->due_date_bs,
                'gross_amount' => $gross,
                'amount_override' => $r->amount_override,
                'discount_amt' => $discount,
                'waiver_reason' => $r->waiver_reason,
                'net_amount' => $net,
                'amt_paid' => $paid,
                'remaining_due' => $remaining,
                'status' => $status,
                'remarks' => $r->remarks,
                'updated_at' => optional($r->updated_at)->toIso8601String(),
                'updated_by_name' => optional($r->updatedBy)->name,
                'receipts_count' => $r->receipts->count(),
                'record' => $r,
            ];
        });

        $payableItems = $mappedRecords->filter(fn (array $item) => $item['remaining_due'] > 0.0)->values();
        $clearedItems = $mappedRecords->filter(fn (array $item) => $item['remaining_due'] <= 0.0)->values();

        // Collect all paid receipts across active records, newest first
        $receiptIds = $activeRecords->pluck('id')->all();
        $receipts = empty($receiptIds)
            ? collect()
            : Receipt::with(['pr.payment', 'receiver'])
                ->whereIn('pr_id', $receiptIds)
                ->where('amt_paid', '>', 0)
                ->orderByDesc('paid_at')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

        $paidReceipts = $receipts->map(function (Receipt $rc) {
            $paidAt = $rc->paid_at ?: $rc->created_at;
            return [
                'id' => $rc->id,
                'hash' => Qs::hash($rc->id),
                'pr_id' => $rc->pr_id,
                'pr_hash' => Qs::hash($rc->pr_id),
                'receipt_no' => $rc->receipt_no ?: ('RCPT-' . str_pad((string) $rc->id, 6, '0', STR_PAD_LEFT)),
                'fee_title' => optional(optional($rc->pr)->payment)->title ?? __('Fee Payment'),
                'invoice_ref' => optional($rc->pr)->ref_no,
                'year' => $rc->year,
                'amt_paid' => round((float) $rc->amt_paid, 2),
                'balance_after' => round((float) $rc->balance, 2),
                'payment_method' => $rc->payment_method ?: 'Cash',
                'reference_no' => $rc->reference_no,
                'remarks' => $rc->remarks,
                'received_by' => optional($rc->receiver)->name ?? __('Accounts Desk'),
                'paid_at' => optional($paidAt)->format('Y-m-d H:i'),
                'paid_at_iso' => optional($paidAt)->toIso8601String(),
                'status' => ((float) $rc->balance <= 0.0) ? 'Paid in Full' : 'Partial Payment',
                'view_url' => route('billing.receipt.show', Qs::hash($rc->id)),
                'pdf_url' => route('billing.receipt.pdf', Qs::hash($rc->id)),
            ];
        })->values();

        $totalBilled = round((float) $mappedRecords->sum('gross_amount'), 2);
        $totalDiscount = round((float) $mappedRecords->sum('discount_amt'), 2);
        $netPayable = round((float) $mappedRecords->sum('net_amount'), 2);
        $totalPaid = round((float) $mappedRecords->sum('amt_paid'), 2);
        $remainingDue = round((float) $mappedRecords->sum('remaining_due'), 2);

        $syncPayload = [
            $activeRecords->max('updated_at'),
            $receipts->max('updated_at'),
            $activeRecords->count(),
            $receipts->count(),
            number_format($netPayable, 2, '.', ''),
            number_format($totalPaid, 2, '.', ''),
            number_format($remainingDue, 2, '.', ''),
        ];

        $availableFeeStructures = Payment::where('year', $activeYear)
            ->where(function ($q) use ($sr) {
                $q->where('my_class_id', $sr->my_class_id)->orWhereNull('my_class_id');
            })
            ->orderBy('title')
            ->get();

        return [
            'sr' => $sr,
            'year' => $year,
            'active_year' => $activeYear,
            'summary' => [
                'total_billed' => $totalBilled,
                'total_discount' => $totalDiscount,
                'net_payable' => $netPayable,
                'total_paid' => $totalPaid,
                'remaining_due' => $remainingDue,
                'payable_count' => $payableItems->count(),
                'cleared_count' => $clearedItems->count(),
                'receipts_count' => $paidReceipts->count(),
                'sync_version' => sha1(json_encode($syncPayload)),
            ],
            'payable_items' => $payableItems,
            'cleared_items' => $clearedItems,
            'voided_items' => $voidedRecords,
            'paid_receipts' => $paidReceipts,
            'available_fee_structures' => $availableFeeStructures,
        ];
    }

    /**
     * Serialize a student ledger into a lightweight JSON snapshot for real-time polling.
     */
    public function getLedgerSnapshot(int $studentId, ?string $year = null): array
    {
        $ledger = $this->getStudentLedger($studentId, $year);

        return [
            'sync_version' => $ledger['summary']['sync_version'],
            'synced_at' => now()->toIso8601String(),
            'summary' => $ledger['summary'],
            'payable_items' => $ledger['payable_items']->map(function (array $item) {
                unset($item['record']);
                return $item;
            })->values(),
            'cleared_items' => $ledger['cleared_items']->map(function (array $item) {
                unset($item['record']);
                return $item;
            })->values(),
            'paid_receipts' => $ledger['paid_receipts']->values(),
        ];
    }

    /**
     * Assign a fee structure item to a student's ledger atomically.
     */
    public function assignFeeItem(int $studentId, int $paymentId, array $data, int $actorId): PaymentRecord
    {
        return DB::transaction(function () use ($studentId, $paymentId, $data, $actorId) {
            $sr = StudentRecord::where('user_id', $studentId)->firstOrFail();
            $payment = Payment::lockForUpdate()->findOrFail($paymentId);

            if ($payment->my_class_id && (int) $payment->my_class_id !== (int) $sr->my_class_id) {
                throw new InvalidArgumentException(__('Selected fee structure belongs to a different class.'));
            }

            $existing = PaymentRecord::where('student_id', $studentId)
                ->where('payment_id', $paymentId)
                ->whereNull('voided_at')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw new InvalidArgumentException(__('This fee item is already assigned to the student ledger.'));
            }

            $gross = isset($data['amount_override']) && $data['amount_override'] !== '' && $data['amount_override'] !== null
                ? round((float) $data['amount_override'], 2)
                : round((float) $payment->amount, 2);

            if ($gross < 0) {
                throw new InvalidArgumentException(__('Billed amount cannot be negative.'));
            }

            $discount = round((float) ($data['discount_amt'] ?? 0), 2);
            if ($discount < 0 || $discount > $gross) {
                throw new InvalidArgumentException(__('Discount must be between 0 and the billed amount.'));
            }

            $net = max(0.0, round($gross - $discount, 2));

            $record = PaymentRecord::create([
                'student_id' => $studentId,
                'payment_id' => $payment->id,
                'amount_override' => isset($data['amount_override']) && $data['amount_override'] !== '' && $data['amount_override'] !== null
                    ? $gross
                    : null,
                'amt_paid' => 0.00,
                'discount_amt' => $discount,
                'waiver_reason' => $data['waiver_reason'] ?? null,
                'balance' => $net,
                'paid' => $net <= 0.0 ? 1 : 0,
                'year' => $payment->year,
                'bs_year' => $payment->bs_year,
                'bs_month' => $payment->bs_month,
                'due_date' => $data['due_date'] ?? $payment->due_date,
                'due_date_bs' => $data['due_date_bs'] ?? $payment->due_date_bs,
                'remarks' => $data['remarks'] ?? null,
                'updated_by' => $actorId,
                'ref_no' => Pay::genRefCode(),
            ]);

            app(AuditLogService::class)->log(
                'billing.entry.assign',
                'finance',
                "Assigned fee '{$payment->title}' (Net Rs. {$net}) to student #{$studentId}",
                $record,
                [],
                ['gross' => $gross, 'discount_amt' => $discount, 'balance' => $net],
                'success'
            );

            return $record->fresh(['payment']);
        });
    }

    /**
     * Edit/update a student billing entry (amount override, discount/waiver, due date, remarks)
     * and recalculate remaining due atomically.
     */
    public function updateBillingEntry(int $recordId, array $data, int $actorId): PaymentRecord
    {
        return DB::transaction(function () use ($recordId, $data, $actorId) {
            $pr = PaymentRecord::where('id', $recordId)->lockForUpdate()->firstOrFail();
            if (!is_null($pr->voided_at)) {
                throw new InvalidArgumentException(__('Cannot edit a voided billing entry.'));
            }

            $payment = Payment::where('id', $pr->payment_id)->lockForUpdate()->firstOrFail();

            $oldState = [
                'amount_override' => $pr->amount_override,
                'discount_amt' => $pr->discount_amt,
                'waiver_reason' => $pr->waiver_reason,
                'balance' => $pr->balance,
                'paid' => $pr->paid,
                'remarks' => $pr->remarks,
            ];

            $gross = array_key_exists('amount_override', $data) && $data['amount_override'] !== '' && $data['amount_override'] !== null
                ? round((float) $data['amount_override'], 2)
                : (array_key_exists('amount_override', $data) ? round((float) $payment->amount, 2) : $pr->gross_amount);

            if ($gross < 0) {
                throw new InvalidArgumentException(__('Billed amount cannot be negative.'));
            }

            $discount = array_key_exists('discount_amt', $data)
                ? round((float) ($data['discount_amt'] ?? 0), 2)
                : round((float) ($pr->discount_amt ?? 0), 2);

            if ($discount < 0 || $discount > $gross) {
                throw new InvalidArgumentException(__('Discount must be between 0 and the billed amount.'));
            }

            $net = max(0.0, round($gross - $discount, 2));
            $paidSoFar = round((float) ($pr->amt_paid ?? 0), 2);

            if ($net < $paidSoFar) {
                throw new InvalidArgumentException(
                    __('Net payable (:net) cannot be less than amount already paid (:paid). Reverse the payment first.', [
                        'net' => number_format($net, 2),
                        'paid' => number_format($paidSoFar, 2),
                    ])
                );
            }

            $newBalance = max(0.0, round($net - $paidSoFar, 2));

            $updatePayload = [
                'amount_override' => array_key_exists('amount_override', $data)
                    ? (($data['amount_override'] !== '' && $data['amount_override'] !== null) ? $gross : null)
                    : $pr->amount_override,
                'discount_amt' => $discount,
                'waiver_reason' => array_key_exists('waiver_reason', $data) ? $data['waiver_reason'] : $pr->waiver_reason,
                'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $pr->due_date,
                'due_date_bs' => array_key_exists('due_date_bs', $data) ? $data['due_date_bs'] : $pr->due_date_bs,
                'remarks' => array_key_exists('remarks', $data) ? $data['remarks'] : $pr->remarks,
                'balance' => $newBalance,
                'paid' => $newBalance <= 0.0 ? 1 : 0,
                'updated_by' => $actorId,
            ];

            $pr->update($updatePayload);

            app(AuditLogService::class)->log(
                'billing.entry.update',
                'finance',
                "Updated billing entry #{$pr->ref_no} ({$payment->title}); new due Rs. {$newBalance}",
                $pr,
                $oldState,
                $updatePayload,
                'success'
            );

            return $pr->fresh(['payment']);
        });
    }

    /**
     * Record a full or partial payment, recalculate remaining dues, and immediately issue
     * a paid receipt linked to the transaction (accessible to Student and Parent).
     */
    public function recordPayment(int $recordId, array $data, int $actorId, ?string $idempotencyKey = null): array
    {
        $rawAmt = $data['amt_paid'] ?? null;
        if (!is_numeric($rawAmt) || !is_finite((float) $rawAmt) || (float) $rawAmt <= 0) {
            throw new InvalidArgumentException(__('Payment amount must be a valid positive number.'));
        }

        $payAmt = round((float) $rawAmt, 2);
        $method = trim((string) ($data['payment_method'] ?? 'Cash')) ?: 'Cash';
        $referenceNo = isset($data['reference_no']) ? trim((string) $data['reference_no']) : null;
        $remarks = isset($data['remarks']) ? trim((string) $data['remarks']) : null;
        $paidAt = !empty($data['payment_date']) ? \Carbon\Carbon::parse($data['payment_date']) : now();

        $operation = 'payment.pay_now';
        $canonicalPayload = [
            'pr_id' => $recordId,
            'amt_paid' => number_format($payAmt, 2, '.', ''),
        ];
        $payloadHash = hash('sha256', json_encode($canonicalPayload));

        if (!empty($idempotencyKey)) {
            $idempotencyKey = substr((string) $idempotencyKey, 0, 120);
            $existingIdem = DB::table('payment_idempotency_keys')
                ->where('user_id', $actorId)
                ->where('operation', $operation)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingIdem) {
                if ($existingIdem->payload_hash !== $payloadHash) {
                    return ['status_code' => 422, 'body' => ['msg' => __('Idempotency key has already been used with different payment parameters.')]];
                }
                if ($existingIdem->status === 'completed') {
                    $savedBody = json_decode($existingIdem->response_body, true);
                    if (is_array($savedBody)) {
                        $savedBody['duplicate'] = true;
                    }
                    return [
                        'status_code' => $existingIdem->response_code ?: 200,
                        'body' => $savedBody ?: ['ok' => true, 'msg' => __('Payment already processed.'), 'duplicate' => true],
                    ];
                }
                if ($existingIdem->status === 'processing') {
                    return ['status_code' => 409, 'body' => ['msg' => __('A payment with this idempotency key is currently being processed. Please wait.')]];
                }
            }
        }

        return DB::transaction(function () use ($recordId, $payAmt, $method, $referenceNo, $remarks, $paidAt, $actorId, $idempotencyKey, $operation, $payloadHash) {
            $idemId = null;
            if (!empty($idempotencyKey)) {
                try {
                    $idemId = DB::table('payment_idempotency_keys')->insertGetId([
                        'user_id' => $actorId,
                        'operation' => $operation,
                        'idempotency_key' => $idempotencyKey,
                        'payload_hash' => $payloadHash,
                        'status' => 'processing',
                        'payment_record_id' => $recordId,
                        'amount' => $payAmt,
                        'response_code' => 200,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Illuminate\Database\QueryException $qe) {
                    $conflict = DB::table('payment_idempotency_keys')
                        ->where('user_id', $actorId)
                        ->where('operation', $operation)
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();

                    if ($conflict) {
                        if ($conflict->payload_hash !== $payloadHash) {
                            return ['status_code' => 422, 'body' => ['msg' => __('Idempotency key has already been used with different payment parameters.')]];
                        }
                        if ($conflict->status === 'completed') {
                            $savedBody = json_decode($conflict->response_body, true);
                            if (is_array($savedBody)) {
                                $savedBody['duplicate'] = true;
                            }
                            return [
                                'status_code' => $conflict->response_code ?: 200,
                                'body' => $savedBody ?: ['ok' => true, 'msg' => __('Payment already processed.'), 'duplicate' => true],
                            ];
                        }
                    }

                    return ['status_code' => 409, 'body' => ['msg' => __('Concurrent payment request detected. Please retry.')]];
                }
            }

            $releaseIdemKey = function () use ($idemId) {
                if ($idemId) {
                    DB::table('payment_idempotency_keys')->where('id', $idemId)->delete();
                }
            };

            $pr = PaymentRecord::where('id', $recordId)->lockForUpdate()->first();
            if (!$pr) {
                $releaseIdemKey();
                return ['status_code' => 404, 'body' => ['msg' => __('msg.rnf')]];
            }

            if (!is_null($pr->voided_at)) {
                $releaseIdemKey();
                return ['status_code' => 422, 'body' => ['msg' => __('Cannot record payment on a voided billing entry.')]];
            }

            $payment = Payment::where('id', $pr->payment_id)->lockForUpdate()->first();
            if (!$payment) {
                $releaseIdemKey();
                return ['status_code' => 404, 'body' => ['msg' => __('msg.rnf')]];
            }

            $gross = !is_null($pr->amount_override) ? round((float) $pr->amount_override, 2) : round((float) $payment->amount, 2);
            $netTotal = max(0.0, round($gross - (float) ($pr->discount_amt ?? 0), 2));
            $currentPaid = round((float) ($pr->amt_paid ?? 0), 2);
            $outstanding = max(0.0, round($netTotal - $currentPaid, 2));

            if ($pr->paid || $outstanding <= 0.0) {
                if (!$pr->paid) {
                    $pr->update(['paid' => 1, 'balance' => 0.00, 'updated_by' => $actorId]);
                }
                $releaseIdemKey();
                return ['status_code' => 422, 'body' => ['msg' => __('This invoice has already been fully paid.')]];
            }

            if ($payAmt > $outstanding) {
                $releaseIdemKey();
                return [
                    'status_code' => 422,
                    'body' => [
                        'msg' => __('Payment amount exceeds the outstanding balance of :balance.', [
                            'balance' => number_format($outstanding, 2),
                        ]),
                    ],
                ];
            }

            $newPaid = round($currentPaid + $payAmt, 2);
            $newBalance = max(0.0, round($netTotal - $newPaid, 2));
            $isPaid = $newBalance <= 0.0 ? 1 : 0;

            $pr->update([
                'amt_paid' => $newPaid,
                'balance' => $newBalance,
                'paid' => $isPaid,
                'updated_by' => $actorId,
            ]);

            $receiptNo = 'RCPT-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            $receipt = Receipt::create([
                'pr_id' => $pr->id,
                'receipt_no' => $receiptNo,
                'amt_paid' => $payAmt,
                'balance' => $newBalance,
                'year' => $pr->year,
                'payment_method' => $method,
                'reference_no' => $referenceNo,
                'remarks' => $remarks,
                'received_by' => $actorId,
                'sent_to_student' => true,
                'sent_to_parent' => true,
                'sent_at' => now(),
                'paid_at' => $paidAt,
            ]);

            if (class_exists(FinanceLedger::class)) {
                $todayAd = $paidAt->toDateString();
                $accountHead = in_array(strtolower($method), ['bank', 'bank transfer', 'connectips', 'cheque', 'esewa', 'khalti', 'online'], true)
                    ? 'bank'
                    : 'cash';

                FinanceLedger::create([
                    'fiscal_year_id' => optional(FiscalYear::current())->id,
                    'entry_date_ad' => $todayAd,
                    'entry_date_bs' => NepaliHelper::adToBs($todayAd),
                    'entry_type' => 'income',
                    'voucher_type' => 'receipt',
                    'category' => 'Student Fee Collection',
                    'account_head' => $accountHead,
                    'amount' => $payAmt,
                    'reference_no' => $receiptNo,
                    'party_name' => optional($pr->student)->name ?? ('Student #' . $pr->student_id),
                    'description' => "Fee payment ({$payment->title}) via {$method}",
                    'recorded_by' => $actorId,
                ]);
            }

            app(AuditLogService::class)->log(
                'payment.pay',
                'finance',
                "Recorded payment of Rs. {$payAmt} ({$method}) for #{$pr->ref_no}; Receipt {$receiptNo}; remaining Rs. {$newBalance}",
                $pr,
                ['amt_paid' => $currentPaid, 'balance' => $outstanding],
                ['amt_paid' => $newPaid, 'balance' => $newBalance, 'receipt_no' => $receiptNo],
                'success'
            );

            $responseBody = [
                'ok' => true,
                'msg' => __('Payment recorded and official receipt issued.'),
                'receipt' => [
                    'id' => $receipt->id,
                    'hash' => Qs::hash($receipt->id),
                    'receipt_no' => $receiptNo,
                    'amt_paid' => $payAmt,
                    'balance' => $newBalance,
                    'view_url' => route('billing.receipt.show', Qs::hash($receipt->id)),
                    'pdf_url' => route('billing.receipt.pdf', Qs::hash($receipt->id)),
                ],
                'record' => [
                    'id' => $pr->id,
                    'amt_paid' => $newPaid,
                    'balance' => $newBalance,
                    'paid' => $isPaid,
                ],
            ];

            if ($idemId) {
                DB::table('payment_idempotency_keys')->where('id', $idemId)->update([
                    'status' => 'completed',
                    'response_code' => 200,
                    'response_body' => json_encode($responseBody),
                    'updated_at' => now(),
                ]);
            }

            return ['status_code' => 200, 'body' => $responseBody];
        });
    }

    /**
     * Reverse payments on a billing entry (and optionally void the entry).
     */
    public function reverseEntry(int $recordId, string $reason, int $actorId, bool $voidRecord = false): PaymentRecord
    {
        return DB::transaction(function () use ($recordId, $reason, $actorId, $voidRecord) {
            $pr = PaymentRecord::where('id', $recordId)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('id', $pr->payment_id)->lockForUpdate()->first();

            $oldPaid = round((float) ($pr->amt_paid ?? 0), 2);
            $oldBalance = round((float) ($pr->balance ?? 0), 2);
            $gross = !is_null($pr->amount_override)
                ? round((float) $pr->amount_override, 2)
                : round((float) optional($payment)->amount, 2);
            $netTotal = max(0.0, round($gross - (float) ($pr->discount_amt ?? 0), 2));

            Receipt::where('pr_id', $pr->id)->delete();

            $pr->update([
                'amt_paid' => 0.00,
                'paid' => 0,
                'balance' => $voidRecord ? 0.00 : $netTotal,
                'voided_at' => $voidRecord ? now() : null,
                'void_reason' => $voidRecord ? $reason : null,
                'updated_by' => $actorId,
            ]);

            if ($oldPaid > 0 && class_exists(FinanceLedger::class)) {
                $todayAd = now()->toDateString();
                FinanceLedger::create([
                    'fiscal_year_id' => optional(FiscalYear::current())->id,
                    'entry_date_ad' => $todayAd,
                    'entry_date_bs' => NepaliHelper::adToBs($todayAd),
                    'entry_type' => 'expense',
                    'voucher_type' => 'journal',
                    'category' => 'Student Fee Reversal',
                    'account_head' => strtolower((string) (optional($payment)->method ?? 'cash')) === 'bank' ? 'bank' : 'cash',
                    'amount' => $oldPaid,
                    'reference_no' => 'REV-' . $pr->ref_no,
                    'party_name' => optional($pr->student)->name ?? ('Student #' . $pr->student_id),
                    'description' => "Reversal of payment record #{$pr->ref_no}: {$reason}",
                    'recorded_by' => $actorId,
                ]);
            }

            app(AuditLogService::class)->log(
                $voidRecord ? 'billing.entry.void' : 'payment.reset',
                'finance',
                ($voidRecord ? 'Voided' : 'Reversed') . " billing entry #{$pr->ref_no} (Rs. {$oldPaid}): {$reason}",
                $pr,
                ['amt_paid' => $oldPaid, 'balance' => $oldBalance],
                ['amt_paid' => 0, 'balance' => $pr->balance, 'voided_at' => $pr->voided_at],
                'success'
            );

            return $pr->fresh(['payment']);
        });
    }
}
