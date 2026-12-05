<?php

namespace App\Http\Controllers\SupportTeam;

use App\Helpers\Qs;
use App\Helpers\Pay;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\PaymentCreate;
use App\Http\Requests\Payment\PaymentUpdate;
use App\Models\Setting;
use App\Repositories\MyClassRepo;
use App\Repositories\PaymentRepo;
use App\Repositories\StudentRepo;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use PDF;

class PaymentController extends Controller
{
    protected $my_class, $pay, $student, $year;

    public function __construct(MyClassRepo $my_class, PaymentRepo $pay, StudentRepo $student)
    {
        $this->my_class = $my_class;
        $this->pay = $pay;
        $this->student = $student;

        $this->middleware('teamAccount');
        $this->middleware('super_admin', ['only' => ['destroy']]);
        $this->middleware(function ($request, $next) {
            $this->year = $this->getYear();
            return $next($request);
        });
    }

    public function getYear()
    {
        if (!$this->year) {
            $this->year = Qs::getCurrentSession();
        }
        return $this->year;
    }

    public function __get($name)
    {
        if ($name === 'year') {
            return $this->getYear();
        }
        return null;
    }

    public function index()
    {
        $year = $this->getYear();
        return $this->show($year);
    }

    public function show($year)
    {
        $d['payments'] = $this->pay->getPayment(['year' => $year])->get();
        $d['selected'] = true;
        $d['my_classes'] = $this->my_class->all();
        $d['years'] = $this->pay->getPaymentYears();
        $d['year'] = $year;

        return view('pages.support_team.payments.index', $d);
    }

    public function select_year(Request $req)
    {
        return Qs::goToRoute(['payments.show', $req->year]);
    }

    public function create()
    {
        $d['my_classes'] = $this->my_class->all();
        $d['students'] = \App\Models\StudentRecord::with(['user', 'my_class', 'section'])
            ->where('grad', 0)
            ->get()
            ->sortBy(fn ($sr) => strtolower((string) optional($sr->user)->name));
        $d['bus_students_count'] = \App\Models\StudentTransport::where('is_active', true)->distinct('student_record_id')->count('student_record_id');
        $d['hostel_students_count'] = \App\Models\StudentRecord::where('grad', 0)
            ->where(function ($q) {
                $q->whereNotNull('dorm_id')
                  ->orWhereIn('id', \App\Models\HostelAllocation::where('status', 'active')->select('student_record_id'));
            })->count();

        return view('pages.support_team.payments.create', $d);
    }

