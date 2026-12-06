<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PasswordResetService
{
    /**
     * Reset a user's password to a cryptographically random temporary password,
     * enforce password change on next login, and log the audit event without
     * ever recording the plain-text credential.
     *
     * @param  \App\User  $targetUser
     * @param  \App\User  $actor
     * @return array<string, mixed>
     */
    public function resetToTemporaryPassword(User $targetUser, User $actor): array
    {
        $tempPassword = $this->generateReadableTemporaryPassword(12);

        DB::transaction(function () use ($targetUser, $tempPassword) {
            $updates = [
                'password' => Hash::make($tempPassword),
                'remember_token' => null,
            ];

            if (Schema::hasColumn('users', 'force_password_change')) {
                $updates['force_password_change'] = true;
            }

            $targetUser->forceFill($updates)->save();
        });

        $roleLabel = ucwords(str_replace('_', ' ', (string) $targetUser->user_type));
        $loginIdentity = $targetUser->username ?: ($targetUser->email ?: ($targetUser->phone ?: 'ID #' . $targetUser->id));

        Log::info("Password reset completed for user ID {$targetUser->id} ({$targetUser->user_type}) by actor ID {$actor->id}.");

        app(AuditLogService::class)->log(
            'auth.password_reset',
            'security',
            "Reset password for {$roleLabel} '{$targetUser->name}' (ID: {$targetUser->id}).",
            $targetUser,
            [],
            [
                'target_user_id' => $targetUser->id,
                'role' => $targetUser->user_type,
                'force_password_change' => true,
            ],
            'success',
            $actor
        );

        return [
            'user_id' => $targetUser->id,
            'name' => $targetUser->name,
            'role' => $roleLabel,
            'login_identity' => $loginIdentity,
            'temp_password' => $tempPassword,
            'message' => __('Password reset successful for :name (:role).', [
                'name' => $targetUser->name,
                'role' => $roleLabel,
            ]),
            'next_steps' => __('Share this temporary password securely with the user. They will be prompted to create a new password upon their next sign-in.'),
        ];
    }

    /**
     * Generate a 12-character CSPRNG password omitting ambiguous glyphs (0/O, 1/l/I).
     */
    protected function generateReadableTemporaryPassword(int $length = 12): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }
}
