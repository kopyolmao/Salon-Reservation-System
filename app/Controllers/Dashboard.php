<?php

namespace App\Controllers;

use App\Services\ReservationService;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $reservations = new ReservationService();
        $reservations->expireDueHolds();
        $reservations->completePastAppointments();

        return session('role') === 'customer'
            ? $this->customerDashboard()
            : $this->staffDashboard();
    }

    private function customerDashboard(): string
    {
        $customerId = (int) session('user_id');

        $select = 'appointments.*, s.name AS service_name, s.duration_minutes, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount';

        $upcoming = $this->customerAppointments($customerId)
            ->select($select)
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->whereIn('appointments.status', ['pending_payment', 'confirmed'])
            ->where('appointments.appointment_date >=', date('Y-m-d'))
            ->orderBy('appointments.appointment_date', 'ASC')
            ->orderBy('appointments.start_time', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $due = $this->customerAppointments($customerId)
            ->select($select)
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointments.status', 'pending_payment')
            ->where('appointments.appointment_date >=', date('Y-m-d'))
            ->orderBy('appointments.appointment_date', 'ASC')
            ->get()
            ->getResultArray();

        $recent = $this->customerAppointments($customerId)
            ->select($select)
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->orderBy('appointments.appointment_date', 'DESC')
            ->orderBy('appointments.start_time', 'DESC')
            ->limit(6) // one extra; the upcoming appointment is removed below
            ->get()
            ->getResultArray();

        $recent = array_slice(array_filter(
            $recent,
            static fn (array $row): bool => ! $upcoming || (int) $row['id'] !== (int) $upcoming['id']
        ), 0, 5);

        $dueTotal = array_sum(array_map(
            static fn (array $row): float => (float) ($row['deposit_amount'] ?? 0),
            $due
        ));

        return view('customer/dashboard', [
            'title' => 'Dashboard',
            'upcoming' => $upcoming,
            'due' => $due,
            'dueTotal' => $dueTotal,
            'recent' => $recent,
        ]);
    }

    private function staffDashboard(): string
    {
        $today = date('Y-m-d');

        $todayCount = $this->staffAppointments()
            ->where('appointment_date', $today)
            ->countAllResults();

        $confirmed = $this->staffAppointments()
            ->where('appointment_date', $today)
            ->where('status', 'confirmed')
            ->countAllResults();

        $pending = $this->staffAppointments()
            ->where('appointment_date', $today)
            ->where('status', 'pending_payment')
            ->countAllResults();

        $depositRow = $this->staffAppointments()
            ->selectSum('transactions.deposit_amount', 'total')
            ->join('transactions', 'transactions.appointment_id = appointments.id', 'left')
            ->where('appointment_date', $today)
            ->whereIn('transactions.payment_status', ['deposit_paid', 'fully_paid'])
            ->get()
            ->getRowArray();

        $schedule = $this->staffAppointments()
            ->select('appointments.*, s.name AS service_name, cu.first_name AS customer_first, cu.last_name AS customer_last, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount')
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users cu', 'cu.id = appointments.customer_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointment_date', $today)
            ->orderBy('start_time', 'ASC')
            ->limit(6)
            ->get()
            ->getResultArray();

        $topServices = $this->staffAppointments()
            ->select('s.name, s.price, COUNT(appointments.id) AS bookings')
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->groupBy('appointments.service_id, s.name, s.price')
            ->orderBy('bookings', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('dashboard', [
            'title' => 'Dashboard',
            'todayCount' => $todayCount,
            'confirmed' => $confirmed,
            'pending' => $pending,
            'deposits' => (float) ($depositRow['total'] ?? 0),
            'schedule' => $schedule,
            'topServices' => $topServices,
        ]);
    }

    private function customerAppointments(int $customerId)
    {
        return db_connect()->table('appointments')->where('appointments.customer_id', $customerId);
    }

    private function staffAppointments()
    {
        $builder = db_connect()->table('appointments');

        if (session('role') === 'stylist') {
            $builder->where('appointments.stylist_id', session('user_id'));
        }

        return $builder;
    }
}
