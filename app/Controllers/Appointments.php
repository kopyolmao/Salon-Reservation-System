<?php

namespace App\Controllers;

use App\Services\ReservationService;
use RuntimeException;

class Appointments extends BaseController
{
    public function index()
    {
        $reservations = new ReservationService();
        $reservations->expireDueHolds();
        $reservations->completePastAppointments();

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

        if (in_array($status, ReservationService::STATUSES, true)) {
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

    public function updateStatus($id = null)
    {
        $target = (string) $this->request->getPost('status');
        $appointment = db_connect()->table('appointments')->where('id', (int) $id)->get()->getRowArray();

        if (! $appointment) {
            return redirect()->to('/appointments')->with('error', 'Appointment not found.');
        }

        $role = session('role');

        if ($role === 'stylist') {
            if ((int) $appointment['stylist_id'] !== (int) session('user_id')) {
                return redirect()->to('/appointments')->with('error', 'You can only update your own appointments.');
            }

            if (! in_array($target, ['in_progress', 'completed'], true)) {
                return redirect()->to('/appointments')->with('error', 'You cannot make that change.');
            }
        }

        try {
            (new ReservationService())->transition((int) $id, $target, (int) session('user_id'));
        } catch (RuntimeException $e) {
            return redirect()->to('/appointments')->with('error', $e->getMessage());
        }

        return redirect()->to('/appointments')->with('success', 'Appointment updated.');
    }
}
