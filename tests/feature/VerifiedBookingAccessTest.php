<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class VerifiedBookingAccessTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh = true;
    protected $namespace = 'App';

    public function testUnverifiedCustomerCannotOpenBooking(): void
    {
        $userId = $this->insertUser(null);

        $result = $this->withSession($this->sessionFor($userId))->get('book');

        $result->assertRedirectTo('/verify-email');
    }

    public function testVerifiedCustomerCanOpenBooking(): void
    {
        $userId = $this->insertUser(date('Y-m-d H:i:s'));

        $result = $this->withSession($this->sessionFor($userId))->get('book');

        $result->assertStatus(200);
    }

    private function insertUser(?string $verifiedAt): int
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'first_name' => 'Test',
            'last_name' => 'Customer',
            'email' => 'filter-' . uniqid() . '@example.test',
            'phone' => '09170000000',
            'password_hash' => password_hash('secret', PASSWORD_DEFAULT),
            'role' => 'customer',
            'is_active' => 1,
            'email_verified_at' => $verifiedAt,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionFor(int $userId): array
    {
        return [
            'user_id' => $userId,
            'user_name' => 'Test Customer',
            'role' => 'customer',
            'email_verified' => false,
        ];
    }
}
