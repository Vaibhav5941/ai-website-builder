<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\FeatureTestCase;

class AuthTest extends FeatureTestCase
{
    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Your Business. Your Story. Your Website.');
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_register_logout_and_login(): void
    {
        $this->post(route('register.store'), ['name' => 'Asha', 'email' => 'Asha@Example.com',
            'password' => 'long-password-1', 'password_confirmation' => 'long-password-1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertOk()->assertSee('No websites yet');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => 'asha@example.com', 'password' => 'long-password-1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_weak_password_is_rejected(): void
    {
        $this->post(route('register.store'), ['name' => 'A', 'email' => 'a@example.com', 'password' => 'short',
            'password_confirmation' => 'short'])->assertSessionHasErrors('password');
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password-for-tests'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_cannot_open_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
