<?php

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * Single authority for reservation state. Controllers and views must not
 * invent transitions or expiry rules; they call this service.
 */
class ReservationService
{
    public const HOLD_MINUTES = 15;

    public const STATUSES = ['pending_payment', 'confirmed', 'in_progress', 'completed', 'cancelled', 'expired', 'no_show'];

    public const ACTIVE_STATUSES = ['pending_payment', 'confirmed', 'in_progress'];

    public const PAID_STATUSES = ['deposit_paid', 'fully_paid'];

    public const TRANSITIONS = [
        // Deposit verification (markDepositPaid) is the only path to confirmed.
        'pending_payment' => ['cancelled', 'expired'],
        'confirmed' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed'],
        'completed' => [],
        'cancelled' => [],
        // Expired is revived only by late-payment reconciliation.
        'expired' => [],
        // No-show is set by the automatic close of an unattended booking.
        'no_show' => [],
    ];

    private const STATUS_TIMESTAMP = [
        'confirmed' => 'confirmed_at',
        'in_progress' => 'started_at',
        'cancelled' => 'cancelled_at',
        'expired' => 'expired_at',
        'completed' => 'completed_at',
    ];

    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Expire unpaid holds whose explicit deadline has passed.
     *
     * When $reconcile is true, a checkout session is verified with PayMongo
     * before the hold is released. If the provider cannot be reached the slot
     * is preserved and the row is retried on the next run. When false (page
     * requests), rows that already have a checkout session are skipped and
     * left to the scheduled command.
     *
     * @return array{expired: int, reconciled: int, skipped: int}
     */
    public function expireDueHolds(bool $reconcile = false, int $limit = 200): array
    {
        $stats = ['expired' => 0, 'reconciled' => 0, 'skipped' => 0];

        $candidates = $this->db->table('appointments')
            ->select('appointments.id, t.id AS transaction_id, t.payment_status, t.paymongo_checkout_session_id')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointments.status', 'pending_payment')
            ->where('appointments.payment_expires_at <', date('Y-m-d H:i:s'))
            ->orderBy('appointments.payment_expires_at', 'ASC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        if ($candidates === []) {
            return $stats;
        }

        $paymongo = $reconcile ? new PayMongoService() : null;

        foreach ($candidates as $candidate) {
            $sessionId = (string) ($candidate['paymongo_checkout_session_id'] ?? '');

            if ($sessionId !== '') {
                if (! $reconcile) {
                    $stats['skipped']++;

                    continue;
                }

                try {
                    $result = $paymongo->verifySession($sessionId);
                } catch (Throwable $e) {
                    // Provider unreachable: keep the slot and retry next run.
                    log_message('warning', 'PayMongo reconciliation failed for appointment {id}: {msg}', [
                        'id' => $candidate['id'],
                        'msg' => $e->getMessage(),
                    ]);
                    $stats['skipped']++;

                    continue;
                }

                if ($result['paid']) {
                    $outcome = $this->markDepositPaid((int) $candidate['transaction_id'], $result);

                    log_message('info', 'Late payment reconciled for appointment {id}: {outcome}', [
                        'id' => $candidate['id'],
                        'outcome' => $outcome,
                    ]);
                    $stats['reconciled']++;

                    continue;
                }
            }

            if ($this->expireOne((int) $candidate['id'])) {
                $stats['expired']++;
            }
        }

        return $stats;
    }

    /**
     * Close bookings whose slot has already ended.
     *
     * Checked-in rows complete. Confirmed rows that never checked in become
     * no-shows, so an unattended booking is never reported as a service.
     */
    public function completePastAppointments(int $limit = 200): int
    {
        $now = date('Y-m-d H:i:s');

        $rows = $this->db->query(
            'SELECT id, status FROM appointments
             WHERE status IN (?, ?) AND TIMESTAMP(appointment_date, end_time) < ?
             ORDER BY appointment_date ASC, start_time ASC
             LIMIT ' . (int) $limit,
            ['confirmed', 'in_progress', $now]
        )->getResultArray();

        if ($rows === []) {
            return 0;
        }

        $completed = [];
        $noShow = [];

        foreach ($rows as $row) {
            if ($row['status'] === 'in_progress') {
                $completed[] = (int) $row['id'];
            } else {
                $noShow[] = (int) $row['id'];
            }
        }

        if ($completed !== []) {
            $this->db->table('appointments')
                ->whereIn('id', $completed)
                ->update(['status' => 'completed', 'completed_at' => $now, 'updated_at' => $now]);
        }

        if ($noShow !== []) {
            $this->db->table('appointments')
                ->whereIn('id', $noShow)
                ->update(['status' => 'no_show', 'updated_at' => $now]);
        }

        $audit = new AuditService();

        foreach ($rows as $row) {
            $audit->record('appointment.status_changed', null, 'appointment', (int) $row['id'], [
                'from' => $row['status'],
                'to' => $row['status'] === 'in_progress' ? 'completed' : 'no_show',
                'automatic' => true,
            ]);
        }

        return count($rows);
    }

