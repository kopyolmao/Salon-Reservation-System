<?php

namespace App\Controllers;

use App\Models\ServiceModel;
use App\Models\UserModel;
use App\Services\AuditService;
use RuntimeException;
use Throwable;

class Staff extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $staff = $db->table('users')
            ->where('role', 'stylist')
            ->where('is_active', 1)
            ->orderBy('first_name', 'ASC')
            ->orderBy('last_name', 'ASC')
            ->get()
            ->getResultArray();

        $skills = $db->table('stylist_skills ss')
            ->select('ss.stylist_id, s.name')
            ->join('services s', 's.id = ss.service_id')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();

        $skillMap = [];
        foreach ($skills as $skill) {
            $skillMap[(int) $skill['stylist_id']][] = $skill['name'];
        }

        $days = $db->table('stylist_schedules')
            ->select('stylist_id, COUNT(*) AS total')
            ->where('is_working_day', 1)
            ->groupBy('stylist_id')
            ->get()
            ->getResultArray();

        $dayMap = array_column($days, 'total', 'stylist_id');

        return view('staff/index', [
            'title' => 'Staff',
            'staff' => $staff,
            'skillMap' => $skillMap,
            'dayMap' => $dayMap,
            'canManage' => $this->canManage(),
        ]);
    }

    public function create()
    {
        return view('staff/form', [
            'title' => 'Add staff',
            'services' => (new ServiceModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function store()
    {
        $valid = $this->validate([
            'first_name' => [
                'label' => 'First name',
                'rules' => 'required|max_length[100]',
                'errors' => ['required' => 'Enter a first name.', 'max_length' => 'Keep the first name under 100 characters.'],
            ],
            'last_name' => [
                'label' => 'Last name',
                'rules' => 'required|max_length[100]',
                'errors' => ['required' => 'Enter a last name.', 'max_length' => 'Keep the last name under 100 characters.'],
            ],
            'email' => [
                'label' => 'Email address',
                'rules' => 'required|valid_email|is_unique[users.email]',
                'errors' => [
                    'required' => 'Enter an email address.',
                    'valid_email' => 'Enter a valid email address.',
                    'is_unique' => 'An account with this email already exists.',
                ],
            ],
            'phone' => [
                'label' => 'Mobile number',
                'rules' => 'required|max_length[30]',
                'errors' => ['required' => 'Enter a mobile number.', 'max_length' => 'Keep the mobile number under 30 characters.'],
            ],
            'password' => [
                'label' => 'Password',
                'rules' => 'required|min_length[8]',
                'errors' => ['required' => 'Set a temporary password.', 'min_length' => 'Use at least 8 characters.'],
            ],
            'password_confirm' => [
                'label' => 'Password confirmation',
                'rules' => 'required|matches[password]',
                'errors' => ['required' => 'Confirm the password.', 'matches' => 'Passwords do not match.'],
            ],
        ]);

        $errors = $valid ? [] : $this->validator->getErrors();

        $serviceIds = array_values(array_filter(array_unique(array_map(
            'intval',
            (array) $this->request->getPost('services')
        ))));

        $activeServices = $serviceIds === []
            ? []
            : (new ServiceModel())->where('is_active', 1)->whereIn('id', $serviceIds)->findAll();

        if ($serviceIds === [] || count($activeServices) !== count($serviceIds)) {
            $errors['services'] = 'Choose at least one active service.';
        }

        $days = array_values(array_intersect(
            [0, 1, 2, 3, 4, 5, 6],
            array_map('intval', (array) $this->request->getPost('days'))
        ));

        if ($days === []) {
            $errors['days'] = 'Choose at least one working day.';
        }

        $shiftStart = $this->normalizeTime((string) $this->request->getPost('shift_start'));
        $shiftEnd = $this->normalizeTime((string) $this->request->getPost('shift_end'));

        if ($shiftStart === null || $shiftEnd === null || $shiftStart >= $shiftEnd) {
            $errors['shift'] = 'Choose a valid shift where the end time is after the start time.';
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $userId = (int) (new UserModel())->insert([
                'first_name' => trim((string) $this->request->getPost('first_name')),
                'last_name' => trim((string) $this->request->getPost('last_name')),
                'email' => trim((string) $this->request->getPost('email')),
                'phone' => trim((string) $this->request->getPost('phone')),
                'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
                'role' => 'stylist',
                'is_active' => 1,
                'email_verified_at' => date('Y-m-d H:i:s'),
            ], true);

            if ($userId < 1) {
                throw new RuntimeException('Staff insert failed.');
            }

            $db->table('stylist_skills')->insertBatch(array_map(
                static fn (int $serviceId): array => ['stylist_id' => $userId, 'service_id' => $serviceId],
                $serviceIds
            ));

            $db->table('stylist_schedules')->insertBatch(array_map(
                static fn (int $day): array => [
                    'stylist_id' => $userId,
                    'day_of_week' => $day,
                    'start_time' => $shiftStart,
                    'end_time' => $shiftEnd,
                    'is_working_day' => 1,
                ],
                $days
            ));

            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Staff creation failed: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Could not add the staff member.');
        }

        (new AuditService())->record('staff.created', (int) session('user_id'), 'user', $userId, [
            'email' => trim((string) $this->request->getPost('email')),
            'services' => $serviceIds,
            'days' => $days,
        ]);

        return redirect()->to('/staff')->with('success', 'Staff member added.');
    }

    private function canManage(): bool
    {
        return in_array(session('role'), ['superadmin', 'manager'], true);
    }

    private function normalizeTime(string $time): ?string
    {
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
            return null;
        }

        return substr($time, 0, 5) . ':00';
    }
}
