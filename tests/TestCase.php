<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use DatabaseMigrations;

    public const TEST_DATABASE = 'futsal_booking_test';

    public function createApplication(): Application
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'mysql' || $database !== self::TEST_DATABASE) {
            throw new RuntimeException(
                'Refusing to run tests outside the '.self::TEST_DATABASE.' MySQL database.'
            );
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function apiLogin(string $email): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'Password123!',
        ]);

        $response->assertOk();
        $token = $response->json('data.token');
        $this->assertIsString($token);

        return $token;
    }

    /**
     * @return array<string, string>
     */
    protected function bearer(string $token): array
    {
        return [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
    }

    protected function owner(): User
    {
        return User::query()->findOrFail(2);
    }

    protected function ownerTwo(): User
    {
        return User::query()->findOrFail(3);
    }

    protected function customer(): User
    {
        return User::query()->findOrFail(4);
    }
}
