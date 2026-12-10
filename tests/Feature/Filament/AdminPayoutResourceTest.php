<?php

namespace Tests\Feature\Filament;

use App\Enums\LedgerEntryType;
use App\Enums\PayoutStatus;
use App\Filament\Admin\Resources\Payouts\Pages\ManagePayouts;
use App\Models\Payout;
use App\Models\SellerLedgerEntry;
use App\Models\User;
use App\Services\Payout\SellerLedger;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPayoutResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $seller;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
        $this->seller = User::factory()->seller()->create();
        $this->actingAs($this->admin);
        Filament::setCurrentPanel('admin');
        SellerLedgerEntry::factory()->create(['seller_id' => $this->seller->id, 'type' => LedgerEntryType::Credit, 'amount' => 300000, 'balance_after' => 300000]);
    }

    private function requested(int $amount): Payout
    {
        return Payout::factory()->create(['seller_id' => $this->seller->id, 'amount' => $amount, 'status' => PayoutStatus::Requested]);
    }

    public function test_admin_marks_a_payout_paid_with_proof_and_the_ledger_is_debited_once(): void
    {
        $payout = $this->requested(200000);

        Livewire::test(ManagePayouts::class)
            ->callAction(TestAction::make('pay')->table($payout), ['proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertHasNoFormErrors();

        $payout->refresh();
        $this->assertSame([PayoutStatus::Paid, $this->admin->id], [$payout->status, $payout->processed_by]);
        Storage::disk('local')->assertExists($payout->proof_path);
        $this->assertSame(100000, app(SellerLedger::class)->balance($this->seller));
        $this->assertSame(1, SellerLedgerEntry::where('type', LedgerEntryType::Debit)->count());
    }

    public function test_rejecting_needs_a_reason_and_frees_the_balance(): void
    {
        $payout = $this->requested(300000);

        Livewire::test(ManagePayouts::class)
            ->callAction(TestAction::make('reject')->table($payout), ['note' => ''])
            ->assertHasFormErrors(['note' => 'required']);
        Livewire::test(ManagePayouts::class)
            ->callAction(TestAction::make('reject')->table($payout), ['note' => 'Nama rekening tidak sesuai']);

        $this->assertSame(PayoutStatus::Rejected, $payout->fresh()->status);
        $this->assertSame(300000, app(SellerLedger::class)->available($this->seller));
    }

    public function test_the_list_defaults_to_requested_payouts(): void
    {
        $open = $this->requested(100000);
        $done = Payout::factory()->create(['seller_id' => $this->seller->id, 'status' => PayoutStatus::Paid]);

        Livewire::test(ManagePayouts::class)->assertCanSeeTableRecords([$open])->assertCanNotSeeTableRecords([$done]);
    }
}
