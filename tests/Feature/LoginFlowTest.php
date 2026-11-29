<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class LoginFlowTest extends TestCase
{
    public function test_admin_can_login_via_post(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@pos.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_kasir_can_login_via_post(): void
    {
        $response = $this->post('/login', [
            'email' => 'kasir@pos.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/pos');
        $this->assertAuthenticated();
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@pos.com',
            'password' => 'salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_session_cookie_expires_on_browser_close_and_no_remember_token(): void
    {
        $this->assertTrue(config('session.expire_on_close'));

        $response = $this->post('/login', [
            'email' => 'admin@pos.com',
            'password' => 'password',
            'remember' => 'on',
        ]);

        $response->assertRedirect('/');
        // Pastikan tidak ada cookie remember_web yang diterbitkan
        $response->assertCookieMissing(\Illuminate\Support\Facades\Auth::getRecallerName());
    }
}
