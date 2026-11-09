<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $today = date('Y-m-d');

        $todayCount = $this->appointments()
            ->where('appointment_date', $today)
            ->countAllResults();

        $confirmed = $this->appointments()
            ->where('appointment_date', $today)
            ->where('status', 'confirmed')
            ->countAllResults();

        $pending = $this->appointments()
            ->where('appointment_date', $today)
            ->where('status', 'pending_payment')
            ->countAllResults();

        $depositRow = $this->appointments()
            ->selectSum('transactions.deposit_amount', 'total')
            ->join('transactions', 'transactions.appointment_id = appointments.id')
            ->where('appointment_date', $today)
            ->whereIn('transactions.payment_status', ['deposit_paid', 'fully_paid'])
            ->get()
            ->getRowArray();

        $schedule = $this->appointments()
            ->select('appointments.*, s.name AS service_name, cu.first_name AS customer_first, cu.last_name AS customer_last, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount')
            ->join('services s', 's.id = appointments.service_id')
            ->join('users cu', 'cu.id = appointments.customer_id')
            ->join('users st', 'st.id = appointments.stylist_id')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointment_date', $today)
            ->orderBy('start_time', 'ASC')
            ->limit(6)
            ->get()
            ->getResultArray();

        $topServices = $this->appointments()
            ->select('s.name, s.price, COUNT(appointments.id) AS bookings')
            ->join('services s', 's.id = appointments.service_id')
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

    private function appointments()
    {
        $builder = db_connect()->table('appointments');
        $role = session('role');

        if ($role === 'customer') {
            $builder->where('customer_id', session('user_id'));
        } elseif ($role === 'stylist') {
            $builder->where('stylist_id', session('user_id'));
        }

        return $builder;
    }
}
