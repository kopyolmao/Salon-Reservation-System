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

        $date = (string) ($this->request->getGet('date') ?? date('Y-m-d'));

        if (! $this->isValidDate($date) || $date < date('Y-m-d')) {
            $date = date('Y-m-d');
        }

        return view('booking/show', [
            'title' => 'Book ' . $service['name'],
            'service' => $service,
            'date' => $date,
            'slots' => (new BookingService())->getAvailableSlots((int) $service['id'], $date),
        ]);
    }

    public function create()
    {
        if (! $this->validate([
            'service_id' => 'required|is_natural_no_zero',
            'appointment_date' => 'required|valid_date[Y-m-d]',
            'slot' => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $serviceId = (int) $this->request->getPost('service_id');
        $date = (string) $this->request->getPost('appointment_date');
        $slot = (string) $this->request->getPost('slot');

        if (! preg_match('/^(\d+)\|(\d{1,2}:\d{2})$/', $slot, $matches)) {
            return redirect()->back()->withInput()->with('error', 'Please choose a valid time slot.');
        }

        try {
            $booking = (new BookingService())->book(
                (int) session('user_id'),
                $serviceId,
                (int) $matches[1],
                $date,
                $matches[2]
            );
        } catch (RuntimeException $e) {
            return redirect()
                ->to('/book/' . $serviceId . '?date=' . urlencode($date))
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
