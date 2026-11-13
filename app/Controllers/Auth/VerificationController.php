<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AuditService;
use App\Services\VerificationService;
use RuntimeException;

class VerificationController extends BaseController
{
    public function show()
    {
        $user = $this->currentUser();

        if (! $user) {
            return redirect()->to('/login');
        }

        if (! empty($user['email_verified_at'])) {
            session()->set('email_verified', true);

            return redirect()->to('/dashboard');
        }

        return view('auth/verify', ['email' => $user['email']]);
    }

    public function verify()
    {
        $user = $this->currentUser();

        if (! $user) {
            return redirect()->to('/login');
        }

        try {
            (new VerificationService())->verify((int) $user['id'], (string) $this->request->getPost('code'));
        } catch (RuntimeException $e) {
            return redirect()->to('/verify-email')->with('error', $e->getMessage());
        }

        session()->set('email_verified', true);
        (new AuditService())->record('account.email_verified', (int) $user['id'], 'user', (int) $user['id']);

        return redirect()->to('/dashboard')->with('success', 'Email verified. You can now book an appointment.');
    }

    public function resend()
    {
        $user = $this->currentUser();

        if (! $user) {
            return redirect()->to('/login');
        }

        if (! empty($user['email_verified_at'])) {
            return redirect()->to('/dashboard');
        }

        try {
            (new VerificationService())->sendCode(
                (int) $user['id'],
                $user['email'],
                $this->request->getIPAddress()
            );
        } catch (RuntimeException $e) {
            return redirect()->to('/verify-email')->with('error', $e->getMessage());
        }

        return redirect()->to('/verify-email')->with('success', 'A new code is on its way.');
    }

    public function changeEmail()
    {
        $user = $this->currentUser();

        if (! $user) {
            return redirect()->to('/login');
        }

        $email = (string) $this->request->getPost('email');

        try {
            (new VerificationService())->changeEmail(
                (int) $user['id'],
                $email,
                $this->request->getIPAddress()
            );
        } catch (RuntimeException $e) {
            return redirect()->to('/verify-email')->with('error', $e->getMessage());
        }

        session()->set('email_verified', false);
        (new AuditService())->record('account.email_changed', (int) $user['id'], 'user', (int) $user['id'], [
            'old_email' => $user['email'],
            'new_email' => strtolower(trim($email)),
        ]);

        return redirect()->to('/verify-email')->with('success', 'Email updated. A new code was sent.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentUser(): ?array
    {
        return (new UserModel())->find((int) session('user_id'));
    }
}
