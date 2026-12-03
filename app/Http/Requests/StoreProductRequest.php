<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\Product;
use App\Models\SizeChart;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [User::ROLE_ADMIN, User::ROLE_SELLER], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seller_id' => [
                Rule::requiredIf($this->user()?->role === User::ROLE_ADMIN),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn (Builder $query) => $query
                    ->where('role', User::ROLE_SELLER)
                    ->where('is_active', true)),
            ],
            ...$this->productRules(),
            'images' => ['required', 'array', 'min:1', 'max:'.Product::MAX_IMAGES],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'variants.*.id' => ['prohibited'],
        ];
    }

    /**
     * Rules shared by create and update.
     *
     * @return array<string, mixed>
     */
    protected function productRules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'gender' => ['required', Rule::enum(Gender::class)],
            'title' => ['required', 'string', 'max:255'],
            'short_description' => ['required', 'string', 'max:1000'],
            'full_description' => ['required', 'string', 'max:20000'],
            'material' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'compare_at_price' => ['nullable', 'integer', 'gt:price', 'max:1000000000'],
            'weight_grams' => ['required', 'integer', 'min:1', 'max:30000'],
            'variants' => ['required', 'array', 'min:1', 'max:60'],
            'variants.*.size' => ['required', 'string', 'max:20'],
            'variants.*.color' => ['required', 'string', 'max:40'],
            'variants.*.color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants.*.price_override' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'size_chart' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * The seller field only matters to admins; sellers always create for themselves.
     */
    protected function prepareForValidation(): void
    {
        if ($this->user()?->role !== User::ROLE_ADMIN) {
            $this->request->remove('seller_id');
        }
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $combinations = collect($this->input('variants', []))
                    ->filter(fn (mixed $row): bool => is_array($row))
                    ->map(fn (array $row): string => mb_strtolower(trim((string) ($row['size'] ?? ''))).'|'.mb_strtolower(trim((string) ($row['color'] ?? ''))));

                if ($combinations->count() !== $combinations->unique()->count()) {
                    $validator->errors()->add('variants', 'Kombinasi ukuran dan warna tidak boleh dobel.');
                }
            },
            function (Validator $validator): void {
                $text = $this->input('size_chart');

                if (! is_string($text) || trim($text) === '') {
                    return;
                }

                $chart = SizeChart::parseText($text);
                $columns = $chart === null ? 0 : count($chart['headers']);
                $isRectangular = $chart !== null
                    && collect($chart['rows'])->every(fn (array $row): bool => count($row) === $columns);

                if (! $isRectangular) {
                    $validator->errors()->add('size_chart', 'Size chart harus berisi baris judul dan minimal satu baris data, dengan jumlah kolom yang sama di setiap baris.');
                }
            },
        ];
    }

    /**
     * Product attributes ready for the model, without images, variants or size chart.
     *
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        return $this->safe()->only([
            'category_id',
            'brand_id',
            'gender',
            'title',
            'short_description',
            'full_description',
            'material',
            'price',
            'compare_at_price',
            'weight_grams',
        ]);
    }

    /**
     * @return list<array{id?: int|null, size: string, color: string, color_hex?: string|null, stock: int, price_override?: int|null}>
     */
    public function variantRows(): array
    {
        return array_values($this->validated('variants'));
    }
}
