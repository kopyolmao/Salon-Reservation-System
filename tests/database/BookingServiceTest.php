<?php

use App\Services\BookingService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class BookingServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $refresh = true;
    protected $namespace = 'App';

    private int $serviceId;
    private int $stylistId;
    private string $date;

    protected function setUp(): void
    {
        parent::setUp();

        $this->date = date('Y-m-d', strtotime('+7 days'));
        $weekday = (int) date('w', strtotime($this->date));
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'first_name' => 'Jane',
            'last_name' => 'Stylist',
            'email' => 'stylist@example.test',
            'phone' => '09170000000',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => 'stylist',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->stylistId = (int) $this->db->insertID();

        $this->db->table('services')->insert([
            'name' => 'Haircut',
            'slug' => 'haircut',
            'description' => 'Basic haircut',
            'duration_minutes' => 30,
            'price' => 500.00,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->serviceId = (int) $this->db->insertID();

        $this->db->table('stylist_skills')->insert([
            'stylist_id' => $this->stylistId,
            'service_id' => $this->serviceId,
        ]);

        $this->db->table('stylist_schedules')->insert([
            'stylist_id' => $this->stylistId,
            'day_of_week' => $weekday,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'is_working_day' => 1,
        ]);
    }

    public function testExactMinuteWithinShiftIsAvailable(): void
    {
        $stylists = (new BookingService())->availableStylists($this->serviceId, $this->date, '09:07');

        $this->assertSame($this->stylistId, $stylists[0]['stylist_id']);
        $this->assertSame('Jane Stylist', $stylists[0]['stylist_name']);
    }

    public function testServiceMustFinishInsideShift(): void
    {
        $service = new BookingService();

        $this->assertNotSame([], $service->availableStylists($this->serviceId, $this->date, '11:30'));
        $this->assertSame([], $service->availableStylists($this->serviceId, $this->date, '11:31'));
    }

    public function testOverlapBlocksExactMinuteButAdjacentTimeIsFree(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');
        $service = new BookingService();

        $this->assertSame([], $service->availableStylists($this->serviceId, $this->date, '10:30'));
        $this->assertNotSame([], $service->availableStylists($this->serviceId, $this->date, '09:30'));
        $this->assertNotSame([], $service->availableStylists($this->serviceId, $this->date, '11:00'));
    }

    public function testCancelledAppointmentDoesNotBlock(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00', 'cancelled');

        $this->assertNotSame([], (new BookingService())->availableStylists($this->serviceId, $this->date, '10:30'));
    }

    public function testApprovedTimeOffRemovesStylist(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('time_off_requests')->insert([
            'stylist_id' => $this->stylistId,
            'start_date' => $this->date,
            'end_date' => $this->date,
            'reason' => 'Leave',
            'status' => 'approved',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertSame([], (new BookingService())->availableStylists($this->serviceId, $this->date, '10:00'));
    }

    public function testPendingTimeOffKeepsStylist(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('time_off_requests')->insert([
            'stylist_id' => $this->stylistId,
            'start_date' => $this->date,
            'end_date' => $this->date,
            'reason' => 'Leave',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->assertNotSame([], (new BookingService())->availableStylists($this->serviceId, $this->date, '10:00'));
    }

    public function testNonWorkingWeekdayHasNoStylists(): void
    {
        $this->db->table('stylist_schedules')
            ->where('stylist_id', $this->stylistId)
            ->update(['is_working_day' => 0]);

        $this->assertSame([], (new BookingService())->availableStylists($this->serviceId, $this->date, '10:00'));
    }

    public function testInactiveServiceHasNoStylists(): void
    {
        $this->db->table('services')->where('id', $this->serviceId)->update(['is_active' => 0]);

        $this->assertSame([], (new BookingService())->availableStylists($this->serviceId, $this->date, '10:00'));
    }

    public function testBookingAtExactMinuteAssignsStylistAndFullDuration(): void
    {
        $booking = (new BookingService())->bookAt($this->insertCustomer(), $this->serviceId, $this->date, '10:07');

        $this->assertSame($this->stylistId, $booking['appointment']['stylist_id']);
        $this->assertSame('10:07', $booking['appointment']['start_time']);
        $this->assertSame('10:37', $booking['appointment']['end_time']);
    }

    public function testBookingRejectedWhenNoStylistFree(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');

        $this->expectException(RuntimeException::class);
        (new BookingService())->bookAt($this->insertCustomer(), $this->serviceId, $this->date, '10:30');
    }

    public function testTimeOptionsUseFifteenMinuteStepsAndFlagBlockedSlots(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');

        $options = (new BookingService())->timeOptions($this->serviceId, $this->date);
        $times = array_column($options, 'time');
        $available = array_column($options, 'available', 'time');

        $this->assertSame('09:00', $times[0]);
        $this->assertSame('11:30', $times[count($times) - 1]);
        $this->assertSame(900, strtotime($times[1]) - strtotime($times[0]));
        $this->assertFalse($available['10:00']);
        $this->assertFalse($available['10:30']);
        $this->assertTrue($available['09:30']);
        $this->assertTrue($available['11:00']);
    }

    public function testTimeOptionsListFreeStylistsAndEmptyForBlockedSlots(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');

        $options = array_column((new BookingService())->timeOptions($this->serviceId, $this->date), null, 'time');

        $this->assertSame([
            ['stylist_id' => $this->stylistId, 'stylist_name' => 'Jane Stylist'],
        ], $options['09:30']['stylists']);
        $this->assertSame([], $options['10:30']['stylists']);
    }

    public function testBookingWithChosenStylistAssignsThatStylist(): void
    {
        $other = $this->insertStylist('Zoe', 'Stylist', 'zoe@example.test');

        $booking = (new BookingService())->book($this->insertCustomer(), $this->serviceId, $other, $this->date, '10:00');

        $this->assertSame($other, $booking['appointment']['stylist_id']);
    }

    public function testBookingWithBusyChosenStylistIsRejected(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');

        $this->expectException(RuntimeException::class);
        (new BookingService())->book($this->insertCustomer(), $this->serviceId, $this->stylistId, $this->date, '10:30');
    }

    public function testDateOptionsMarkFullyBlockedDateUnavailable(): void
    {
        $this->insertAppointment('09:00:00', '12:00:00');

        $dates = array_column((new BookingService())->dateOptions($this->serviceId), null, 'date');

        $this->assertArrayHasKey($this->date, $dates);
        $this->assertFalse($dates[$this->date]['available']);
        $this->assertCount(BookingService::DATE_WINDOW_DAYS, $dates);
    }

    public function testDateOptionsHonorLeaveNearWindowEnd(): void
    {
        $far = date('Y-m-d', strtotime($this->date . ' +140 days'));
        $now = date('Y-m-d H:i:s');

        $this->db->table('time_off_requests')->insert([
            'stylist_id' => $this->stylistId,
            'start_date' => $far,
            'end_date' => $far,
            'reason' => 'Leave',
            'status' => 'approved',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $dates = array_column((new BookingService())->dateOptions($this->serviceId), null, 'date');

        $this->assertArrayHasKey($far, $dates);
        $this->assertFalse($dates[$far]['available']);
    }

    private function insertStylist(string $first, string $last, string $email): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email,
            'phone' => '09170000002',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => 'stylist',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $this->db->insertID();

        $this->db->table('stylist_skills')->insert([
            'stylist_id' => $id,
            'service_id' => $this->serviceId,
        ]);

        $this->db->table('stylist_schedules')->insert([
            'stylist_id' => $id,
            'day_of_week' => (int) date('w', strtotime($this->date)),
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'is_working_day' => 1,
        ]);

        return $id;
    }

    private function insertCustomer(): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'first_name' => 'Customer',
            'last_name' => 'Tester',
            'email' => 'customer' . random_int(1000, 9999) . '@example.test',
            'phone' => '09170000001',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => 'customer',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function insertAppointment(string $start, string $end, string $status = 'confirmed'): void
    {
        $now = date('Y-m-d H:i:s');
        $customerId = $this->insertCustomer();

        $this->db->table('appointments')->insert([
            'reference_number' => 'BK' . strtoupper(bin2hex(random_bytes(4))),
            'customer_id' => $customerId,
            'stylist_id' => $this->stylistId,
            'service_id' => $this->serviceId,
            'appointment_date' => $this->date,
            'start_time' => $start,
            'end_time' => $end,
            'status' => $status,
            'is_overtime' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
