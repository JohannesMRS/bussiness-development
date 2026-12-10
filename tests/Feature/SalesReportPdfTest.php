<?php

namespace Tests\Feature;

use App\Filament\Admin\Widgets\TopProducts;
use App\Models\User;
use App\Services\Report\SalesReport;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SalesReportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_downloads_a_pdf_of_their_own_sales(): void
    {
        $seller = User::factory()->seller()->create(['bussiness_name' => 'Toko Uji PDF']);

        $response = $this->actingAs($seller)->get(route('seller.report.pdf'));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('laporan-penjualan', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_downloads_a_pdf_of_the_platform_sales(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.report.pdf'));

        $response->assertOk();
        $this->assertStringStartsWith('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_the_report_view_shows_the_figures_and_the_store_name(): void
    {
        $seller = User::factory()->seller()->create(['bussiness_name' => 'Toko Uji PDF']);

        $html = view('reports.sales', [
            'title' => 'Toko Uji PDF',
            'days' => 30,
            'generatedAt' => now(),
            'summary' => ['Pendapatan selesai' => 1500000],
            'orderCounts' => ['completed' => 3],
            'report' => app(SalesReport::class)->seller($seller),
        ])->render();

        $this->assertStringContainsString('Laporan penjualan', $html);
        $this->assertStringContainsString('Toko Uji PDF', $html);
        $this->assertStringContainsString('30 hari terakhir', $html);
        $this->assertStringContainsString('Rp 1.500.000', $html);
        $this->assertStringContainsString('Produk terlaris', $html);
    }

    public function test_dashboards_link_to_their_pdf(): void
    {
        $this->actingAs(User::factory()->seller()->create());
        Filament::setCurrentPanel('seller');
        Livewire::test(\App\Filament\Seller\Widgets\TopProducts::class)->assertSee(route('seller.report.pdf'), false);
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel('admin');
        Livewire::test(TopProducts::class)->assertSee(route('admin.report.pdf'), false);
    }

    public function test_reports_are_limited_to_the_matching_role(): void
    {
        $this->get(route('seller.report.pdf'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->customer()->create())->get(route('seller.report.pdf'))->assertForbidden();
        $this->actingAs(User::factory()->seller()->create())->get(route('admin.report.pdf'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('seller.report.pdf'))->assertForbidden();
    }
}
