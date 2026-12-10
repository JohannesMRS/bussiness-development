<?php

namespace Tests\Feature\Filament;

use App\Filament\Admin\Pages\Settings;
use App\Filament\Admin\Widgets\DailySalesChart;
use App\Filament\Admin\Widgets\PlatformStats;
use App\Filament\Admin\Widgets\TopProducts;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
    }

    public function test_the_dashboard_shows_platform_stats_the_chart_and_the_pdf_link(): void
    {
        User::factory()->seller()->pendingSeller()->create();

        $this->get('/admin')->assertOk();
        Livewire::test(PlatformStats::class)->assertSee('GMV (checkout lunas)')->assertSee('Seller menunggu persetujuan');
        Livewire::test(DailySalesChart::class)->assertSee('Penjualan 30 hari terakhir');
        Livewire::test(TopProducts::class)->assertSee(route('admin.report.pdf'), false);
    }

    public function test_the_navigation_lists_every_admin_area(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee('Seller')->assertSee('Produk')->assertSee('Pesanan')->assertSee('Pencairan')
            ->assertSee('Voucher')->assertSee('Ulasan')->assertSee('Jejak Pembayaran')->assertSee('Pengaturan');
    }

    public function test_admin_changes_the_commission_for_new_orders_only(): void
    {
        Livewire::test(Settings::class)->fillForm(['commission_percent' => '60'])->call('save')->assertHasFormErrors(['commission_percent']);
        Livewire::test(Settings::class)->fillForm(['commission_percent' => '7.5'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(750, Setting::commissionBp());
        Livewire::test(Settings::class)->assertFormSet(['commission_percent' => 7.5]);
    }
}
