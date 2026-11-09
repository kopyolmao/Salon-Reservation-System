<?php

namespace App\Controllers;

use App\Models\ServiceModel;

class ServiceCatalog extends BaseController
{
    public function index(): string
    {
        return view('services/index', [
            'title' => 'Services',
            'services' => (new ServiceModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ]);
    }
}
