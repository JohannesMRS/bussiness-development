<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_logout_is_a_submit_button(): void
    {
        // A link would turn into GET /logout (405) when JavaScript is off.
        $html = $this->actingAs(User::factory()->seller()->create())->get(route('seller.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form method="POST" action="'.preg_quote(route('logout'), '/').'">\s*<input type="hidden" name="_token"[^>]*>\s*<button type="submit"/', $html);
    }

    public function test_sales_chart_has_accessible_svg_and_table_fallback(): void
    {
        $html = $this->actingAs(User::factory()->seller()->create())->get(route('seller.index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<figure[^>]*>.*?<svg[^>]*role="img"[^>]*aria-labelledby="sales-chart-title sales-chart-desc"/s', $html);
        $this->assertMatchesRegularExpression('/<desc id="sales-chart-desc">[^<]*Rp 0[^<]*<\/desc>/', $html);
        $this->assertSame(30, preg_match_all('/<rect\b/', $html));
        // With no sales every day is a 1px "zero" bar, and each bar names its day.
        $this->assertSame(30, preg_match_all('/<rect[^>]*class="fill-border"[^>]*height="1"/', $html));
        $this->assertSame(30, preg_match_all('/<title>[^<]*Rp 0[^<]*<\/title>/', $html));
        $this->assertMatchesRegularExpression('/<details[^>]*>\s*<summary[^>]*>[^<]*Lihat sebagai tabel[^<]*<\/summary>\s*<div[^>]*>\s*<table/s', $html);
    }
}