    /**
     * Record a verified deposit payment and reconcile the appointment.
     * Returns: confirmed, reconfirmed, refund_pending, recorded, already_paid.
     *
     * @param array{paid: bool, payment_id: ?string, method: ?string, amount: ?int, currency: ?string} $payment
     */
    public function markDepositPaid(int $transactionId, array $payment): string
    {
        $this->db->transBegin();

        try {
            $transaction = $this->db->query(
                'SELECT * FROM transactions WHERE id = ? FOR UPDATE',
                [$transactionId]
            )->getRowArray();

            if (! $transaction) {
                throw new RuntimeException('Transaction not found.');
            }

            if (in_array($transaction['payment_status'], self::PAID_STATUSES, true)) {
                $this->db->transCommit();

                return 'already_paid';
            }

            $expected = (int) round((float) $transaction['deposit_amount'] * 100);

            if ($payment['amount'] !== null && $payment['amount'] !== $expected) {
                throw new RuntimeException('Payment amount does not match the required deposit.');
            }

            if ($payment['currency'] !== null && $payment['currency'] !== 'PHP') {
                throw new RuntimeException('Payment currency does not match.');
            }

            $appointment = $this->db->query(
                'SELECT * FROM appointments WHERE id = ? FOR UPDATE',
                [(int) $transaction['appointment_id']]
            )->getRowArray();

            if (! $appointment) {
                throw new RuntimeException('Appointment not found.');
            }

            $now = date('Y-m-d H:i:s');
            $status = 'deposit_paid';
            $outcome = 'recorded';
            $appointmentUpdate = [];

            if ($appointment['status'] === 'pending_payment') {
                $outcome = 'confirmed';
                $appointmentUpdate = ['status' => 'confirmed', 'confirmed_at' => $now, 'payment_expires_at' => null];
            } elseif ($appointment['status'] === 'expired') {
                if ($this->slotIsFree($appointment)) {
                    $outcome = 'reconfirmed';
                    $appointmentUpdate = ['status' => 'confirmed', 'confirmed_at' => $now];
                } else {
                    // The slot was reassigned. Keep the money visible and let
                    // staff refund or reschedule; never silently confirm.
                    $outcome = 'refund_pending';
                    $status = 'refund_pending';
                }
            } elseif ($appointment['status'] === 'cancelled') {
                $outcome = 'refund_pending';
                $status = 'refund_pending';
            }

            $this->db->table('transactions')
                ->where('id', $transactionId)
                ->update([
                    'payment_status' => $status,
                    'paymongo_payment_id' => $payment['payment_id'],
                    'payment_method' => $payment['method'],
                    'paid_at' => $now,
                    'updated_at' => $now,
                ]);

            if ($appointmentUpdate !== []) {
                $this->db->table('appointments')
                    ->where('id', (int) $appointment['id'])
                    ->update($appointmentUpdate + ['updated_at' => $now]);
            }

            $this->db->table('payment_attempts')
                ->where('transaction_id', $transactionId)
                ->where('status', 'created')
                ->update(['status' => 'paid', 'updated_at' => $now]);

            $this->db->transCommit();

            (new AuditService())->record('payment.deposit_recorded', null, 'transaction', $transactionId, [
                'appointment_id' => (int) $appointment['id'],
                'outcome' => $outcome,
                'amount' => $transaction['deposit_amount'],
                'payment_id' => $payment['payment_id'],
            ]);

            return $outcome;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Customer cancellation. Paid deposits are flagged for refund; the money
     * is never silently discarded or marked refunded here.
     *
     * @return array<string, mixed>
     */
    public function cancel(int $appointmentId, int $customerId): array
    {
        $this->db->transBegin();

        try {
            $appointment = $this->db->query(
                'SELECT * FROM appointments WHERE id = ? AND customer_id = ? FOR UPDATE',
                [$appointmentId, $customerId]
            )->getRowArray();

            if (! $appointment) {
                throw new RuntimeException('Reservation not found.');
            }

            if (! in_array($appointment['status'], ['pending_payment', 'confirmed'], true)) {
                throw new RuntimeException('This reservation can no longer be cancelled.');
            }

            if ($appointment['appointment_date'] < date('Y-m-d')) {
                throw new RuntimeException('Past reservations cannot be cancelled.');
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('appointments')
                ->where('id', $appointmentId)
                ->update(['status' => 'cancelled', 'cancelled_at' => $now, 'updated_at' => $now]);

            $this->db->table('transactions')
                ->where('appointment_id', $appointmentId)
                ->whereIn('payment_status', self::PAID_STATUSES)
                ->update(['payment_status' => 'refund_pending', 'updated_at' => $now]);

            $this->db->transCommit();

            (new AuditService())->record('appointment.cancelled', $customerId, 'appointment', $appointmentId, [
                'previous_status' => $appointment['status'],
            ]);

            return $appointment;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Staff/stylist status change with centralized transition validation.
     *
     * @return array<string, mixed> the updated appointment
     */
    public function transition(int $appointmentId, string $to, ?int $actorId = null): array
    {
        $this->db->transBegin();

        try {
            $appointment = $this->db->query(
                'SELECT * FROM appointments WHERE id = ? FOR UPDATE',
                [$appointmentId]
            )->getRowArray();

            if (! $appointment) {
                throw new RuntimeException('Appointment not found.');
            }

            if (! in_array($to, self::TRANSITIONS[$appointment['status']] ?? [], true)) {
                throw new RuntimeException('That status change is not allowed.');
            }

            $this->assertTransitionTiming($appointment, $to);

            $now = date('Y-m-d H:i:s');
            $update = ['status' => $to, 'updated_at' => $now];

            if (isset(self::STATUS_TIMESTAMP[$to])) {
                $update[self::STATUS_TIMESTAMP[$to]] = $now;
            }

            $this->db->table('appointments')->where('id', $appointmentId)->update($update);

            if ($to === 'cancelled') {
                $this->db->table('transactions')
                    ->where('appointment_id', $appointmentId)
                    ->whereIn('payment_status', self::PAID_STATUSES)
                    ->update(['payment_status' => 'refund_pending', 'updated_at' => $now]);
            }

            $this->db->transCommit();

            (new AuditService())->record('appointment.status_changed', $actorId, 'appointment', $appointmentId, [
                'from' => $appointment['status'],
                'to' => $to,
            ]);

            return $appointment;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Release one hold, rechecking the row under lock first.
     */
    private function expireOne(int $appointmentId): bool
    {
        $this->db->transBegin();

        try {
            $appointment = $this->db->query(
                'SELECT * FROM appointments WHERE id = ? FOR UPDATE',
                [$appointmentId]
            )->getRowArray();

            $stillDue = $appointment
                && $appointment['status'] === 'pending_payment'
                && $appointment['payment_expires_at'] !== null
                && $appointment['payment_expires_at'] < date('Y-m-d H:i:s');

            if (! $stillDue) {
                $this->db->transRollback();

                return false;
            }

            $transaction = $this->db->query(
                'SELECT * FROM transactions WHERE appointment_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                [$appointmentId]
            )->getRowArray();

            if ($transaction && in_array($transaction['payment_status'], self::PAID_STATUSES, true)) {
                // A paid row must never be expired, even if the deadline passed.
                $this->db->transRollback();

                return false;
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('appointments')
                ->where('id', $appointmentId)
                ->update(['status' => 'expired', 'expired_at' => $now, 'updated_at' => $now]);

            if ($transaction) {
                $this->db->table('transactions')
                    ->where('id', (int) $transaction['id'])
                    ->update(['payment_status' => 'expired', 'updated_at' => $now]);

                $this->db->table('payment_attempts')
                    ->where('transaction_id', (int) $transaction['id'])
                    ->where('status', 'created')
                    ->update(['status' => 'expired', 'updated_at' => $now]);
            }

            $this->db->transCommit();

            (new AuditService())->record('appointment.expired', null, 'appointment', $appointmentId, [
                'transaction_id' => $transaction ? (int) $transaction['id'] : null,
            ]);

            return true;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Check-in is a real-world attendance action: it opens at the scheduled
     * start and closes when the slot ends. Completion cannot precede the
     * scheduled end. Applies to stylists and staff acting on their behalf.
     *
     * @param array<string, mixed> $appointment
     */
    private function assertTransitionTiming(array $appointment, string $to): void
    {
        if (! in_array($to, ['in_progress', 'completed'], true)) {
            return;
        }

        $start = strtotime($appointment['appointment_date'] . ' ' . $appointment['start_time']);
        $end = strtotime($appointment['appointment_date'] . ' ' . $appointment['end_time']);
        $now = time();

        if ($to === 'in_progress') {
            if ($now < $start) {
                throw new RuntimeException('Check-in opens at ' . date('g:i A', $start) . '.');
            }

            if ($now >= $end) {
                throw new RuntimeException('This appointment has already ended.');
            }

            return;
        }

        if ($now < $end) {
            throw new RuntimeException('Completion opens at ' . date('g:i A', $end) . '.');
        }
    }

    /**
     * @param array<string, mixed> $appointment
     */
    private function slotIsFree(array $appointment): bool
    {
        $conflict = $this->db->query(
            'SELECT id FROM appointments
             WHERE appointment_date = ? AND stylist_id = ? AND id <> ?
               AND status IN (?, ?, ?) AND start_time < ? AND end_time > ?
             FOR UPDATE',
            [
                $appointment['appointment_date'],
                $appointment['stylist_id'],
                $appointment['id'],
                self::ACTIVE_STATUSES[0],
                self::ACTIVE_STATUSES[1],
                self::ACTIVE_STATUSES[2],
                $appointment['end_time'],
                $appointment['start_time'],
            ]
        )->getRowArray();

        return $conflict === null;
    }
}
