<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingAndRbacMatrixTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role): User
    {
        $u = uniqid();
        return User::create([
            'name' => ucfirst($role) . ' ' . $u,
            'email' => $role . '_' . $u . '@sms.test',
            'username' => $role . '_' . $u,
            'user_type' => $role,
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'password' => Hash::make('Secret123!'),
            'photo' => 'global_assets/images/user.png',
        ]);
    }

    protected function makeStudentWithRecord(?User $parent = null): array
    {
        $classType = ClassType::first() ?: ClassType::create(['name' => 'Primary', 'code' => 'P']);
        $myClass = MyClass::first() ?: MyClass::create(['name' => 'Grade 1', 'class_type_id' => $classType->id]);
        $section = Section::where('my_class_id', $myClass->id)->first()
            ?: Section::create(['name' => 'A', 'my_class_id' => $myClass->id, 'active' => 1]);

        $student = $this->makeUser('student');
        $sr = StudentRecord::create([
            'user_id' => $student->id,
            'my_class_id' => $myClass->id,
            'section_id' => $section->id,
            'my_parent_id' => $parent ? $parent->id : null,
            'adm_no' => 'ADM' . rand(10000, 99999),
            'year_admitted' => date('Y'),
            'session' => Qs::getCurrentSession(),
        ]);

        return [$student, $sr];
    }

    protected function makeInvoice(User $student, float $amount = 2500, float $amtPaid = 0): array
    {
        $payment = Payment::create([
            'title' => 'Tuition Fee ' . uniqid(),
            'amount' => $amount,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'PAY_' . uniqid(),
        ]);

        $balance = max(0, $amount - $amtPaid);
        $pr = PaymentRecord::create([
            'payment_id' => $payment->id,
            'student_id' => $student->id,
            'ref_no' => 'REC_' . uniqid(),
            'amt_paid' => $amtPaid,
            'balance' => $balance,
            'paid' => $balance <= 0 ? 1 : 0,
            'year' => $payment->year,
        ]);

        return [$payment, $pr];
    }

    public function test_billing_admin_and_accountant_cannot_reset_or_destroy_while_super_admin_can()
    {
        $superAdmin = $this->makeUser('super_admin');
        $admin = $this->makeUser('admin');
        $accountant = $this->makeUser('accountant');
        [$student] = $this->makeStudentWithRecord();
        [$payment, $pr] = $this->makeInvoice($student, 1000, 500);
        [$deletablePayment] = $this->makeInvoice($student, 800, 0);

        $this->actingAs($admin)->delete(route('payments.reset_record', Qs::hash($pr->id)))->assertStatus(403);
        $this->actingAs($accountant)->delete(route('payments.reset_record', Qs::hash($pr->id)))->assertStatus(403);

        $this->actingAs($admin)->delete(route('payments.destroy', $deletablePayment->id))->assertStatus(403);
        $this->actingAs($accountant)->delete(route('payments.destroy', $deletablePayment->id))->assertStatus(403);

        $this->actingAs($superAdmin)->delete(route('payments.reset_record', Qs::hash($pr->id)))->assertStatus(302);
        $pr->refresh();
        $this->assertEquals(0.0, (float) $pr->amt_paid);

        $this->actingAs($superAdmin)->delete(route('payments.destroy', $deletablePayment->id))->assertStatus(302);
        $this->assertNull(Payment::find($deletablePayment->id));
    }

    public function test_teacher_and_librarian_have_zero_billing_access()
    {
        $teacher = $this->makeUser('teacher');
        $librarian = $this->makeUser('librarian');
        [$student, $sr] = $this->makeStudentWithRecord();
        [, $pr] = $this->makeInvoice($student, 1200, 0);

        foreach ([$teacher, $librarian] as $roleUser) {
            $this->actingAs($roleUser)->get(route('payments.index'))->assertStatus(403);
            $this->actingAs($roleUser)->get(route('payments.create'))->assertStatus(403);
            $this->actingAs($roleUser)->get(route('payments.manage'))->assertStatus(403);
            $this->actingAs($roleUser)->get(route('payments.monthly_billing'))->assertStatus(403);
            $this->actingAs($roleUser)->get(route('payments.reports'))->assertStatus(403);
            $this->actingAs($roleUser)->get(route('payments.invoice', [Qs::hash($student->id)]))->assertStatus(403);
            $this->actingAs($roleUser)->postJson(route('payments.pay_now', $pr->id), ['amt_paid' => 500])->assertStatus(403);
        }
    }

    public function test_student_invoice_is_strictly_read_only_and_blocks_unpaid_receipts()
    {
        [$student] = $this->makeStudentWithRecord();
        [$otherStudent] = $this->makeStudentWithRecord();
        [, $unpaidPr] = $this->makeInvoice($student, 1500, 0);
        [, $paidPr] = $this->makeInvoice($student, 1500, 1500);

        $res = $this->actingAs($student)->get(route('payments.invoice', [Qs::hash($student->id), Qs::getCurrentSession()]));
        $res->assertStatus(200);
        $res->assertSee('My Fee Dues & Receipts');
        $res->assertSee('Due / Pending at Accounts Desk');
        $res->assertDontSee('Manage Payment Records', false);
        $res->assertDontSee('class="ajax-pay"', false);
        $res->assertDontSee('Reset Payment', false);

        // Cannot view another student's invoice
        $this->actingAs($student)->get(route('payments.invoice', [Qs::hash($otherStudent->id)]))->assertStatus(403);

        // Cannot pay_now
        $this->actingAs($student)->postJson(route('payments.pay_now', $unpaidPr->id), ['amt_paid' => 500])->assertStatus(403);

        // Unpaid receipt blocked for student; paid receipt allowed
        $this->actingAs($student)->get(route('payments.receipts', Qs::hash($unpaidPr->id)))->assertStatus(403);
        $this->actingAs($student)->get(route('payments.pdf_receipts', Qs::hash($unpaidPr->id)))->assertStatus(403);
        $this->actingAs($student)->get(route('payments.receipts', Qs::hash($paidPr->id)))->assertStatus(200);
    }

    public function test_parent_fees_portal_and_read_only_child_ledger()
    {
        $parent = $this->makeUser('parent');
        [$child1] = $this->makeStudentWithRecord($parent);
        [$child2] = $this->makeStudentWithRecord($parent);
        [$unlinkedChild] = $this->makeStudentWithRecord();

        [, $unpaidPr] = $this->makeInvoice($child1, 2000, 0);
        [, $paidPr] = $this->makeInvoice($child1, 1000, 1000);

        // Multi-child parent fees summary page
        $summaryRes = $this->actingAs($parent)->get(route('my_children.fees'));
        $summaryRes->assertStatus(200);
        $summaryRes->assertSee('Children Fee Dues & Receipts');
        $summaryRes->assertSee($child1->name);
        $summaryRes->assertSee($child2->name);

        // Child ledger is read-only
        $ledgerRes = $this->actingAs($parent)->get(route('payments.invoice', [Qs::hash($child1->id), Qs::getCurrentSession()]));
        $ledgerRes->assertStatus(200);
        $ledgerRes->assertSee('Child Fee Ledger');
        $ledgerRes->assertDontSee('class="ajax-pay"', false);
        $ledgerRes->assertDontSee('Reset Payment', false);

        // Unlinked child blocked
        $this->actingAs($parent)->get(route('payments.invoice', [Qs::hash($unlinkedChild->id)]))->assertStatus(403);
        // Pay now blocked
        $this->actingAs($parent)->postJson(route('payments.pay_now', $unpaidPr->id), ['amt_paid' => 500])->assertStatus(403);
        // Unpaid receipt blocked; paid receipt allowed
        $this->actingAs($parent)->get(route('payments.receipts', Qs::hash($unpaidPr->id)))->assertStatus(403);
        $this->actingAs($parent)->get(route('payments.receipts', Qs::hash($paidPr->id)))->assertStatus(200);
    }

    public function test_cross_role_panel_isolation_on_support_team_modules()
    {
        $accountant = $this->makeUser('accountant');
        $librarian = $this->makeUser('librarian');
        $teacher = $this->makeUser('teacher');

        $this->actingAs($accountant)->get(route('study_materials.index'))->assertStatus(403);
        $this->actingAs($accountant)->get(route('wellness.index'))->assertStatus(403);
        $this->actingAs($accountant)->get(route('certificates.index'))->assertStatus(403);

        $this->actingAs($librarian)->get(route('study_materials.index'))->assertStatus(403);
        $this->actingAs($librarian)->get(route('wellness.index'))->assertStatus(403);
        $this->actingAs($librarian)->get(route('certificates.index'))->assertStatus(403);
        $this->actingAs($librarian)->get(route('visitors.index'))->assertStatus(403);
        $this->actingAs($librarian)->get(route('hostel_canteen.index'))->assertStatus(403);
        $this->actingAs($librarian)->get(route('transport.index'))->assertStatus(403);

        $this->actingAs($teacher)->get(route('visitors.index'))->assertStatus(403);
        $this->actingAs($teacher)->get(route('hostel_canteen.index'))->assertStatus(403);
        $this->actingAs($teacher)->get(route('transport.index'))->assertStatus(403);
    }
}
