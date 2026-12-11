<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Railway terminates HTTPS at its proxy; Laravel must honour X-Forwarded-Proto or it builds http:// asset and redirect URLs. */
class TrustProxiesTest extends TestCase
{
    public function test_forwarded_https_produces_https_urls(): void
    {
        Route::get('/_proxy-probe', fn () => url('/'));

        $this->get('/_proxy-probe', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => '10.0.0.1'])
            ->assertOk()
            ->assertSee('https://', false);
    }
}
