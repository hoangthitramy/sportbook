<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile(): void
    {
        $token = User::factory()->create()->createToken('t')->plainTextToken;

        $this->withToken($token)->patchJson('/api/auth/me', ['name' => 'Nguyễn Văn B', 'phone' => '0912 345 678'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nguyễn Văn B')
            ->assertJsonPath('user.phone', '0912 345 678');

        $this->withToken($token)->patchJson('/api/auth/me', ['phone' => 'abc'])->assertUnprocessable();
    }

    public function test_change_password_requires_current_and_revokes_other_sessions(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $current = $user->createToken('current')->plainTextToken;
        $user->createToken('other-device');

        $this->withToken($current)->putJson('/api/auth/password', [
            'current_password' => 'wrong', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertUnprocessable();

        $this->withToken($current)->putJson('/api/auth/password', [
            'current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_web_app_and_unknown_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('SportBook');
        $this->get('/payment/vnpay-return?vnp_TxnRef=x')->assertOk();
        $this->get('/khong-ton-tai')->assertNotFound()->assertSee('SportBook');
    }
}
