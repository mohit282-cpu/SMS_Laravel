<?php

namespace App\Policies;

use App\Helpers\Qs;
use App\Models\PaymentRecord;
use App\Models\Receipt;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BillingPolicy
{
    use HandlesAuthorization;

    /**
     * Only Accountant, Admin, and Super Admin can perform billing mutations.
     */
    public function manageBilling(User $user): bool
    {
        return in_array($user->user_type, Qs::getTeamAccount(), true);
    }

    /**
     * View a student's billing ledger:
     * - Accounts team (super_admin, admin, accountant)
     * - The student themselves
     * - A parent linked to that student
     */
    public function viewStudentLedger(User $user, int $studentId): bool
    {
        if ($this->manageBilling($user)) {
            return true;
        }

        if ($user->user_type === 'student') {
            return (int) $user->id === (int) $studentId;
        }

        if ($user->user_type === 'parent') {
            return Qs::userIsMyChild($studentId, $user->id);
        }

        return false;
    }

    /**
     * View or download a specific paid receipt.
     */
    public function viewReceipt(User $user, Receipt $receipt): bool
    {
        if ($this->manageBilling($user)) {
            return true;
        }

        $pr = $receipt->pr;
        if (!$pr || (float) $receipt->amt_paid <= 0) {
            return false;
        }

        if ($user->user_type === 'student') {
            return (int) $pr->student_id === (int) $user->id && (bool) ($receipt->sent_to_student ?? true);
        }

        if ($user->user_type === 'parent') {
            return Qs::userIsMyChild($pr->student_id, $user->id) && (bool) ($receipt->sent_to_parent ?? true);
        }

        return false;
    }

    /**
     * View receipts belonging to a payment record (legacy / grouped receipt view).
     */
    public function viewPaymentRecordReceipts(User $user, PaymentRecord $record): bool
    {
        if ($this->manageBilling($user)) {
            return true;
        }

        if ((float) ($record->amt_paid ?? 0) <= 0) {
            return false;
        }

        return $this->viewStudentLedger($user, (int) $record->student_id);
    }
}
