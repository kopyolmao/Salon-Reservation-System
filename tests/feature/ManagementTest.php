<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * @internal
 */
final class ManagementTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh = true;
    protected $namespace = 'App';

    private const CSRF = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected function tearDown(): void
    {
        service('superglobals')->unsetCookie('csrf_cookie_name');
        Services::resetSingle('security');

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $session
     * @param array<string, mixed> $params
     */
    private function postAs(array $session, string $path, array $params = [])
    {
        service('superglobals')->setCookie('csrf_cookie_name', self::CSRF);
        Services::resetSingle('security');

        return $this->withSession($session)->post(
            $path,
            ['csrf_test_name' => self::CSRF] + $params
        );
    }

    public function testManagerCanAddEditAndDeactivateService(): void
    {
        $manager = $this->insertUser('manager');

        $this->postAs($this->sessionFor($manager, 'manager'), 'services', [
            'name' => 'Test Facial',
            'description' => 'A test treatment.',
            'duration_minutes' => '45',
            'price' => '750.00',
        ])->assertRedirectTo('/services');

        $service = $this->db->table('services')->where('name', 'Test Facial')->get()->getRowArray();

        $this->assertNotNull($service);
        $this->assertSame('45', (string) $service['duration_minutes']);
        $this->assertSame(1, (int) $service['is_active']);

        $this->postAs($this->sessionFor($manager, 'manager'), 'services/' . $service['id'], [
            'name' => 'Test Facial Deluxe',
            'description' => 'Updated.',
            'duration_minutes' => '60',
            'price' => '900.00',
        ])->assertRedirectTo('/services');

        $this->seeInDatabase('services', [
            'id' => $service['id'],
            'name' => 'Test Facial Deluxe',
            'duration_minutes' => 60,
        ]);

        $this->postAs(
            $this->sessionFor($manager, 'manager'),
            'services/' . $service['id'] . '/toggle'
        )->assertRedirectTo('/services');

        $this->seeInDatabase('services', ['id' => $service['id'], 'is_active' => 0]);
    }

    public function testReceptionistCannotManageServices(): void
    {
        $receptionist = $this->insertUser('receptionist');

        $this->withSession($this->sessionFor($receptionist, 'receptionist'))
            ->get('services/new')
            ->assertRedirectTo('/dashboard');

        $this->postAs($this->sessionFor($receptionist, 'receptionist'), 'services', [
            'name' => 'Blocked Service',
            'duration_minutes' => '30',
            'price' => '500.00',
        ])->assertRedirectTo('/dashboard');

        $this->dontSeeInDatabase('services', ['name' => 'Blocked Service']);
    }

    public function testManagerCanAddStaffWithServicesAndSchedule(): void
    {
        $manager = $this->insertUser('manager');
        $serviceId = $this->insertService();

        $this->postAs($this->sessionFor($manager, 'manager'), 'staff', [
            'first_name' => 'New',
            'last_name' => 'Stylist',
            'email' => 'new.stylist@example.test',
            'phone' => '09170000002',
            'password' => 'secret123',
            'password_confirm' => 'secret123',
            'services' => [(string) $serviceId],
            'days' => ['1', '3', '5'],
            'shift_start' => '10:00',
            'shift_end' => '18:00',
        ])->assertRedirectTo('/staff');

        $user = $this->db->table('users')->where('email', 'new.stylist@example.test')->get()->getRowArray();

        $this->assertNotNull($user);
        $this->assertSame('stylist', $user['role']);
        $this->assertNotNull($user['email_verified_at']);
        $this->seeNumRecords(1, 'stylist_skills', ['stylist_id' => $user['id'], 'service_id' => $serviceId]);
        $this->seeNumRecords(3, 'stylist_schedules', ['stylist_id' => $user['id'], 'start_time' => '10:00:00', 'end_time' => '18:00:00']);
    }

    public function testTwoClientsMayShareNameWithDifferentEmails(): void
    {
        $this->insertUser('customer', 'Same Name', 'first@example.test');
        $this->insertUser('customer', 'Same Name', 'second@example.test');

        $this->seeNumRecords(2, 'users', ['first_name' => 'Same', 'last_name' => 'Name']);
    }

    private function insertService(): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('services')->insert([
            'name' => 'Staff Test Service',
            'slug' => 'staff-test-' . uniqid(),
            'description' => 'Test service',
            'duration_minutes' => 30,
            'price' => 500.00,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function insertUser(string $role, string $name = 'Test Manager', string $email = ''): int
    {
        $now = date('Y-m-d H:i:s');
        [$first, $last] = array_pad(explode(' ', $name, 2), 2, 'User');

        $this->db->table('users')->insert([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $email !== '' ? $email : $role . '-' . uniqid() . '@example.test',
            'phone' => '09170000000',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => $role,
            'is_active' => 1,
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionFor(int $userId, string $role): array
    {
        return [
            'user_id' => $userId,
            'user_name' => 'Test ' . ucfirst($role),
            'role' => $role,
            'email_verified' => true,
        ];
    }
}
