<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('readme', 'Home::readme');

$routes->get('login', 'Auth\LoginController::showLogin');
$routes->post('login', 'Auth\LoginController::login');
$routes->get('logout', 'Auth\LoginController::logout');
$routes->get('register', 'Auth\RegisterController::showRegister');
$routes->post('register', 'Auth\RegisterController::register');

$routes->get('verify-email', 'Auth\VerificationController::show', ['filter' => 'auth']);
$routes->post('verify-email', 'Auth\VerificationController::verify', ['filter' => 'auth']);
$routes->post('verify-email/resend', 'Auth\VerificationController::resend', ['filter' => 'auth']);
$routes->post('verify-email/change', 'Auth\VerificationController::changeEmail', ['filter' => 'auth']);

$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

$routes->get('appointments', 'Appointments::index', ['filter' => 'auth']);
$routes->post('appointments/(:num)/status', 'Appointments::updateStatus/$1', ['filter' => ['auth', 'role:superadmin,manager,receptionist,stylist']]);

$routes->get('services', 'ServiceCatalog::index', ['filter' => ['auth', 'role:superadmin,manager,receptionist,stylist']]);
$routes->get('services/new', 'ServiceCatalog::create', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('services', 'ServiceCatalog::store', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->get('services/(:num)/edit', 'ServiceCatalog::edit/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('services/(:num)', 'ServiceCatalog::update/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('services/(:num)/toggle', 'ServiceCatalog::toggle/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->get('clients', 'Clients::index', ['filter' => ['auth', 'role:superadmin,manager,receptionist']]);
$routes->get('staff', 'Staff::index', ['filter' => ['auth', 'role:superadmin,manager,receptionist']]);
$routes->get('staff/availability', 'Staff::availability', ['filter' => ['auth', 'role:superadmin,manager,receptionist']]);
$routes->get('staff/new', 'Staff::create', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('staff', 'Staff::store', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->get('staff/(:num)/edit', 'Staff::edit/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('staff/(:num)', 'Staff::update/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('staff/(:num)/toggle', 'Staff::toggle/$1', ['filter' => ['auth', 'role:superadmin,manager']]);
$routes->post('staff/(:num)/delete', 'Staff::delete/$1', ['filter' => ['auth', 'role:superadmin,manager']]);

$routes->get('book', 'Customer\BookingController::index', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->get('book/confirmation/(:num)', 'Customer\BookingController::confirmation/$1', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->get('book/(:num)/times', 'Customer\BookingController::times/$1', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->get('book/(:num)', 'Customer\BookingController::show/$1', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->post('book', 'Customer\BookingController::create', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->post('appointments/(:num)/cancel', 'Customer\BookingController::cancel/$1', ['filter' => ['auth', 'role:customer', 'verified']]);

$routes->get('appointments/(:num)', 'Customer\AppointmentController::show/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('appointments/(:num)/receipt', 'Customer\AppointmentController::receipt/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('appointments/(:num)/calendar', 'Customer\AppointmentController::calendar/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('appointments/(:num)/reschedule', 'Customer\AppointmentController::reschedule/$1', ['filter' => ['auth', 'role:customer']]);
$routes->post('appointments/(:num)/reschedule', 'Customer\AppointmentController::rescheduleSave/$1', ['filter' => ['auth', 'role:customer']]);
$routes->get('profile', 'Customer\ProfileController::index', ['filter' => ['auth', 'role:customer']]);
$routes->post('profile', 'Customer\ProfileController::update', ['filter' => ['auth', 'role:customer']]);
$routes->get('payments/(:num)', 'Customer\PaymentController::show/$1', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->post('payments/(:num)/checkout', 'Customer\PaymentController::checkout/$1', ['filter' => ['auth', 'role:customer', 'verified']]);
$routes->get('payments/(:num)/return', 'Customer\PaymentController::complete/$1', ['filter' => ['auth', 'role:customer', 'verified']]);

// PayMongo calls this without a session or CSRF token; the signature is the auth.
$routes->post('api/webhooks/paymongo', 'Api\PayMongoWebhook::handle');
