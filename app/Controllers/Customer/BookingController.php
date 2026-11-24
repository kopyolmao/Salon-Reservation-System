<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AppointmentModel;
use App\Models\ServiceModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\ReservationService;
use RuntimeException;

class BookingController extends BaseController
{
    public function index(): string
    {
        $services = (new ServiceModel())
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
        $cartIds = array_values(array_unique(array_filter(
            array_map('intval', (array) session('booking_cart_service_ids')),
            static fn (int $id): bool => $id > 0
        )));

        return view('booking/index', [
            'title' => 'Book an appointment',
            'services' => $services,
            'cartServices' => array_values(array_filter(
                $services,
                static fn (array $service): bool => in_array((int) $service['id'], $cartIds, true)
            )),
        ]);
    }

    public function addToCart()
    {
        $serviceId = filter_var($this->request->getPost('service_id'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $service = $serviceId === false
            ? null
            : (new ServiceModel())->where('is_active', 1)->find((int) $serviceId);

        if (! $service) {
            if ($this->request->isAJAX()) {
                return $this->cartAjaxResponse('That service is no longer available.', 422);
            }

            return redirect()->to(session('user_id') ? '/book' : '/login#service-menu')
                ->with('error', 'That service is no longer available.');
        }

        $cartIds = array_values(array_unique(array_filter(
            array_map('intval', (array) session('booking_cart_service_ids')),
            static fn (int $id): bool => $id > 0
        )));

        if (! in_array((int) $service['id'], $cartIds, true)) {
            $cartIds[] = (int) $service['id'];
            session()->set('booking_cart_service_ids', $cartIds);
        }

        if ($this->request->isAJAX()) {
            return $this->cartAjaxResponse($service['name'] . ' added to your visit.');
        }

        return redirect()->to(session('user_id') ? '/book' : '/login#service-menu')
            ->with('success', $service['name'] . ' added to your visit.');
    }

    public function removeFromCart()
    {
        $serviceId = (int) $this->request->getPost('service_id');
        $cartIds = array_values(array_filter(
            array_map('intval', (array) session('booking_cart_service_ids')),
            static fn (int $id): bool => $id > 0 && $id !== $serviceId
        ));
        session()->set('booking_cart_service_ids', $cartIds);

        if ($this->request->isAJAX()) {
            return $this->cartAjaxResponse('Service removed from your visit.');
        }

        return redirect()->to(session('user_id') ? '/book' : '/login#service-menu')
            ->with('success', 'Service removed from your visit.');
    }

    private function cartAjaxResponse(string $message, int $status = 200)
    {
        $context = (string) $this->request->getPost('cart_context');

        if (! in_array($context, ['login', 'landing', 'booking'], true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'message' => 'The service menu could not be updated. Please reload and try again.',
            ]);
        }

        $services = (new ServiceModel())
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
        $activeIds = array_map('intval', array_column($services, 'id'));
        $cartIds = array_values(array_intersect(
            array_values(array_unique(array_filter(
                array_map('intval', (array) session('booking_cart_service_ids')),
                static fn (int $id): bool => $id > 0
            ))),
            $activeIds
        ));
        session()->set('booking_cart_service_ids', $cartIds);
        $cartServices = array_values(array_filter(
            $services,
            static fn (array $service): bool => in_array((int) $service['id'], $cartIds, true)
        ));

        $summaryView = match ($context) {
            'login' => 'auth/_cart_summary',
            'booking' => 'booking/_cart_summary',
            default => 'public/_cart_summary',
        };
        $summaryData = ['cartServices' => $cartServices];

        if ($context === 'landing' || $context === 'booking') {
            $summaryData['signedIn'] = (bool) session('user_id');
        }

        return $this->response->setStatusCode($status)->setJSON([
            'message' => $message,
            'cartIds' => $cartIds,
            'summaryHtml' => view($summaryView, $summaryData),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function visit()
    {
        $cartIds = array_values(array_unique(array_filter(
            array_map('intval', (array) session('booking_cart_service_ids')),
            static fn (int $id): bool => $id > 0
        )));

        if ($cartIds === []) {
            return redirect()->to('/book')->with('error', 'Add a service before planning your visit.');
        }

        $services = (new ServiceModel())
            ->where('is_active', 1)
            ->whereIn('id', $cartIds)
            ->orderBy('name', 'ASC')
            ->findAll();
        $activeIds = array_map('intval', array_column($services, 'id'));
        $unavailableIds = array_values(array_diff($cartIds, $activeIds));

        if ($unavailableIds !== []) {
            session()->set('booking_cart_service_ids', $activeIds);

            if ($services === []) {
                return redirect()->to('/book')->with('error', 'The selected services are no longer available. Please choose from the current menu.');
            }

            session()->setFlashdata('error', 'One or more selected services are no longer available and were removed from your visit.');
        }

        return view('booking/visit', [
            'title' => 'Plan your visit',
            'services' => $services,
            'total' => array_sum(array_map(static fn (array $service): float => (float) $service['price'], $services)),
            'today' => date('Y-m-d'),
            'lastDate' => date('Y-m-d', strtotime('+' . BookingService::DATE_WINDOW_DAYS . ' days')),
        ]);
    }

    public function createVisit()
    {
        $cartIds = array_values(array_unique(array_filter(
            array_map('intval', (array) session('booking_cart_service_ids')),
            static fn (int $id): bool => $id > 0
        )));
        $submitted = $this->request->getPost('sessions');

        if ($cartIds === [] || ! is_array($submitted) || count($submitted) !== count($cartIds)) {
            return redirect()->to('/book/visit')->with('error', 'Review every service in your visit before reserving.');
        }

        $sessions = [];

        foreach (array_values($submitted) as $session) {
            if (! is_array($session)) {
                return redirect()->to('/book/visit')->with('error', 'The visit details are invalid.');
            }

            $serviceId = filter_var($session['service_id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if ($serviceId === false || ! in_array((int) $serviceId, $cartIds, true)) {
                return redirect()->to('/book/visit')->with('error', 'The selected services changed. Please review your visit again.');
            }

            $sessions[] = [
                'service_id' => (int) $serviceId,
                'appointment_date' => trim((string) ($session['appointment_date'] ?? '')),
                'time' => trim((string) ($session['time'] ?? '')),
            ];
        }

        if (count(array_unique(array_column($sessions, 'service_id'))) !== count($cartIds)) {
            return redirect()->to('/book/visit')->with('error', 'Each selected service needs its own appointment time.');
        }

        try {
            $visit = (new BookingService())->bookVisit((int) session('user_id'), $sessions);
        } catch (RuntimeException $e) {
            return redirect()->to('/book/visit')->withInput()->with('error', $e->getMessage());
        }

        session()->remove('booking_cart_service_ids');

        return redirect()->to('/book/confirmation/' . $visit['appointments'][0]['id']);
    }

    public function show($serviceId = null)
    {
        $service = (new ServiceModel())->where('is_active', 1)->find((int) $serviceId);

        if (! $service) {
            return redirect()->to('/book')->with('error', 'That service is not available.');
        }

        $bookings = new BookingService();
        $dates = $bookings->dateOptions((int) $service['id']);

        // Default to the first day with a free slot, otherwise today.
        $date = (string) ($this->request->getGet('date') ?? '');

        if (! $this->isValidDate($date) || $date < date('Y-m-d')) {
            $date = date('Y-m-d');

            foreach ($dates as $option) {
                if ($option['available']) {
                    $date = $option['date'];
                    break;
                }
            }
        }

        $times = $bookings->timeOptions((int) $service['id'], $date);
        $time = (string) ($this->request->getGet('time') ?? '');

        if (! preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            $time = '';
        }

        $openTimes = array_column(array_filter($times, static fn (array $option): bool => $option['available']), 'time');

        if ($time !== '' && ! in_array($time, $openTimes, true)) {
            $time = '';
        }

        $stylistId = (int) ($this->request->getGet('stylist_id') ?? 0);

        $months = [];

        foreach ($dates as $option) {
            $months[substr($option['date'], 0, 7)] = $option['month'];
        }

        return view('booking/show', [
            'title' => 'Book ' . $service['name'],
            'service' => $service,
            'date' => $date,
            'time' => $time,
            'dates' => $dates,
            'months' => $months,
            'times' => $times,
            'stylistId' => $stylistId,
            'hasOpenTimes' => $openTimes !== [],
        ]);
    }

    public function times($serviceId = null)
    {
        $service = (new ServiceModel())->where('is_active', 1)->find((int) $serviceId);

        if (! $service) {
            return $this->response->setStatusCode(404);
        }

        $date = (string) ($this->request->getGet('date') ?? '');

        if (! $this->isValidDate($date) || $date < date('Y-m-d')) {
            return $this->response->setStatusCode(400);
        }

        $times = (new BookingService())->timeOptions((int) $service['id'], $date);

        return view('booking/_time_panel', [
            'service' => $service,
            'date' => $date,
            'time' => '',
            'stylistId' => 0,
            'times' => $times,
            'hasOpenTimes' => in_array(true, array_column($times, 'available'), true),
        ]);
    }

    public function create()
    {
        if (! $this->validate([
            'service_id' => 'required|is_natural_no_zero',
            'appointment_date' => 'required|valid_date[Y-m-d]',
            'time' => 'required|regex_match[/^\d{1,2}:\d{2}$/]',
            'stylist_id' => 'permit_empty|is_natural_no_zero',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $serviceId = (int) $this->request->getPost('service_id');
        $stylistId = (int) $this->request->getPost('stylist_id');
        $date = (string) $this->request->getPost('appointment_date');
        $time = (string) $this->request->getPost('time');

        try {
            $bookings = new BookingService();

            // A chosen stylist is verified inside book(); an empty choice lets
            // the service assign the first free stylist.
            $booking = $stylistId > 0
                ? $bookings->book((int) session('user_id'), $serviceId, $stylistId, $date, $time)
                : $bookings->bookAt((int) session('user_id'), $serviceId, $date, $time);
        } catch (RuntimeException $e) {
            $query = '?date=' . urlencode($date) . '&time=' . urlencode($time);

            if ($stylistId > 0) {
                $query .= '&stylist_id=' . $stylistId;
            }

            return redirect()
                ->to('/book/' . $serviceId . $query)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/book/confirmation/' . $booking['appointment']['id']);
    }

    public function cancel($appointmentId = null)
    {
        try {
            (new ReservationService())->cancel((int) $appointmentId, (int) session('user_id'));
        } catch (RuntimeException $e) {
            return redirect()->to(site_url('appointments'))->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('appointments'))->with('success', 'Reservation cancelled.');
    }

    public function confirmation($appointmentId = null)
    {
        $appointment = (new AppointmentModel())
            ->where('customer_id', session('user_id'))
            ->find((int) $appointmentId);

        if (! $appointment) {
            return redirect()->to('/book')->with('error', 'Booking not found.');
        }

        return view('booking/confirmation', [
            'title' => 'Visit ' . ($appointment['visit_reference'] ?? $appointment['reference_number']),
            'appointment' => $appointment,
            'service' => (new ServiceModel())->find($appointment['service_id']),
            'stylist' => (new UserModel())->find($appointment['stylist_id']),
            'transaction' => db_connect()->table('transactions')
                ->groupStart()
                ->where('visit_id', $appointment['visit_id'] ?? 0)
                ->orWhere('appointment_id', $appointment['id'])
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray(),
            'visitSessions' => ! empty($appointment['visit_id'])
                ? (new BookingService())->visitSessions((int) $appointment['visit_id'], (int) session('user_id'))
                : [],
        ]);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
