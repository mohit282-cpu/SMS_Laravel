<?php

namespace Tests\Feature;

use App\Helpers\Qs;
use App\Models\ClassType;
use App\Models\MyClass;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\Models\Section;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoSidedBillingWorkflowTest extends TestCase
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

    protected function makeStudentWithParent(): array
    {
        $classType = ClassType::first() ?: ClassType::create(['name' => 'Primary', 'code' => 'P']);
        $myClass = MyClass::first() ?: MyClass::create(['name' => 'Grade 1', 'class_type_id' => $classType->id]);
        $section = Section::where('my_class_id', $myClass->id)->first()
            ?: Section::create(['name' => 'A', 'my_class_id' => $myClass->id, 'active' => 1]);

        $parent = $this->makeUser('parent');
        $student = $this->makeUser('student');

        $sr = StudentRecord::create([
            'user_id' => $student->id,
            'my_class_id' => $myClass->id,
            'section_id' => $section->id,
            'my_parent_id' => $parent->id,
            'adm_no' => 'ADM' . rand(10000, 99999),
            'year_admitted' => date('Y'),
            'session' => Qs::getCurrentSession(),
        ]);

        return [$student, $parent, $sr, $myClass];
    }

    public function test_accountant_assigns_edits_records_payments_and_student_parent_sync_in_real_time()
    {
        $accountant = $this->makeUser('accountant');
        [$student, $parent, $sr, $myClass] = $this->makeStudentWithParent();

        $fee = Payment::create([
            'title' => 'Annual Tuition Fee ' . uniqid(),
            'amount' => 5000.00,
            'my_class_id' => $myClass->id,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'FEE_' . uniqid(),
        ]);

        // 1. Accountant assigns fee item to student ledger
        $this->actingAs($accountant)
            ->postJson(route('billing.accountant.assign_fee', Qs::hash($student->id)), [
                'payment_id' => $fee->id,
                'discount_amt' => 500.00,
                'waiver_reason' => 'Merit Scholarship',
                'remarks' => 'Initial assignment',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $record = PaymentRecord::where('student_id', $student->id)->where('payment_id', $fee->id)->firstOrFail();
        $this->assertEquals(4500.00, (float) $record->balance);

        // Student & Parent live snapshot immediately reflects 4500 due
        $snap1 = $this->actingAs($student)
            ->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))
            ->assertStatus(200)
            ->json();
        $this->assertEquals(4500.00, (float) $snap1['summary']['remaining_due']);
        $this->assertCount(1, $snap1['payable_items']);
        $this->assertCount(0, $snap1['paid_receipts']);

        // 2. Accountant edits billing entry (custom amount override 6000, discount 1000 -> net 5000)
        $this->actingAs($accountant)
            ->patchJson(route('billing.accountant.update_entry', Qs::hash($record->id)), [
                'amount_override' => 6000.00,
                'discount_amt' => 1000.00,
                'waiver_reason' => 'Updated Sibling Concession',
                'remarks' => 'Adjusted by accounts',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $record->refresh();
        $this->assertEquals(5000.00, (float) $record->balance);

        // Parent snapshot sync_version changed and shows updated remaining due = 5000
        $snap2 = $this->actingAs($parent)
            ->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))
            ->assertStatus(200)
            ->json();
        $this->assertNotEquals($snap1['sync_version'], $snap2['sync_version']);
        $this->assertEquals(5000.00, (float) $snap2['summary']['remaining_due']);

        // 3. Accountant records partial payment of 2000 via eSewa
        $payRes1 = $this->actingAs($accountant)
            ->postJson(route('billing.accountant.record_payment', Qs::hash($record->id)), [
                'amt_paid' => 2000.00,
                'payment_method' => 'eSewa',
                'reference_no' => 'ESW-1001',
                'remarks' => 'First installment',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $receiptHash1 = $payRes1->json('receipt.hash');
        $this->assertNotEmpty($receiptHash1);

        // Cannot edit net payable below already paid (2000)
        $this->actingAs($accountant)
            ->patchJson(route('billing.accountant.update_entry', Qs::hash($record->id)), [
                'amount_override' => 1500.00,
                'discount_amt' => 0,
            ])
            ->assertStatus(422);

        // Student & Parent immediately see remaining due = 3000, 1 paid receipt
        $snap3 = $this->actingAs($student)
            ->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))
            ->assertStatus(200)
            ->json();
        $this->assertEquals(3000.00, (float) $snap3['summary']['remaining_due']);
        $this->assertEquals(2000.00, (float) $snap3['summary']['total_paid']);
        $this->assertCount(1, $snap3['payable_items']);
        $this->assertEquals('partial', $snap3['payable_items'][0]['status']);
        $this->assertCount(1, $snap3['paid_receipts']);

        // Both Student and Parent can view the issued receipt immediately
        $this->actingAs($student)->get(route('billing.receipt.show', $receiptHash1))->assertStatus(200)->assertSee('ESW-1001');
        $this->actingAs($parent)->get(route('billing.receipt.show', $receiptHash1))->assertStatus(200)->assertSee('ESW-1001');

        // 4. Accountant records remaining 3000 -> settled in full
        $this->actingAs($accountant)
            ->postJson(route('billing.accountant.record_payment', Qs::hash($record->id)), [
                'amt_paid' => 3000.00,
                'payment_method' => 'Bank Transfer',
                'reference_no' => 'BNK-2002',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $snap4 = $this->actingAs($parent)
            ->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))
            ->assertStatus(200)
            ->json();
        $this->assertEquals(0.0, (float) $snap4['summary']['remaining_due']);
        $this->assertEquals(5000.00, (float) $snap4['summary']['total_paid']);
        $this->assertCount(0, $snap4['payable_items']);
        $this->assertCount(2, $snap4['paid_receipts']);
    }

    public function test_accountant_can_void_erroneous_entry_and_sync_removes_due()
    {
        $accountant = $this->makeUser('accountant');
        [$student, , , $myClass] = $this->makeStudentWithParent();

        $fee = Payment::create([
            'title' => 'Lab Fee ' . uniqid(),
            'amount' => 1200.00,
            'my_class_id' => $myClass->id,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'LAB_' . uniqid(),
        ]);

        $this->actingAs($accountant)
            ->postJson(route('billing.accountant.assign_fee', Qs::hash($student->id)), [
                'payment_id' => $fee->id,
            ])
            ->assertStatus(200);

        $record = PaymentRecord::where('student_id', $student->id)->where('payment_id', $fee->id)->firstOrFail();

        $this->actingAs($accountant)
            ->postJson(route('billing.accountant.reverse_entry', Qs::hash($record->id)), [
                'reason' => 'Assigned to wrong student',
                'void_record' => true,
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $snap = $this->actingAs($student)
            ->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))
            ->assertStatus(200)
            ->json();
        $this->assertEquals(0.0, (float) $snap['summary']['remaining_due']);
        $this->assertCount(0, $snap['payable_items']);
    }

    public function test_strict_authorization_boundaries_for_student_parent_and_non_billing_roles()
    {
        $accountant = $this->makeUser('accountant');
        [$student, $parent, , $myClass] = $this->makeStudentWithParent();
        [$otherStudent, $otherParent] = $this->makeStudentWithParent();
        $teacher = $this->makeUser('teacher');

        $fee = Payment::create([
            'title' => 'Library Fee ' . uniqid(),
            'amount' => 800.00,
            'my_class_id' => $myClass->id,
            'year' => Qs::getCurrentSession(),
            'ref_no' => 'LIB_' . uniqid(),
        ]);

        $this->actingAs($accountant)
            ->postJson(route('billing.accountant.assign_fee', Qs::hash($student->id)), ['payment_id' => $fee->id])
            ->assertStatus(200);

        $record = PaymentRecord::where('student_id', $student->id)->where('payment_id', $fee->id)->firstOrFail();

        $payRes = $this->actingAs($accountant)
            ->postJson(route('billing.accountant.record_payment', Qs::hash($record->id)), ['amt_paid' => 800.00])
            ->assertStatus(200);
        $receiptHash = $payRes->json('receipt.hash');

        // Student & Parent cannot perform any accountant mutations
        foreach ([$student, $parent, $teacher] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->postJson(route('billing.accountant.assign_fee', Qs::hash($student->id)), ['payment_id' => $fee->id])
                ->assertStatus(403);
            $this->actingAs($unauthorized)
                ->patchJson(route('billing.accountant.update_entry', Qs::hash($record->id)), ['discount_amt' => 100])
                ->assertStatus(403);
            $this->actingAs($unauthorized)
                ->postJson(route('billing.accountant.record_payment', Qs::hash($record->id)), ['amt_paid' => 100])
                ->assertStatus(403);
            $this->actingAs($unauthorized)
                ->postJson(route('billing.accountant.reverse_entry', Qs::hash($record->id)), ['reason' => 'hack'])
                ->assertStatus(403);
        }

        // Cross-student & cross-parent isolation
        foreach ([$otherStudent, $otherParent, $teacher] as $outsider) {
            $this->actingAs($outsider)->get(route('billing.ledger', Qs::hash($student->id)))->assertStatus(403);
            $this->actingAs($outsider)->getJson(route('billing.ledger.snapshot', Qs::hash($student->id)))->assertStatus(403);
            $this->actingAs($outsider)->get(route('billing.receipt.show', $receiptHash))->assertStatus(403);
            $this->actingAs($outsider)->get(route('billing.receipt.pdf', $receiptHash))->assertStatus(403);
        }
    }
}
