<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('home', ['readme' => file_get_contents(ROOTPATH . 'README.md')]);
    }
}
