<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\AppointmentModel;
use App\Models\ServiceModel;
use App\Models\TransactionModel;
use App\Models\UserModel;
use App\Services\BookingService;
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

    public function myBookings()
    {
        $statusFilter = $this->request->getGet('status') ?? '';

        $appointmentsQuery = db_connect()->table('appointments')
            ->select('appointments.*, s.name AS service_name, cu.first_name AS customer_first, cu.last_name AS customer_last, st.first_name AS stylist_first, st.last_name AS stylist_last, t.payment_status, t.deposit_amount, t.total_amount')
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users cu', 'cu.id = appointments.customer_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointments.customer_id', session('user_id'));

        if ($statusFilter) {
            $appointmentsQuery->where('appointments.status', $statusFilter);
        }

        $bookings = $appointmentsQuery
            ->orderBy('appointments.appointment_date', 'DESC')
            ->get()
            ->getResultArray();

        return view('booking/index', [
            'title' => 'My Bookings',
            'bookings' => $bookings,
            'statusFilter' => $statusFilter,
            'statusLabel' => [
                'pending_payment' => 'Pending Payment',
                'confirmed' => 'Confirmed',
                'cancelled' => 'Cancelled',
                'completed' => 'Completed',
            ],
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
