<?php

namespace App\Controllers;

class Appointments extends BaseController
{
    public function index()
    {
        $q = trim((string)($this->request->getGet('q') ?? ''));
        $status = (string)($this->request->getGet('status') ?? '');

        $builder = db_connect()->table('appointments')
            ->select('appointments.*, s.name AS service_name, cu.first_name AS customer_first, cu.last_name AS customer_last, cu.email AS customer_email, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount')
            ->join('services s', 's.id = appointments.service_id')
            ->join('users cu', 'cu.id = appointments.customer_id')
            ->join('users st', 'st.id = appointments.stylist_id')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left');

        $role = session('role');
        if ($role === 'customer') {
            $builder->where('appointments.customer_id', session('user_id'));
        } elseif ($role === 'stylist') {
            $builder->where('appointments.stylist_id', session('user_id'));
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('cu.first_name', $q)
                ->orLike('cu.last_name', $q)
                ->orLike('cu.email', $q)
                ->orLike('s.name', $q)
                ->groupEnd();
        }

        if (in_array($status, ['pending_payment', 'confirmed', 'in_progress', 'completed', 'cancelled'], true)) {
            $builder->where('appointments.status', $status);
        }

        $appointments = $builder
            ->orderBy('appointments.appointment_date', 'DESC')
            ->orderBy('appointments.start_time', 'ASC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('appointments/index', [
            'title' => 'Appointments',
            'appointments' => $appointments,
            'q' => $q,
            'status' => $status,
        ]);
    }

    public function myAppointments()
    {
        $q = trim((string)($this->request->getGet('q') ?? ''));
        $status = (string)($this->request->getGet('status') ?? '');

        $builder = db_connect()->table('appointments')
            ->select('appointments.*, s.name AS service_name, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount, t.total_amount')
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointments.customer_id', session('user_id'));

        if ($q !== '') {
            $builder->groupStart()
                ->like('st.first_name', $q)
                ->orLike('st.last_name', $q)
                ->orLike('t.total_amount', $q)
                ->orLike('s.name', $q)
                ->groupEnd();
        }

        if (in_array($status, ['pending_payment', 'confirmed', 'in_progress', 'completed', 'cancelled'], true)) {
            $builder->where('appointments.status', $status);
        }

        $appointments = $builder
            ->orderBy('appointments.appointment_date', 'DESC')
            ->orderBy('appointments.start_time', 'ASC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('appointments/index', [
            'title' => 'My Bookings',
            'appointments' => $appointments,
            'q' => $q,
            'status' => $status,
            'isCustomer' => true,
        ]);
    }

    public function updateStatus($id = null)
    {
        $target = (string)$this->request->getPost('status');
        $appointment = db_connect()->table('appointments')->where('id', (int)$id)->get()->getRowArray();

        if (!$appointment) {
            return redirect()->to('/appointments')->with('error', 'Appointment not found.');
        }

        $role = session('role');

        if ($role === 'stylist' && (int)$appointment['stylist_id'] !== (int)session('user_id')) {
            return redirect()->to('/appointments')->with('error', 'You can only update your own appointments.');
        }

        $transitions = [
            'pending_payment' => ['cancelled'],
            'confirmed' => ['in_progress', 'cancelled'],
            'in_progress' => ['completed'],
        ];

        if (!in_array($target, $transitions[$appointment['status']] ?? [], true)) {
            return redirect()->to('/appointments')->with('error', 'That status change is not allowed.');
        }

        if ($role === 'stylist' && !in_array($target, ['in_progress', 'completed'], true)) {
            return redirect()->to('/appointments')->with('error', 'You cannot cancel appointments.');
        }

        db_connect()->table('appointments')->where('id', (int)$id)->update([
            'status' => $target,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/appointments')->with('success', 'Appointment updated.');
    }

    public function schedule($serviceId = null)
    {
        $service = (new ServiceModel())->find((int)$serviceId);

        if (!$service) {
            return redirect()->to('/services')->with('error', 'Service not found.');
        }

        $date = (string)($this->request->getGet('date') ?? date('Y-m-d'));

        if (!$this->isValidDate($date) || $date < date('Y-m-d')) {
            $date = date('Y-m-d');
        }

        // Get stylists who can perform this service
        $stylistSkills = db_connect()->table('stylist_skills')
            ->select('stylist_id')
            ->where('service_id', (int)$serviceId)
            ->get()
            ->getResultArray();

        $eligibleStylistIds = array_column($stylistSkills, 'stylist_id');

        // Build available slots query, excluding already booked slots
        $slotsQuery = db_connect()->table('appointments as a')
            ->select('a.stylist_id, a.appointment_date, a.start_time, a.end_time, st.first_name AS stylist_first, st.last_name AS stylist_last')
            ->join('users st', 'st.id = a.stylist_id', 'left')
            ->where('a.service_id', (int)$serviceId)
            ->where('a.appointment_date', $date)
            ->whereIn('a.stylist_id', $eligibleStylistIds);

        // Exclude slots that are already booked
        $booked = $slotsQuery->get()->getResultArray();
        $bookedKeys = [];
        foreach ($booked as $b) {
            $key = $b['stylist_id'] . '|' . $b['start_time'] . '|' . $b['end_time'];
            $bookedKeys[] = $key;
        }

        // Get stylist schedules for operating hours
        $schedules = db_connect()->table('stylist_schedules')
            ->where('is_working_day', 1)
            ->get()
            ->getResultArray();

        $dayMap = array_column($schedules, 'total', 'stylist_id');

        // Generate available time slots during operating hours (10:00 - 19:00)
        $availableSlots = [];
        $stylists = [];

        foreach ($eligibleStylistIds as $sid) {
            $stylistName = $this->getStylistName(db_connect(), $sid);
            $stylists[$sid] = [
                'id' => $sid,
                'name' => $stylistName,
                'available' => [],
            ];

            // Generate slots between 10:00 and 19:00 in 30-min increments
            $startHour = 10;
            $endHour = 19;

            for ($h = $startHour; $h < $endHour; $h++) {
                $slotStart = sprintf('%02d:00', $h);
                $slotEnd = sprintf('%02d:30', $h);

                $key = $sid . '|' . $slotStart . '|' . $slotEnd;
                if (!in_array($key, $bookedKeys)) {
                    $stylists[$sid]['available'][] = [
                        'start_time' => $slotStart,
                        'end_time' => $slotEnd,
                        'stylist_name' => $stylists[$sid]['name'],
                    ];
                }
            }
        }

        return view('appointments/schedule', [
            'title' => 'Book ' . $service['name'],
            'service' => $service,
            'date' => $date,
            'stylists' => $stylists,
        ]);
    }

    private function getStylistName($db, $sid): string
    {
        $name = $db->table('users')->where('id', $sid)->value('first_name');
        $ln = $db->table('users')->where('id', $sid)->value('last_name');
        return $name . ' ' . ($ln ?? '');
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}