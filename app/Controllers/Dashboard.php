<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $today = date('Y-m-d');

        // Critical data consistency: use same source of truth for all dashboard data
        $appointmentsQuery = $this->appointments();

        $todayCount = $appointmentsQuery
            ->where('appointment_date', $today)
            ->countAllResults();

        $confirmed = $appointmentsQuery
            ->where('appointment_date', $today)
            ->where('status', 'confirmed')
            ->countAllResults();

        $pending = $appointmentsQuery
            ->where('appointment_date', $today)
            ->where('status', 'pending_payment')
            ->countAllResults();

        // Deposits paid from transactions table, consistent with appointment records
        $depositRow = $appointmentsQuery
            ->selectSum('transactions.deposit_amount', 'total')
            ->join('transactions', 'transactions.appointment_id = appointments.id', 'left')
            ->where('appointment_date', $today)
            ->whereIn('transactions.payment_status', ['deposit_paid', 'fully_paid'])
            ->get()
            ->getRowArray();

        $deposits = (float) ($depositRow['total'] ?? 0);

        // Schedule: actual appointments for today, joined with service, customer, stylist, and transaction data
        $schedule = $appointmentsQuery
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

        // Top services: consistently derived from the same appointment records
        $topServices = $appointmentsQuery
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
            'deposits' => $deposits,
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
