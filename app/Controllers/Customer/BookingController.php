<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AppointmentModel;
use App\Models\ServiceModel;
use App\Models\TransactionModel;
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

        return view('booking/index', [
            'title' => 'Book an appointment',
            'services' => $services,
        ]);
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
            'title' => 'Booking ' . $appointment['reference_number'],
            'appointment' => $appointment,
            'service' => (new ServiceModel())->find($appointment['service_id']),
            'stylist' => (new UserModel())->find($appointment['stylist_id']),
            'transaction' => (new TransactionModel())->where('appointment_id', $appointment['id'])->first(),
        ]);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
