<?php

namespace App\Services;

use App\Models\ServiceModel;
use RuntimeException;

class BookingService
{
    public const SLOT_MINUTES = 15;
    public const DATE_WINDOW_DAYS = 183; // six months of month tabs; batch if this grows to a year.

    private const ACTIVE_STATUSES = ['pending_payment', 'confirmed', 'in_progress'];
    private const DEPOSIT_PERCENTAGE = 20.00;

    protected $db;

    protected ServiceModel $services;

    public function __construct()
    {
        $this->db = db_connect();
        $this->services = new ServiceModel();
    }

    /**
     * One appointment owned by the customer, or null. Every customer-facing
     * lookup goes through here so an id in the URL cannot leak another record.
     *
     * @return array<string, mixed>|null
     */
    public function findOwned(int $appointmentId, int $customerId): ?array
    {
        $row = $this->db->table('appointments')
            ->select('appointments.*, s.name AS service_name, s.duration_minutes, s.price, st.first_name AS stylist_first, st.last_name AS stylist_last, t.id AS transaction_id, t.total_amount, t.deposit_percentage, t.deposit_amount, t.remaining_balance, t.payment_status, t.paid_at, t.paymongo_checkout_session_id')
            ->join('services s', 's.id = appointments.service_id', 'left')
            ->join('users st', 'st.id = appointments.stylist_id', 'left')
            ->join('transactions t', 't.appointment_id = appointments.id', 'left')
            ->where('appointments.id', $appointmentId)
            ->where('appointments.customer_id', $customerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Stylists who can take the whole service at that exact minute,
     * in name order. First entry is the one booking will assign.
     *
     * @return list<array{stylist_id: int, stylist_name: string}>
     */
    public function availableStylists(int $serviceId, string $date, string $startTime): array
    {
        $service = $this->serviceForBooking($serviceId, $date);

        if ($service === null || ! preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $startTime)) {
            return [];
        }

        $start = $this->toMinutes($startTime);

        if ($start + (int) $service['duration_minutes'] > 24 * 60) {
            return [];
        }

        if ($date === date('Y-m-d') && $start < (int) date('G') * 60 + (int) date('i')) {
            return [];
        }

        $stylists = $this->getCandidateStylists($serviceId, $date);

        if ($stylists === []) {
            return [];
        }

        $appointments = $this->getActiveAppointments(array_column($stylists, 'stylist_id'), $date);

        return $this->freeStylists($stylists, $appointments, $start, (int) $service['duration_minutes']);
    }

    /**
     * The next six months, each flagged with whether any start time is free.
     *
     * @return list<array{date: string, weekday: string, day: string, month: string, available: bool}>
     */
    public function dateOptions(int $serviceId): array
    {
        $service = $this->services->find($serviceId);

        if (! $service || ! (int) $service['is_active'] || (int) $service['duration_minutes'] <= 0) {
            return [];
        }

        $duration = (int) $service['duration_minutes'];
        $start = date('Y-m-d');
        $end = date('Y-m-d', strtotime('+' . (self::DATE_WINDOW_DAYS - 1) . ' days'));

        $rosters = $this->db->table('stylist_skills ss')
            ->select('u.id AS stylist_id, u.first_name, u.last_name, sc.day_of_week, sc.start_time, sc.end_time')
            ->join('users u', 'u.id = ss.stylist_id')
            ->join('stylist_schedules sc', 'sc.stylist_id = ss.stylist_id')
            ->where('ss.service_id', $serviceId)
            ->where('u.is_active', 1)
            ->where('sc.is_working_day', 1)
            ->orderBy('u.first_name', 'ASC')
            ->orderBy('u.last_name', 'ASC')
            ->get()
            ->getResultArray();

        $stylistIds = array_values(array_unique(array_map(static fn (array $row): int => (int) $row['stylist_id'], $rosters)));
        $leaves = [];
        $booked = [];

        if ($stylistIds !== []) {
            $leaveRows = $this->db->table('time_off_requests')
                ->select('stylist_id, start_date, end_date')
                ->whereIn('stylist_id', $stylistIds)
                ->where('status', 'approved')
                ->where('start_date <=', $end)
                ->where('end_date >=', $start)
                ->get()
                ->getResultArray();

            foreach ($leaveRows as $row) {
                $leaves[(int) $row['stylist_id']][] = $row;
            }

            $appointmentRows = $this->db->table('appointments')
                ->select('stylist_id, appointment_date, start_time, end_time')
                ->whereIn('stylist_id', $stylistIds)
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->where('appointment_date >=', $start)
                ->where('appointment_date <=', $end)
                ->get()
                ->getResultArray();

            foreach ($appointmentRows as $row) {
                $booked[$row['appointment_date']][(int) $row['stylist_id']][] = $row;
            }
        }

        $options = [];

        for ($offset = 0; $offset < self::DATE_WINDOW_DAYS; $offset++) {
            $date = date('Y-m-d', strtotime($start . ' +' . $offset . ' days'));
            $weekday = (int) date('w', strtotime($date));
            $stylists = [];

            foreach ($rosters as $row) {
                $stylistId = (int) $row['stylist_id'];

                if ((int) $row['day_of_week'] === $weekday && ! $this->isOnLeave($date, $leaves[$stylistId] ?? [])) {
                    $stylists[] = $row;
                }
            }

            $options[] = [
                'date' => $date,
                'weekday' => date('D', strtotime($date)),
                'day' => date('j', strtotime($date)),
                'month' => date('M', strtotime($date)),
                'available' => $this->hasFreeStart($stylists, $booked[$date] ?? [], $date, $duration),
            ];
        }

        return $options;
    }

    /**
     * 15-minute start times across the candidate stylists' shifts. Past starts
     * are omitted for today; slots where the whole service does not fit or
     * overlaps a booking are returned with available=false.
     *
     * @return list<array{time: string, label: string, available: bool}>
     */
    public function timeOptions(int $serviceId, string $date): array
    {
        $service = $this->serviceForBooking($serviceId, $date);

        if ($service === null) {
            return [];
        }

        $stylists = $this->getCandidateStylists($serviceId, $date);

        if ($stylists === []) {
            return [];
        }

        $appointments = $this->getActiveAppointments(array_column($stylists, 'stylist_id'), $date);
        $duration = (int) $service['duration_minutes'];
        $open = min(array_map(fn (array $stylist): int => $this->toMinutes($stylist['start_time']), $stylists));
        $close = max(array_map(fn (array $stylist): int => $this->toMinutes($stylist['end_time']), $stylists));
        $from = (int) (ceil($open / self::SLOT_MINUTES) * self::SLOT_MINUTES);

        if ($date === date('Y-m-d')) {
            $now = (int) date('G') * 60 + (int) date('i');
            $from = max($from, (int) (ceil($now / self::SLOT_MINUTES) * self::SLOT_MINUTES));
        }

        $options = [];

        for ($minute = $from; $minute + $duration <= $close; $minute += self::SLOT_MINUTES) {
            $options[] = [
                'time' => $this->formatMinutes($minute),
                'label' => date('g:i A', strtotime($this->formatMinutes($minute))),
                'available' => $this->freeStylists($stylists, $appointments, $minute, $duration) !== [],
            ];
        }

        return $options;
    }

    /**
     * Reserve a slot and create the deposit hold atomically.
     * Availability is rechecked after locking the stylist's schedule row.
     *
     * @return array{appointment: array<string, mixed>, transaction: array<string, mixed>}
     */
    public function book(int $customerId, int $serviceId, int $stylistId, string $date, string $startTime): array
    {
        $service = $this->services->find($serviceId);

        if (! $service || ! (int) $service['is_active']) {
            throw new RuntimeException('That service is not available.');
        }

        if (! $this->isValidDate($date) || $date < date('Y-m-d')) {
            throw new RuntimeException('Please choose today or a future date.');
        }

        if (! preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $startTime)) {
            throw new RuntimeException('Please choose a valid time slot.');
        }

        $start = $this->toMinutes($startTime);
        $end = $start + (int) $service['duration_minutes'];

        if ((int) $service['duration_minutes'] <= 0 || $end > 24 * 60) {
            throw new RuntimeException('Please choose a valid time slot.');
        }

        if ($date === date('Y-m-d') && $start < (int) date('G') * 60 + (int) date('i')) {
            throw new RuntimeException('Please choose a future time slot.');
        }

        $weekday = (int) date('w', strtotime($date));

        $this->db->transBegin();

        try {
            $this->db->query(
                'SELECT id FROM stylist_schedules WHERE stylist_id = ? AND day_of_week = ? AND is_working_day = 1 FOR UPDATE',
                [$stylistId, $weekday]
            );

            $schedule = $this->db->table('stylist_schedules')
                ->where('stylist_id', $stylistId)
                ->where('day_of_week', $weekday)
                ->where('is_working_day', 1)
                ->get()
                ->getRowArray();

            if (! $schedule) {
                throw new RuntimeException('That stylist is not available on the selected date.');
            }

            $qualified = $this->db->table('stylist_skills ss')
                ->join('users u', 'u.id = ss.stylist_id')
                ->where('ss.stylist_id', $stylistId)
                ->where('ss.service_id', $serviceId)
                ->where('u.is_active', 1)
                ->countAllResults();

            if ($qualified === 0) {
                throw new RuntimeException('That stylist cannot perform the selected service.');
            }

            $timeOff = $this->db->table('time_off_requests')
                ->where('stylist_id', $stylistId)
                ->where('status', 'approved')
                ->where('start_date <=', $date)
                ->where('end_date >=', $date)
                ->countAllResults();

            if ($timeOff > 0) {
                throw new RuntimeException('That stylist is on approved leave on the selected date.');
            }

            if ($start < $this->toMinutes($schedule['start_time']) || $end > $this->toMinutes($schedule['end_time'])) {
                throw new RuntimeException('That time slot is outside the stylist\'s working hours.');
            }

            $existing = $this->db->query(
                'SELECT start_time, end_time FROM appointments
                 WHERE appointment_date = ? AND stylist_id = ? AND status IN (?, ?, ?) FOR UPDATE',
                [$date, $stylistId, self::ACTIVE_STATUSES[0], self::ACTIVE_STATUSES[1], self::ACTIVE_STATUSES[2]]
            )->getResultArray();

            if ($this->overlaps($start, $end, $existing)) {
                throw new RuntimeException('That time slot is no longer available. Please choose another.');
            }

            $totalAmount = round((float) $service['price'], 2);
            $depositAmount = round($totalAmount * self::DEPOSIT_PERCENTAGE / 100, 2);
            $remainingBalance = round($totalAmount - $depositAmount, 2);
            $reference = $this->generateReferenceNumber();

            $now = date('Y-m-d H:i:s');

            $this->db->table('appointments')->insert([
                'reference_number' => $reference,
                'customer_id' => $customerId,
                'stylist_id' => $stylistId,
                'service_id' => $serviceId,
                'appointment_date' => $date,
                'start_time' => $this->formatMinutes($start),
                'end_time' => $this->formatMinutes($end),
                'status' => 'pending_payment',
                'payment_expires_at' => date('Y-m-d H:i:s', strtotime($now) + ReservationService::HOLD_MINUTES * 60),
                'is_overtime' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $appointmentId = (int) $this->db->insertID();

            $this->db->table('transactions')->insert([
                'appointment_id' => $appointmentId,
                'total_amount' => $totalAmount,
                'deposit_percentage' => self::DEPOSIT_PERCENTAGE,
                'deposit_amount' => $depositAmount,
                'remaining_balance' => $remainingBalance,
                'payment_status' => 'unpaid',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $transactionId = (int) $this->db->insertID();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        (new AuditService())->record('appointment.created', $customerId, 'appointment', $appointmentId, [
            'service_id' => $serviceId,
            'stylist_id' => $stylistId,
            'appointment_date' => $date,
            'start_time' => $this->formatMinutes($start),
            'total_amount' => $totalAmount,
            'deposit_amount' => $depositAmount,
        ]);

        return [
            'appointment' => [
                'id' => $appointmentId,
                'reference_number' => $reference,
                'customer_id' => $customerId,
                'stylist_id' => $stylistId,
                'service_id' => $serviceId,
                'appointment_date' => $date,
                'start_time' => $this->formatMinutes($start),
                'end_time' => $this->formatMinutes($end),
                'status' => 'pending_payment',
            ],
            'transaction' => [
                'id' => $transactionId,
                'appointment_id' => $appointmentId,
                'total_amount' => $totalAmount,
                'deposit_percentage' => self::DEPOSIT_PERCENTAGE,
                'deposit_amount' => $depositAmount,
                'remaining_balance' => $remainingBalance,
                'payment_status' => 'unpaid',
            ],
        ];
    }

    /**
     * Book the first free stylist at the exact minute.
     *
     * @return array{appointment: array<string, mixed>, transaction: array<string, mixed>}
     */
    public function bookAt(int $customerId, int $serviceId, string $date, string $startTime): array
    {
        $stylists = $this->availableStylists($serviceId, $date, $startTime);

        if ($stylists === []) {
            throw new RuntimeException('No stylist is free at that time. Please choose another.');
        }

        $last = null;

        foreach ($stylists as $stylist) {
            try {
                return $this->book($customerId, $serviceId, (int) $stylist['stylist_id'], $date, $startTime);
            } catch (RuntimeException $e) {
                // Slot was taken between the check and the lock; try the next stylist.
                $last = $e;
            }
        }

        throw $last;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serviceForBooking(int $serviceId, string $date): ?array
    {
        $service = $this->services->find($serviceId);

        if (! $service || ! (int) $service['is_active'] || (int) $service['duration_minutes'] <= 0) {
            return null;
        }

        return $this->isValidDate($date) && $date >= date('Y-m-d') ? $service : null;
    }

    /**
     * @param list<array<string, mixed>> $stylists
     * @param array<int, list<array<string, mixed>>> $appointments
     *
     * @return list<array{stylist_id: int, stylist_name: string}>
     */
    private function freeStylists(array $stylists, array $appointments, int $start, int $duration): array
    {
        $free = [];

        foreach ($stylists as $stylist) {
            $stylistId = (int) $stylist['stylist_id'];

            if ($start < $this->toMinutes($stylist['start_time']) || $start + $duration > $this->toMinutes($stylist['end_time'])) {
                continue;
            }

            if ($this->overlaps($start, $start + $duration, $appointments[$stylistId] ?? [])) {
                continue;
            }

            $free[] = [
                'stylist_id' => $stylistId,
                'stylist_name' => $stylist['first_name'] . ' ' . $stylist['last_name'],
            ];
        }

        return $free;
    }

    /**
     * Stylists qualified for the service, rostered on that weekday,
     * and without approved leave covering the date.
     *
     * @return list<array<string, mixed>>
     */
    private function getCandidateStylists(int $serviceId, string $date): array
    {
        $weekday = (int) date('w', strtotime($date));

        return $this->db->table('stylist_skills ss')
            ->select('u.id AS stylist_id, u.first_name, u.last_name, sc.start_time, sc.end_time')
            ->join('users u', 'u.id = ss.stylist_id')
            ->join('stylist_schedules sc', 'sc.stylist_id = ss.stylist_id AND sc.day_of_week = ' . $weekday)
            ->join(
                'time_off_requests tor',
                'tor.stylist_id = ss.stylist_id AND tor.status = \'approved\' AND '
                    . $this->db->escape($date) . ' BETWEEN tor.start_date AND tor.end_date',
                'left'
            )
            ->where('ss.service_id', $serviceId)
            ->where('u.is_active', 1)
            ->where('sc.is_working_day', 1)
            ->where('tor.id', null)
            ->orderBy('u.first_name', 'ASC')
            ->orderBy('u.last_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Active appointments for the given stylists on the date, grouped by stylist.
     *
     * @param list<int|string> $stylistIds
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private function getActiveAppointments(array $stylistIds, string $date): array
    {
        if ($stylistIds === []) {
            return [];
        }

        $rows = $this->db->table('appointments')
            ->select('stylist_id, start_time, end_time')
            ->where('appointment_date', $date)
            ->whereIn('stylist_id', $stylistIds)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->get()
            ->getResultArray();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row['stylist_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * @param list<array<string, mixed>> $leaves
     */
    private function isOnLeave(string $date, array $leaves): bool
    {
        foreach ($leaves as $leave) {
            if ($date >= $leave['start_date'] && $date <= $leave['end_date']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $stylists
     * @param array<int, list<array<string, mixed>>> $appointments
     */
    private function hasFreeStart(array $stylists, array $appointments, string $date, int $duration): bool
    {
        if ($stylists === []) {
            return false;
        }

        $open = min(array_map(fn (array $stylist): int => $this->toMinutes($stylist['start_time']), $stylists));
        $close = max(array_map(fn (array $stylist): int => $this->toMinutes($stylist['end_time']), $stylists));
        $from = (int) (ceil($open / self::SLOT_MINUTES) * self::SLOT_MINUTES);

        if ($date === date('Y-m-d')) {
            $now = (int) date('G') * 60 + (int) date('i');
            $from = max($from, (int) (ceil($now / self::SLOT_MINUTES) * self::SLOT_MINUTES));
        }

        for ($minute = $from; $minute + $duration <= $close; $minute += self::SLOT_MINUTES) {
            if ($this->freeStylists($stylists, $appointments, $minute, $duration) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array<string, mixed>> $appointments
     */
    private function overlaps(int $start, int $end, array $appointments): bool
    {
        foreach ($appointments as $appointment) {
            $existingStart = $this->toMinutes($appointment['start_time']);
            $existingEnd = $this->toMinutes($appointment['end_time']);

            if ($start < $existingEnd && $end > $existingStart) {
                return true;
            }
        }

        return false;
    }

    private function toMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return ((int) $parts[0]) * 60 + ((int) ($parts[1] ?? 0));
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    private function generateReferenceNumber(): string
    {
        do {
            $reference = 'BK' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));
            $exists = $this->db->table('appointments')
                ->where('reference_number', $reference)
                ->countAllResults() > 0;
        } while ($exists);

        return $reference;
    }
}
