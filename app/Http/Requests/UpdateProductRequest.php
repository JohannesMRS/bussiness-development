<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends StoreProductRequest
{
    /**
     * Sellers may only edit their own products. This runs before validation so a foreign product never leaks validation details.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->role === User::ROLE_ADMIN
            || ($user?->role === User::ROLE_SELLER && $this->product()->user_id === $user->id);
    }

    /**
     * Match the existing convention: another seller's product looks like it does not exist.
     */
    protected function failedAuthorization(): void
    {
        abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $productId = $this->product()->id;

        return [
            ...$this->productRules(),
            'images' => ['nullable', 'array', 'max:'.Product::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => [
                'integer',
                Rule::exists('product_images', 'id')->where(fn (Builder $query) => $query->where('product_id', $productId)),
            ],
            'variants.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where(fn (Builder $query) => $query->where('product_id', $productId)),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->request->remove('seller_id');
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            ...parent::after(),
            function (Validator $validator): void {
                $removed = collect($this->input('remove_images', []))->map(fn (mixed $id): int => (int) $id)->unique();
                $remaining = $this->product()->images()->whereNotIn('id', $removed)->count();
                $total = $remaining + count($this->file('images', []));

                if ($total < 1 || $total > Product::MAX_IMAGES) {
                    $validator->errors()->add('images', 'Produk harus memiliki 1 sampai '.Product::MAX_IMAGES.' foto.');
                }
            },
        ];
    }

    /**
     * @return list<int>
     */
    public function removedImageIds(): array
    {
        return array_map('intval', $this->validated('remove_images') ?? []);
    }

    private function product(): Product
    {
        return $this->route('product');
    }
}
