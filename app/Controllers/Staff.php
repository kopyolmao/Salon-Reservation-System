<?php

namespace App\Controllers;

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
        ]);
    }
}
