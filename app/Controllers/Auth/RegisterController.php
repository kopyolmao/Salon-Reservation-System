<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AuditService;
use App\Services\VerificationService;
use RuntimeException;

class RegisterController extends BaseController
{
    public function showRegister()
    {
        if (session('user_id')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/register');
    }

    public function register()
    {
        if (! $this->validate([
            'first_name' => [
                'label' => 'First name',
                'rules' => 'required|max_length[100]',
                'errors' => [
                    'required' => 'Enter your first name.',
                    'max_length' => 'Keep your first name under 100 characters.',
                ],
            ],
            'last_name' => [
                'label' => 'Last name',
                'rules' => 'required|max_length[100]',
                'errors' => [
                    'required' => 'Enter your last name.',
                    'max_length' => 'Keep your last name under 100 characters.',
                ],
            ],
            'email' => [
                'label' => 'Email address',
                'rules' => 'required|valid_email|is_unique[users.email]',
                'errors' => [
                    'required' => 'Enter your email address.',
                    'valid_email' => 'Enter a valid email address.',
                    'is_unique' => 'An account with this email already exists.',
                ],
            ],
            'phone' => [
                'label' => 'Mobile number',
                'rules' => 'required|max_length[30]',
                'errors' => [
                    'required' => 'Enter your mobile number.',
                    'max_length' => 'Keep your mobile number under 30 characters.',
                ],
            ],
            'password' => [
                'label' => 'Password',
                'rules' => 'required|min_length[8]',
                'errors' => [
                    'required' => 'Create a password.',
                    'min_length' => 'Use at least 8 characters.',
                ],
            ],
            'password_confirm' => [
                'label' => 'Password confirmation',
                'rules' => 'required|matches[password]',
                'errors' => [
                    'required' => 'Confirm your password.',
                    'matches' => 'Your passwords do not match.',
                ],
            ],
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new UserModel();
        $created = $model->insert([
            'first_name' => $this->request->getPost('first_name'),
            'last_name' => $this->request->getPost('last_name'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => 'customer',
            'is_active' => 1,
        ]);

        if (! $created) {
            return redirect()->back()->withInput()
                ->with('error', 'We could not create your account. Please try again.');
        }

        $userId = (int) $model->getInsertID();

        (new AuditService())->record('account.registered', $userId, 'user', $userId, [
            'email' => $this->request->getPost('email'),
            'role' => 'customer',
        ]);

        session()->regenerate();
        session()->set([
            'user_id' => $userId,
            'user_name' => $this->request->getPost('first_name') . ' ' . $this->request->getPost('last_name'),
            'role' => 'customer',
            'email_verified' => false,
        ]);

        try {
            (new VerificationService())->sendCode(
                $userId,
                (string) $this->request->getPost('email'),
                $this->request->getIPAddress()
            );
        } catch (RuntimeException $e) {
            return redirect()->to('/verify-email')->with('error', $e->getMessage());
        }

        return redirect()->to('/verify-email')
            ->with('success', 'Account created. Enter the code we sent to your email.');
    }
}
