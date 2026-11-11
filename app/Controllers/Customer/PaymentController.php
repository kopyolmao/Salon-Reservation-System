<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Services\BookingService;
use App\Services\PayMongoService;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class PaymentController extends BaseController
{
    private BookingService $bookings;

    public function __construct()
    {
        $this->bookings = new BookingService();
    }

    public function show($appointmentId = null)
    {
        $appointment = $this->ownedAppointment((int) $appointmentId);

        return view('payment/show', [
            'title' => 'Deposit payment',
            'appointment' => $appointment,
            'paymongoReady' => (new PayMongoService())->isConfigured(),
            'holdExpiresAt' => date('H:i', strtotime($appointment['created_at']) + 15 * 60),
        ]);
    }

    public function checkout($appointmentId = null)
    {
        $appointment = $this->ownedAppointment((int) $appointmentId);

        if ($appointment['status'] !== 'pending_payment' || $appointment['payment_status'] !== 'unpaid') {
            return redirect()->to(site_url('payments/' . $appointment['id']))
                ->with('error', 'This reservation does not need a payment.');
        }

        $paymongo = new PayMongoService();

        if (! $paymongo->isConfigured()) {
            return redirect()->to(site_url('payments/' . $appointment['id']))
                ->with('error', 'Online payment is not available yet.');
        }

        try {
            if (! empty($appointment['paymongo_checkout_session_id'])) {
                $existing = $paymongo->verifySession($appointment['paymongo_checkout_session_id']);

                if ($existing['paid']) {
                    $this->recordPayment($appointment, $existing);

                    return redirect()->to(site_url('payments/' . $appointment['id']))
                        ->with('success', 'Deposit received. Your booking is confirmed.');
                }
            }

            $session = $paymongo->createCheckoutSession($appointment, [
                'id' => $appointment['transaction_id'],
                'deposit_amount' => $appointment['deposit_amount'],
            ]);

            db_connect()->table('transactions')
                ->where('id', (int) $appointment['transaction_id'])
                ->update(['paymongo_checkout_session_id' => $session['id']]);

            return redirect()->to($session['checkout_url']);
        } catch (RuntimeException $e) {
            return redirect()->to(site_url('payments/' . $appointment['id']))
                ->with('error', $e->getMessage());
        }
    }

    public function complete($appointmentId = null)
    {
        $appointment = $this->ownedAppointment((int) $appointmentId);

        if (empty($appointment['paymongo_checkout_session_id'])) {
            return redirect()->to(site_url('payments/' . $appointment['id']));
        }

        $paymongo = new PayMongoService();

        try {
            $result = $paymongo->verifySession($appointment['paymongo_checkout_session_id']);
        } catch (RuntimeException $e) {
            return redirect()->to(site_url('payments/' . $appointment['id']))
                ->with('error', 'We could not verify the payment yet. Refresh this page in a moment.');
        }

        if (! $result['paid']) {
            return redirect()->to(site_url('payments/' . $appointment['id']))
                ->with('error', 'Payment has not been completed.');
        }

        if ($appointment['payment_status'] === 'unpaid') {
            $this->recordPayment($appointment, $result);
        }

        return redirect()->to(site_url('payments/' . $appointment['id']))
            ->with('success', 'Deposit received. Your booking is confirmed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function ownedAppointment(int $appointmentId): array
    {
        $this->bookings->expireStaleHolds();

        $appointment = $this->bookings->findOwned($appointmentId, (int) session('user_id'));

        if (! $appointment) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $appointment;
    }

    /**
     * @param array<string, mixed> $appointment
     * @param array{paid: bool, payment_id: ?string, method: ?string} $result
     */
    private function recordPayment(array $appointment, array $result): void
    {
        $db = db_connect();
        $now = date('Y-m-d H:i:s');

        $db->table('transactions')
            ->where('id', (int) $appointment['transaction_id'])
            ->where('payment_status', 'unpaid')
            ->update([
                'payment_status' => 'deposit_paid',
                'paymongo_payment_id' => $result['payment_id'],
                'payment_method' => $result['method'],
                'paid_at' => $now,
                'updated_at' => $now,
            ]);

        // An expired hold keeps its cancelled status; the deposit is recorded and staff handle it.
        $db->table('appointments')
            ->where('id', (int) $appointment['id'])
            ->where('status', 'pending_payment')
            ->update(['status' => 'confirmed', 'updated_at' => $now]);
    }
}
