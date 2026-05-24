<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\SeedsRolesAndPermissions;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_account_locks_after_max_login_attempts(): void
    {
        $user = User::factory()->create([
            'username' => 'lockme',
            'email'    => 'lockme@example.com',
            'password' => Hash::make('CorrectPassword!'),
            'password_changed_at' => now(),
        ]);

        $max = User::MAX_LOGIN_ATTEMPTS;

        // Test del modelo directamente — el throttle/limiter de HTTP es difícil de
        // probar en aislamiento porque el RateLimiter usa cache compartido. Validamos
        // que la lógica del modelo bloquea al alcanzar MAX_LOGIN_ATTEMPTS.
        for ($i = 0; $i < $max; $i++) {
            $user->incrementLoginAttempts();
        }

        $user->refresh();
        $this->assertTrue($user->isLocked(), 'La cuenta debió bloquearse al alcanzar MAX_LOGIN_ATTEMPTS.');
        $this->assertSame($max, (int) $user->failed_login_attempts);
        $this->assertGreaterThan(0, $user->lockRemainingMinutes());
    }

    public function test_reset_login_attempts_clears_counter_and_lock(): void
    {
        $user = User::factory()->create([
            'username' => 'resetme',
            'email'    => 'resetme@example.com',
            'password' => Hash::make('CorrectPassword!'),
            'password_changed_at' => now(),
            'failed_login_attempts' => 4,
            'locked_until'          => now()->addMinutes(5),
        ]);

        $user->resetLoginAttempts();

        $user->refresh();
        $this->assertSame(0, (int) $user->failed_login_attempts);
        $this->assertNull($user->locked_until);
        $this->assertFalse($user->isLocked());
    }

    public function test_unlock_method_clears_lock(): void
    {
        $user = User::factory()->create([
            'username' => 'unlockme',
            'email'    => 'unlockme@example.com',
            'password' => Hash::make('x'),
            'password_changed_at' => now(),
            'failed_login_attempts' => 5,
            'locked_until'          => now()->addMinutes(5),
        ]);

        $this->assertTrue($user->isLocked());
        $user->unlock();
        $this->assertFalse($user->fresh()->isLocked());
    }
}
