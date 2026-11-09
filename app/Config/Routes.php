<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'Auth\LoginController::showLogin');
$routes->post('login', 'Auth\LoginController::login');
$routes->get('logout', 'Auth\LoginController::logout');
$routes->get('register', 'Auth\RegisterController::showRegister');
$routes->post('register', 'Auth\RegisterController::register');

$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

$routes->get('book', 'Customer\BookingController::index', ['filter' => ['auth', 'role:customer']]);
$routes->get('book/confirmation/(:num)', 'Customer\BookingController::confirmation/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('book/(:num)', 'Customer\BookingController::show/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('book', 'Customer\BookingController::create', ['filter' => ['auth', 'role:customer']]);
