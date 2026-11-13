<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AuditService;

class LoginController extends BaseController
{
    public function showLogin()
    {
        if (session('user_id')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login');
    }

    public function login()
    {
        if (! $this->validate([
            'email' => [
                'label' => 'Email address',
                'rules' => 'required|valid_email',
                'errors' => [
                    'required' => 'Enter your email address.',
                    'valid_email' => 'Enter a valid email address.',
                ],
            ],
            'password' => [
                'label' => 'Password',
                'rules' => 'required',
                'errors' => ['required' => 'Enter your password.'],
            ],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = (new UserModel())->where('email', $this->request->getPost('email'))->first();

        if (! $user || ! $user['is_active'] || ! password_verify($this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        session()->regenerate();
        session()->set([
            'user_id' => $user['id'],
            'user_name' => $user['first_name'] . ' ' . $user['last_name'],
            'role' => $user['role'],
            'email_verified' => ! empty($user['email_verified_at']),
        ]);

        (new AuditService())->record('auth.login', (int) $user['id'], 'user', (int) $user['id'], [
            'role' => $user['role'],
        ]);

        if ($user['role'] === 'customer' && empty($user['email_verified_at'])) {
            return redirect()->to('/verify-email')
                ->with('success', 'Verify your email before booking an appointment.');
        }

        return redirect()->to('/dashboard');
    }

    public function logout()
    {
        $actorId = (int) session('user_id');

        if ($actorId !== 0) {
            (new AuditService())->record('auth.logout', $actorId);
        }

        session()->destroy();

        return redirect()->to('/login');
    }
}
