<?php

namespace App\Controllers;

class Clients extends BaseController
{
    public function index(): string
    {
        $db = db_connect();
        $customers = $db->table('users')
            ->where('role', 'customer')
            ->orderBy('first_name', 'ASC')
            ->orderBy('last_name', 'ASC')
            ->get()
            ->getResultArray();

        $counts = $db->table('appointments')
            ->select('customer_id, COUNT(*) AS total')
            ->groupBy('customer_id')
            ->get()
            ->getResultArray();

        $countMap = array_column($counts, 'total', 'customer_id');

        return view('clients/index', [
            'title' => 'Clients',
            'customers' => $customers,
            'countMap' => $countMap,
        ]);
    }
}
