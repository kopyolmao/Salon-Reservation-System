<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSystemSeeder extends Seeder
{
    public function run()
    {
        // shortcut: default credentials; set seed.adminEmail/seed.adminPassword in .env before deploying.
        $email = env('seed.adminEmail', 'admin@salon.test');
        $password = env('seed.adminPassword', 'ChangeMe123!');

        if ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('users')->insert([
            'first_name' => 'System',
            'last_name' => 'Administrator',
            'email' => $email,
            'phone' => '0000000000',
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'superadmin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
