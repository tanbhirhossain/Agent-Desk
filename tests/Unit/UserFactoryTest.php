<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

final class UserFactoryTest extends TestCase
{
    public function test_user_factory_creates_a_verified_user_by_default(): void
    {
        $user = User::factory()->make();

        $this->assertNotEmpty($user->name);
        $this->assertNotEmpty($user->email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_factory_can_create_an_unverified_user(): void
    {
        $user = User::factory()->unverified()->make();

        $this->assertNull($user->email_verified_at);
    }
}
