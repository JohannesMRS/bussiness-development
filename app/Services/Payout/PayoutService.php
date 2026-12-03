<?php

namespace App\Services\Payout;

use App\Enums\PayoutStatus;
use App\Models\Payout;
use App\Models\User;
use App\Notifications\PayoutProcessed;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Seller withdrawals: the seller requests, the admin transfers by hand and uploads proof, or rejects.
 */
class PayoutService
{
    public const PROOF_DISK = 'local';

    public function __construct(private SellerLedger $ledger) {}

    /**
     * @param  array{amount: int, bank_name: string, account_name: string, account_number: string}  $data
     *
     * @throws ValidationException when the amount is below the minimum or above the available balance
     */
    public function request(User $seller, array $data): Payout
    {
        return DB::transaction(function () use ($seller, $data): Payout {
            // Locked so two requests at once cannot both spend the same balance.
            $locked = $this->ledger->lockSeller($seller->id);
            $available = $this->ledger->available($locked);
            $minimum = (int) config('marketplace.min_payout');

            if ($data['amount'] < $minimum) {
                throw ValidationException::withMessages(['amount' => 'Minimal pencairan Rp '.number_format($minimum, 0, ',', '.').'.']);
            }

            if ($data['amount'] > $available) {
                throw ValidationException::withMessages(['amount' => 'Saldo yang bisa dicairkan hanya Rp '.number_format($available, 0, ',', '.').'.']);
            }

            $payout = new Payout($data);
            $payout->seller_id = $locked->id;
            $payout->status = PayoutStatus::Requested;
            $payout->save();

            return $payout;
        });
    }

    /**
     * @throws ValidationException when the payout is no longer waiting
     */
    public function markPaid(Payout $payout, User $admin, UploadedFile $proof, ?string $note = null): Payout
    {
        $path = $proof->store('payout-proofs', self::PROOF_DISK);

        try {
            return DB::transaction(function () use ($payout, $admin, $path, $note): Payout {
                $locked = $this->lockRequested($payout);
                $locked->status = PayoutStatus::Paid;
                $locked->proof_path = $path;
                $locked->processed_by = $admin->id;
                $locked->processed_at = now();
                $locked->note = $note;
                $locked->save();

                $this->ledger->debitPayout($locked);
                $locked->seller->notify(new PayoutProcessed($locked));

                return $locked;
            });
        } catch (Throwable $exception) {
            Storage::disk(self::PROOF_DISK)->delete($path);

            throw $exception;
        }
    }

    /**
     * @throws ValidationException when the payout is no longer waiting
     */
    public function reject(Payout $payout, User $admin, string $note): Payout
    {
        return DB::transaction(function () use ($payout, $admin, $note): Payout {
            $locked = $this->lockRequested($payout);
            $locked->status = PayoutStatus::Rejected;
            $locked->processed_by = $admin->id;
            $locked->processed_at = now();
            $locked->note = $note;
            $locked->save();
            $locked->seller->notify(new PayoutProcessed($locked));

            return $locked;
        });
    }

    private function lockRequested(Payout $payout): Payout
    {
        $locked = Payout::whereKey($payout->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== PayoutStatus::Requested) {
            throw ValidationException::withMessages(['payout' => 'Pencairan ini sudah diproses ('.$locked->status->label().').']);
        }

        return $locked;
    }
}
