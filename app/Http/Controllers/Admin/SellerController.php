<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSellerRequest;
use App\Http\Requests\UpdateSellerRequest;
use App\Models\User;
use App\Notifications\SellerApplicationDecided;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function index(): View
    {
        $pending = User::sellers()->where('seller_status', User::SELLER_PENDING)->orderBy('created_at')->get();
        $sellers = User::sellers()->where('seller_status', '!=', User::SELLER_PENDING)->orderBy('name')->paginate(15);

        return view('admin.seller.index', compact('pending', 'sellers'));
    }

    public function create(): View
    {
        return view('admin.seller.create');
    }

    public function store(StoreSellerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $seller = new User(collect($validated)->except('password')->all());
        $seller->password = $validated['password'];
        $seller->role = User::ROLE_SELLER;
        $seller->seller_status = User::SELLER_APPROVED;
        $seller->seller_reviewed_at = now();
        $seller->is_active = true;
        $seller->email_verified_at = now();
        $seller->save();

        return redirect()->route('admin.seller.index')->with('success', 'Akun seller berhasil dibuat.');
    }

    public function edit(User $seller): View
    {
        $this->ensureSeller($seller);

        return view('admin.seller.edit', [
            'seller' => $seller,
        ]);
    }

    public function update(UpdateSellerRequest $request, User $seller): RedirectResponse
    {
        $this->ensureSeller($seller);
        $seller->fill($request->validated());
        $seller->save();

        return redirect()->route('admin.seller.index')->with('success', 'Data seller berhasil diperbarui.');
    }

    public function approve(User $seller): RedirectResponse
    {
        $this->ensureSeller($seller);
        $seller->forceFill([
            'seller_status' => User::SELLER_APPROVED,
            'seller_reviewed_at' => now(),
            'seller_rejection_reason' => null,
        ])->save();
        $seller->notify(new SellerApplicationDecided(approved: true));

        return back()->with('success', 'Seller disetujui. Pemberitahuan dikirim ke emailnya.');
    }

    public function reject(Request $request, User $seller): RedirectResponse
    {
        $this->ensureSeller($seller);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $seller->forceFill([
            'seller_status' => User::SELLER_REJECTED,
            'seller_reviewed_at' => now(),
            'seller_rejection_reason' => $validated['reason'],
        ])->save();
        $seller->notify(new SellerApplicationDecided(approved: false, reason: $validated['reason']));

        return back()->with('success', 'Pendaftaran seller ditolak. Alasan dikirim ke emailnya.');
    }

    public function toggleActive(User $seller): RedirectResponse
    {
        $this->ensureSeller($seller);
        $seller->is_active = ! $seller->is_active;
        $seller->save();

        return back()->with('success', $seller->is_active ? 'Akun seller diaktifkan.' : 'Akun seller dinonaktifkan.');
    }

    public function resetPassword(Request $request, User $seller): RedirectResponse
    {
        $this->ensureSeller($seller);
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $seller->password = $validated['password'];
        $seller->save();

        return back()->with('success', 'Password seller berhasil direset.');
    }

    private function ensureSeller(User $seller): void
    {
        abort_unless($seller->role === User::ROLE_SELLER, 404);
    }
}
