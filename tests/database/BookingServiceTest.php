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

    public function testGeneratesConsecutiveSlotsWithoutBuffer(): void
    {
        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertSame(
            ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30'],
            array_column($slots, 'start_time')
        );
        $this->assertSame('09:30', $slots[0]['end_time']);
        $this->assertSame($this->stylistId, $slots[0]['stylist_id']);
        $this->assertSame('Jane Stylist', $slots[0]['stylist_name']);
    }

    public function testSlotLengthFollowsServiceDuration(): void
    {
        $this->db->table('services')->where('id', $this->serviceId)->update(['duration_minutes' => 45]);

        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertSame(['09:00', '09:45', '10:30', '11:15'], array_column($slots, 'start_time'));
        $this->assertSame('12:00', $slots[3]['end_time']);
    }

    public function testOverlappingAppointmentRemovesCoveredSlots(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00');

        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertSame(['09:00', '09:30', '11:00', '11:30'], array_column($slots, 'start_time'));
    }

    public function testAdjacentAppointmentDoesNotBlockFollowingSlot(): void
    {
        $this->insertAppointment('09:00:00', '09:30:00');

        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertSame(['09:30', '10:00', '10:30', '11:00', '11:30'], array_column($slots, 'start_time'));
    }

    public function testPartiallyOverlappingAppointmentRemovesBothSlots(): void
    {
        $this->insertAppointment('09:15:00', '09:45:00');

        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertSame(['10:00', '10:30', '11:00', '11:30'], array_column($slots, 'start_time'));
    }

    public function testCancelledAppointmentDoesNotBlockSlots(): void
    {
        $this->insertAppointment('10:00:00', '11:00:00', 'cancelled');

        $slots = (new BookingService())->getAvailableSlots($this->serviceId, $this->date);

        $this->assertCount(6, $slots);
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

        $this->assertSame([], (new BookingService())->getAvailableSlots($this->serviceId, $this->date));
    }

    public function testPendingTimeOffDoesNotRemoveStylist(): void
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

        $this->assertCount(6, (new BookingService())->getAvailableSlots($this->serviceId, $this->date));
    }

    public function testNonWorkingWeekdayHasNoSlots(): void
    {
        $this->db->table('stylist_schedules')
            ->where('stylist_id', $this->stylistId)
            ->update(['is_working_day' => 0]);

        $this->assertSame([], (new BookingService())->getAvailableSlots($this->serviceId, $this->date));
    }

    public function testInactiveServiceHasNoSlots(): void
    {
        $this->db->table('services')->where('id', $this->serviceId)->update(['is_active' => 0]);

        $this->assertSame([], (new BookingService())->getAvailableSlots($this->serviceId, $this->date));
    }

    private function insertAppointment(string $start, string $end, string $status = 'confirmed'): void
    {
        $now = date('Y-m-d H:i:s');
        $customerId = $this->db->table('users')->insert([
            'first_name' => 'Customer',
            'last_name' => (string) random_int(1000, 9999),
            'email' => 'customer' . random_int(1000, 9999) . '@example.test',
            'phone' => '09170000001',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => 'customer',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]) ? (int) $this->db->insertID() : 0;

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
