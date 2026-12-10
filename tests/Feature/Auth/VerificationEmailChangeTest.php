<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationEmailChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_notice_shows_the_address_the_link_was_sent_to(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'salah.ketik@example.com']);

        $this->actingAs($user)->get(route('verification.notice'))->assertOk()
            ->assertSee('salah.ketik@example.com')
            ->assertSee('Bukan email kamu?')
            ->assertSee(route('verification.email.update'), false);
    }

    public function test_an_unverified_user_can_fix_the_address_and_gets_a_new_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'salah.ketik@example.com']);

        $this->actingAs($user)->patch(route('verification.email.update'), ['email' => ' Benar@Example.com '])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-email-changed');

        $this->assertSame('benar@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    public function test_the_new_address_must_be_valid_and_unused(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'dipakai@example.com']);
        $user = User::factory()->unverified()->create(['email' => 'lama@example.com']);

        $this->actingAs($user)->patch(route('verification.email.update'), ['email' => 'dipakai@example.com'])->assertSessionHasErrors('email');
        $this->actingAs($user)->patch(route('verification.email.update'), ['email' => 'bukan-email'])->assertSessionHasErrors('email');

        $this->assertSame('lama@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_a_verified_user_cannot_use_it(): void
    {
        $user = User::factory()->create(['email' => 'aman@example.com']);

        $this->actingAs($user)->patch(route('verification.email.update'), ['email' => 'lain@example.com'])->assertRedirect();
        $this->assertSame('aman@example.com', $user->fresh()->email);
    }
}
