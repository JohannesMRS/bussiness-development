<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerificationMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_verification_email_is_a_klaso_email_in_indonesian_without_images(): void
    {
        config(['app.name' => 'KLASO']);
        $user = User::factory()->unverified()->create(['name' => 'Raka']);

        $mail = (new VerifyEmail)->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Verifikasi email akun KLASO kamu', $mail->subject);
        $this->assertStringContainsString('Halo Raka', $html);
        $this->assertStringContainsString('Verifikasi email', $html);
        $this->assertStringContainsString('/verify-email/'.$user->id.'/', $html);
        $this->assertStringContainsString('60 menit', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('Please click the button', $html);
        $this->assertStringNotContainsString('having trouble', $html);
        $this->assertStringNotContainsString('All rights reserved', $html);
        $this->assertStringContainsString('Tombol tidak bisa diklik?', $html);
    }
}
