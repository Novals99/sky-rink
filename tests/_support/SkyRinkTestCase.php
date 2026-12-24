<?php

namespace Tests\Support;

use App\Database\Seeds\SkyRinkSeeder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Services;
use RuntimeException;

/**
 * Isolated base test case backed strictly by MySQL `skyrink_test`.
 * Refuses to execute destructive cleanup if connected to any other database.
 */
abstract class SkyRinkTestCase extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected const TEST_DB_NAME  = 'skyrink_test';
    protected const TEST_PASSWORD = 'TestPass!2026';

    private static bool $migrated = false;

    /** @var BaseConnection */
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();

        putenv('SEED_DEFAULT_PASSWORD=' . self::TEST_PASSWORD);
        $this->db = Database::connect('tests');

        if ($this->db->getDatabase() !== self::TEST_DB_NAME) {
            throw new RuntimeException(
                'SAFETY ABORT: PHPUnit must run against "' . self::TEST_DB_NAME . '", got "' . $this->db->getDatabase() . '".'
            );
        }

        if (! self::$migrated) {
            $migrations = Services::migrations();
            $migrations->setNamespace('App');
            $migrations->latest('tests');
            self::$migrated = true;
        }

        $this->resetAndSeedTestDatabase();
        Services::throttler()->remove('login_');
        Services::cache()->clean();
        $_SESSION = [];
    }

    private function resetAndSeedTestDatabase(): void
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $tables = [
            'audit_logs',
            'password_reset_tokens',
            'report_verifications',
            'shift_verifications',
            'shoe_rentals',
            'tickets',
            'payments',
            'order_accessories',
            'locker_rentals',
            'order_services',
            'order_details',
            'orders',
            'session_slots',
            'code_sequences',
            'accessories',
            'lockers',
            'skating_aids',
            'shoes',
            'ticket_prices',
            'skating_sessions',
            'users',
        ];
        foreach ($tables as $t) {
            $this->db->query("TRUNCATE TABLE `{$t}`");
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');

        (new SkyRinkSeeder(new Database()))->setSilent(true)->run();
    }

    protected function userSession(string $username): array
    {
        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();
        $this->assertNotNull($user, "Test fixture user {$username} not found.");

        return [
            'current_user' => [
                'db_id'    => (int) $user['id'],
                'id'       => $user['user_code'],
                'name'     => $user['name'],
                'username' => $user['username'],
                'email'    => $user['email'],
                'role'     => $user['role'],
            ],
        ];
    }

    protected function userDbId(string $username): int
    {
        $user = $this->db->table('users')->where('username', $username)->get()->getRowArray();
        return (int) $user['id'];
    }

    protected function seededOrderCode(string $suffix): string
    {
        return 'ORD-' . date('Ymd') . '-' . $suffix;
    }

    protected function seededTicketCode(string $suffix): string
    {
        return 'TKT-' . date('Ymd') . '-' . $suffix;
    }

    /**
     * Build a CSRF-valid POST request for routes protected by global CSRF filter.
     */
    protected function postCsrf(string $path, array $data = [], ?array $session = null)
    {
        $security = Services::security();
        $token    = $security->getHash();
        $data[$security->getTokenName()] = $token;

        $test = $this;
        if ($session !== null) {
            $test = $test->withSession($session);
        }

        return $test->withHeaders([
            'Cookie' => $security->getCookieName() . '=' . $token,
        ])->post($path, $data);
    }
}
