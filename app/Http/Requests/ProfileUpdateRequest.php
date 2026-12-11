<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $number = $this->input('whatsapp_number');

        if (is_string($number)) {
            $this->merge([
                'whatsapp_number' => User::normalizeWhatsappNumber($number),
            ]);
        }
    }

    public function rules(): array
    {
        $isSeller = (bool) $this->user()?->hasStoreApplication();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'whatsapp_number' => [
                Rule::requiredIf($isSeller),
                'nullable',
                'regex:/^628[0-9]{7,11}$/',
            ],
            'bussiness_name' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:255'],
            'bussiness_description' => [Rule::requiredIf($isSeller), 'nullable', 'string', 'max:5000'],
            'avatar_url' => ['nullable', 'url', 'max:255'],
        ] + ($isSeller ? [
            // Shipping origin: chosen from the area search, so id and label always arrive together.
            'origin_destination_id' => ['nullable', 'integer', 'min:1', 'required_with:origin_label'],
            'origin_label' => ['nullable', 'string', 'max:255', 'required_with:origin_destination_id'],
            // Default payout account: all three together or none.
            'payout_bank_name' => ['nullable', 'string', 'max:100', 'required_with:payout_account_name,payout_account_number'],
            'payout_account_name' => ['nullable', 'string', 'max:150', 'required_with:payout_bank_name,payout_account_number'],
            'payout_account_number' => ['nullable', 'string', 'regex:/^[0-9 -]{5,50}$/', 'required_with:payout_bank_name,payout_account_name'],
        ] : []);
    }
}
