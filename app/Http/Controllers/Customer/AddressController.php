<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('customer.addresses.index', [
            'addresses' => $request->user()->addresses()->get(),
        ]);
    }

    public function create(): View
    {
        return view('customer.addresses.form', ['address' => null]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $address = $user->addresses()->make($request->safe()->except('is_default'));
            $address->is_default = $request->boolean('is_default') || ! $user->addresses()->exists();
            $address->save();

            if ($address->is_default) {
                $this->makeOnlyDefault($user, $address);
            }
        });

        return redirect()->to($request->query('next') === 'checkout' ? route('checkout.show') : route('account.addresses.index'))
            ->with('status', 'Alamat disimpan.');
    }

    public function edit(Request $request, int $address): View
    {
        return view('customer.addresses.form', ['address' => $this->find($request, $address)]);
    }

    public function update(AddressRequest $request, int $address): RedirectResponse
    {
        $model = $this->find($request, $address);

        DB::transaction(function () use ($request, $model): void {
            $model->fill($request->safe()->except('is_default'));

            if ($request->boolean('is_default')) {
                $model->is_default = true;
            }

            $model->save();

            if ($model->is_default) {
                $this->makeOnlyDefault($request->user(), $model);
            }
        });

        return redirect()->route('account.addresses.index')->with('status', 'Alamat diperbarui.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $model = $this->find($request, $address);
        $user = $request->user();

        DB::transaction(function () use ($model, $user): void {
            $model->delete();

            if ($model->is_default) {
                $user->addresses()->first()?->forceFill(['is_default' => true])->save();
            }
        });

        return redirect()->route('account.addresses.index')->with('status', 'Alamat dihapus.');
    }

    private function find(Request $request, int $id): Address
    {
        return $request->user()->addresses()->findOrFail($id);
    }

    private function makeOnlyDefault(User $user, Address $address): void
    {
        $user->addresses()->whereKeyNot($address->id)->where('is_default', true)->update(['is_default' => false]);
    }
}