    public function store(PaymentCreate $req)
    {
        $year = $this->getYear();
        if (!$year) {
            return response()->json(['msg' => __('No active academic session found. Please configure an academic year first.')], 422);
        }

        $targetScope = $req->input('target_scope') ?: \App\Models\Payment::TARGET_ALL;
        $targetStudentIds = array_values(array_unique(array_map('intval', (array) $req->input('target_student_ids', []))));

        $data = $req->except(['target_student_ids']);
        $data['year'] = $year;
        $data['ref_no'] = Pay::genRefCode();
        $data['method'] = $req->input('method') ?: 'Cash';
        $data['target_scope'] = $targetScope;

        if (!empty($data['due_date_bs'])) {
            $data['due_date'] = app(\App\Services\NepaliDateService::class)->toAdDateString($data['due_date_bs']);
        }

        $assignedCount = 0;
        $payment = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $targetScope, $targetStudentIds, &$assignedCount) {
            $payment = $this->pay->create($data);

            if ($targetScope === \App\Models\Payment::TARGET_SPECIFIC && !empty($targetStudentIds)) {
                $payment->targetStudents()->sync($targetStudentIds);
            }

            if ($targetScope !== \App\Models\Payment::TARGET_ALL) {
                $billing = app(\App\Services\BillingService::class);
                $query = \App\Models\StudentRecord::query()->where('grad', 0);

                if (!empty($payment->my_class_id)) {
                    $query->where('my_class_id', $payment->my_class_id);
                }

                if ($targetScope === \App\Models\Payment::TARGET_BUS) {
                    $query->whereIn('id', \App\Models\StudentTransport::where('is_active', true)->select('student_record_id'));
                } elseif ($targetScope === \App\Models\Payment::TARGET_HOSTEL) {
                    $query->where(function ($q) {
                        $q->whereNotNull('dorm_id')
                          ->orWhereIn('id', \App\Models\HostelAllocation::where('status', 'active')->select('student_record_id'));
                    });
                } elseif ($targetScope === \App\Models\Payment::TARGET_SPECIFIC) {
                    $query->whereIn('user_id', $targetStudentIds);
                }

                $matchingStudents = $query->get();
                foreach ($matchingStudents as $sr) {
                    try {
                        $billing->assignFeeItem((int) $sr->user_id, (int) $payment->id, [], (int) \Illuminate\Support\Facades\Auth::id());
                        $assignedCount++;
                    } catch (\InvalidArgumentException $e) {
                        // Already assigned; skip
                    }
                }
            }

            return $payment;
        });

        app(\App\Services\AuditLogService::class)->log(
            'payment.create',
            'finance',
            "Created fee/payment item '{$data['title']}' for Rs. {$data['amount']} (scope: {$targetScope}, auto-assigned: {$assignedCount})",
            $payment,
            [],
            ['title' => $data['title'], 'amount' => $data['amount'], 'my_class_id' => $data['my_class_id'] ?? null, 'target_scope' => $targetScope],
            'success'
        );

        return Qs::jsonStoreOk();
    }

    public function edit($id)
    {
        $d['payment'] = $pay = $this->pay->find($id);

        return is_null($pay) ? Qs::goWithDanger('payments.index') : view('pages.support_team.payments.edit', $d);
    }

    public function update(PaymentUpdate $req, $id)
    {
        $data = $req->only(['title', 'description']);
        $this->pay->update($id, $data);

        return Qs::jsonUpdateOk();
    }

    public function destroy($id)
    {
        if (!Qs::userIsSuperAdmin()) {
            abort(403);
        }

        $payment = $this->pay->find($id);
        if (!$payment) {
            return Qs::goWithDanger('payments.index');
        }

        $hasPaidRecords = \App\Models\PaymentRecord::where('payment_id', $id)->where('amt_paid', '>', 0)->exists();
        if ($hasPaidRecords) {
            return back()->with('flash_danger', __('Cannot delete fee structure with existing payments or receipts.'));
        }

        $payment->delete();

        app(\App\Services\AuditLogService::class)->log(
            'payment.delete',
            'finance',
            "Deleted payment item '{$payment->title}' (ID: {$payment->id})",
            $payment,
            ['title' => $payment->title, 'amount' => $payment->amount],
            [],
            'success'
        );

        return Qs::deleteOk('payments.index');
    }

    public function monthly_billing(Request $req)
    {
        $nepaliDate = app(\App\Services\NepaliDateService::class);
        $todayBs = $nepaliDate->today();

        $selectedYear = (int)$req->input('bs_year', $todayBs['year']);
        $selectedMonth = (int)$req->input('bs_month', $todayBs['month']);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = 1;
        }

        $classId = $req->input('my_class_id');

        $periodRange = $nepaliDate->getBsMonthAdRange($selectedYear, $selectedMonth);
        $months = $nepaliDate->getMonths();

        $query = \App\Models\PaymentRecord::where('bs_year', $selectedYear)
            ->where('bs_month', $selectedMonth)
            ->with(['payment', 'student']);

        if ($classId) {
            $query->whereHas('student.student_record', function($q) use ($classId) {
                $q->where('my_class_id', $classId);
            });
        }

        $records = $query->get();

        $totalBilled = $records->sum(function($r) {
            return (float) ($r->payment ? $r->payment->amount : 0);
        });
        $totalCollected = $records->sum(function($r) {
            return (float) $r->amt_paid;
        });
        $totalBalance = $records->sum(function($r) {
            return (float) $r->balance;
        });
        $totalDiscount = $records->sum(function($r) {
            return (float) ($r->discount_amt ?? 0);
        });

        $clearedCount = $records->where('paid', 1)->count();
        $unclearedCount = $records->where('paid', 0)->count();

        // Eligible students count for current filter
        $studentQuery = \App\Models\StudentRecord::query();
        if ($classId) {
            $studentQuery->where('my_class_id', $classId);
        }
        $eligibleStudentsCount = $studentQuery->count();

        $d = [
            'bs_year' => $selectedYear,
            'bs_month' => $selectedMonth,
            'my_class_id' => $classId,
            'my_classes' => $this->my_class->all(),
            'months' => $months,
            'periodRange' => $periodRange,
            'records' => $records,
            'totalBilled' => $totalBilled,
            'totalCollected' => $totalCollected,
            'totalBalance' => $totalBalance,
            'totalDiscount' => $totalDiscount,
            'clearedCount' => $clearedCount,
            'unclearedCount' => $unclearedCount,
            'eligibleStudentsCount' => $eligibleStudentsCount,
        ];

        return view('pages.support_team.payments.monthly_billing', $d);
    }

    public function generate_monthly_invoices(Request $req)
    {
        $this->validate($req, [
            'bs_year' => 'required|integer|between:2000,2090',
            'bs_month' => 'required|integer|between:1,12',
            'my_class_id' => 'nullable|exists:my_classes,id',
            'fee_category' => 'required|string|in:tuition,transport,hostel,computer_lab,all',
            'amount' => 'nullable|numeric|min:0|max:10000000',
            'due_day' => 'nullable|integer|between:1,32',
        ], [], [
            'bs_year' => 'BS Year',
            'bs_month' => 'BS Month',
            'my_class_id' => 'Class',
            'fee_category' => 'Fee Category',
            'amount' => 'Amount',
            'due_day' => 'Due Day',
        ]);

        $nepaliDate = app(\App\Services\NepaliDateService::class);
        $bsYear = (int)$req->input('bs_year');
        $bsMonth = (int)$req->input('bs_month');
        $classId = $req->input('my_class_id');
        $category = $req->input('fee_category');
        $customAmount = $req->filled('amount') ? (float)$req->input('amount') : null;

        $daysInMonth = $nepaliDate->getDaysInBsMonth($bsYear, $bsMonth);
        $dueDay = (int)($req->input('due_day') ?: 15);
        if ($dueDay > $daysInMonth) {
            $dueDay = $daysInMonth;
        }

        // Calculate AD due date
        $dueDateConv = $nepaliDate->bsToAd($bsYear, $bsMonth, $dueDay);
        $dueDateAd = $dueDateConv['ad_date'];
        $dueDateBs = sprintf('%04d-%02d-%02d', $bsYear, $bsMonth, $dueDay);

        $monthName = $nepaliDate->getBsMonthName($bsMonth, 'en');
        $monthNameNe = $nepaliDate->getBsMonthName($bsMonth, 'ne');

        // Classes to process
        $classes = $classId ? $this->my_class->find($classId) : $this->my_class->all();
        if ($classId && !($classes instanceof \Illuminate\Database\Eloquent\Collection)) {
            $classes = collect([$classes]);
        }

        // Fee categories to process
        $categories = ($category === 'all')
            ? ['tuition', 'transport', 'hostel', 'computer_lab']
            : [$category];

        $sessionYear = $this->year;

        $stats = \Illuminate\Support\Facades\DB::transaction(function() use (
            $classes, $categories, $bsYear, $bsMonth, $monthName, $monthNameNe,
            $dueDateAd, $dueDateBs, $customAmount, $sessionYear
        ) {
            $createdCount = 0;
            $skippedCount = 0;

            foreach ($classes as $cls) {
                // Determine eligible active students in this class
                $students = \App\Models\StudentRecord::where('my_class_id', $cls->id)
                    ->where('grad', 0)
                    ->with('user')
                    ->get();

                if ($students->isEmpty()) {
                    continue;
                }

                foreach ($categories as $cat) {
                    $catTitle = ucfirst(str_replace('_', ' ', $cat));
                    $paymentTitle = "Monthly {$catTitle} Fee - {$monthName} {$bsYear} BS ({$monthNameNe})";

                    // Determine amount for this class and category
                    if ($customAmount !== null) {
                        $feeAmount = $customAmount;
                    } else {
                        // Fetch from class type or default settings
                        $clsType = $cls->class_type ? strtolower($cls->class_type->code) : 'c';
                        $settingKey = 'next_term_fees_' . $clsType;
                        $defaultFee = \App\Models\Setting::where('type', $settingKey)->value('description');
                        $feeAmount = $defaultFee ? (float)$defaultFee : 2500.00;
                    }

                    // Find or create recurring Payment fee structure for this class, period, and category
                    $payment = \App\Models\Payment::firstOrCreate(
                        [
                            'my_class_id' => $cls->id,
                            'period_type' => 'monthly',
                            'fee_category' => $cat,
                            'bs_year' => $bsYear,
                            'bs_month' => $bsMonth,
                        ],
                        [
                            'title' => $paymentTitle,
                            'amount' => $feeAmount,
                            'ref_no' => \App\Helpers\Pay::genRefCode(),
                            'method' => 'cash',
                            'description' => "Monthly {$catTitle} charge for {$monthName} {$bsYear} BS",
                            'year' => $sessionYear,
                            'due_date' => $dueDateAd,
                            'due_date_bs' => $dueDateBs,
                        ]
                    );

                    // For each student in the class, generate PaymentRecord invoice idempotently
                    foreach ($students as $st) {
                        $existing = \App\Models\PaymentRecord::where('payment_id', $payment->id)
                            ->where('student_id', $st->user_id)
                            ->first();

                        if ($existing) {
                            $skippedCount++;
                            continue;
                        }

                        $discount = $this->computeStudentConcession((int) $st->id, (float) $payment->amount);
                        $netBal = max(0, round((float) $payment->amount - $discount, 2));

                        $pr = new \App\Models\PaymentRecord();
                        $pr->payment_id = $payment->id;
                        $pr->student_id = $st->user_id;
                        $pr->ref_no = mt_rand(10000000, 99999999);
                        $pr->amt_paid = 0.00;
                        $pr->balance = $netBal;
                        $pr->paid = $netBal <= 0 ? 1 : 0;
                        $pr->year = $payment->year;
                        $pr->bs_year = $bsYear;
                        $pr->bs_month = $bsMonth;
                        $pr->due_date = $dueDateAd;
                        $pr->due_date_bs = $dueDateBs;
                        $pr->discount_amt = $discount;
                        $pr->save();

                        $createdCount++;
                    }
                }
            }

            return ['created' => $createdCount, 'skipped' => $skippedCount];
        });

        $msg = __('Successfully generated :created monthly fee invoice(s). (:skipped already existed)', [
            'created' => $stats['created'],
            'skipped' => $stats['skipped'],
        ]);

        if ($req->ajax()) {
            return response()->json([
                'ok' => true,
                'msg' => $msg,
                'created' => $stats['created'],
                'skipped' => $stats['skipped'],
            ]);
        }

        return redirect()->route('payments.monthly_billing', [
            'bs_year' => $bsYear,
            'bs_month' => $bsMonth,
            'my_class_id' => $classId,
        ])->with('flash_success', $msg);
    }

    public function reports(Request $req)
    {
        $nepaliDate = app(\App\Services\NepaliDateService::class);
        $todayBs = $nepaliDate->today();

        $selectedYear = (int)$req->input('bs_year', $todayBs['year']);
        $classId = $req->input('my_class_id');

        $months = $nepaliDate->getMonths();

        // Calculate summary for each of the 12 BS months
        $monthlySummaries = [];
        $grandTotalBilled = 0;
        $grandTotalCollected = 0;
        $grandTotalBalance = 0;

        foreach ($months as $mNum => $mInfo) {
            $range = $nepaliDate->getBsMonthAdRange($selectedYear, $mNum);

            $query = \App\Models\PaymentRecord::where('bs_year', $selectedYear)
                ->where('bs_month', $mNum)
                ->with('payment');

            if ($classId) {
                $query->whereHas('student.student_record', function($q) use ($classId) {
                    $q->where('my_class_id', $classId);
                });
            }

            $records = $query->get();

            $billed = $records->sum(function($r) {
                $gross = (float) ($r->payment ? $r->payment->amount : 0);
                return max(0, round($gross - (float) ($r->discount_amt ?? 0), 2));
            });
            $collected = $records->sum(function($r) {
                return (float) $r->amt_paid;
            });
            $balance = $records->sum(function($r) {
                return (float) $r->balance;
            });
            $invoiceCount = $records->count();
            $paidCount = $records->where('paid', 1)->count();

            $rate = ($billed > 0) ? round(($collected / $billed) * 100, 1) : 0;

            $grandTotalBilled += $billed;
            $grandTotalCollected += $collected;
            $grandTotalBalance += $balance;

            $monthlySummaries[$mNum] = [
                'month_num' => $mNum,
                'name_en' => $mInfo['en'],
                'name_ne' => $mInfo['ne'],
                'start_ad' => $range['start_ad'],
                'end_ad' => $range['end_ad'],
                'days' => $range['days'],
                'billed' => $billed,
                'collected' => $collected,
                'balance' => $balance,
                'invoice_count' => $invoiceCount,
                'paid_count' => $paidCount,
                'rate' => $rate,
            ];
        }

        // Class-wise breakdown for selected year
        $classBreakdown = [];
        $classes = $this->my_class->all();
        $breakdownClasses = $classId ? $classes->where('id', (int) $classId) : $classes;
        foreach ($breakdownClasses as $cls) {
            $clsQuery = \App\Models\PaymentRecord::where('bs_year', $selectedYear)
                ->whereHas('student.student_record', function($q) use ($cls) {
                    $q->where('my_class_id', $cls->id);
                })
                ->with('payment');

            $clsRecords = $clsQuery->get();
            $clsBilled = $clsRecords->sum(function($r) {
                $gross = (float) ($r->payment ? $r->payment->amount : 0);
                return max(0, round($gross - (float) ($r->discount_amt ?? 0), 2));
            });
            $clsCollected = $clsRecords->sum(function($r) {
                return (float) $r->amt_paid;
            });
            $clsBalance = $clsRecords->sum(function($r) {
                return (float) $r->balance;
            });

            $classBreakdown[] = [
                'class_name' => $cls->name,
                'billed' => $clsBilled,
                'collected' => $clsCollected,
                'balance' => $clsBalance,
                'invoices' => $clsRecords->count(),
            ];
        }

        $overallRate = ($grandTotalBilled > 0) ? round(($grandTotalCollected / $grandTotalBilled) * 100, 1) : 0;

        $d = [
            'bs_year' => $selectedYear,
            'my_class_id' => $classId,
            'my_classes' => $classes,
            'monthlySummaries' => $monthlySummaries,
            'classBreakdown' => $classBreakdown,
            'grandTotalBilled' => $grandTotalBilled,
            'grandTotalCollected' => $grandTotalCollected,
            'grandTotalBalance' => $grandTotalBalance,
            'overallRate' => $overallRate,
        ];

        return view('pages.support_team.payments.reports', $d);
    }

    /**
     * Calculate total active scholarship/fee concession discount for a student invoice.
     */
    protected function computeStudentConcession(int $studentRecordId, float $grossAmount): float
    {
        if (!class_exists(\App\Models\FeeConcession::class) || $grossAmount <= 0) {
            return 0.0;
        }

        $concessions = \App\Models\FeeConcession::where('student_record_id', $studentRecordId)
            ->where('is_active', true)
            ->get();

        $totalDiscount = 0.0;
        foreach ($concessions as $c) {
            if ($c->concession_type === 'percentage') {
                $totalDiscount += round($grossAmount * min(100, (float) $c->amount_or_percent) / 100, 2);
            } else {
                $totalDiscount += (float) $c->amount_or_percent;
            }
        }

        return min($grossAmount, round($totalDiscount, 2));
    }
}
