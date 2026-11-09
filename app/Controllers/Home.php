<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        return session('user_id')
            ? redirect()->to('/dashboard')
            : redirect()->to('/login');
    }

    public function readme(): string
    {
        return view('home', ['readme' => file_get_contents(ROOTPATH . 'README.md')]);
    }
}
