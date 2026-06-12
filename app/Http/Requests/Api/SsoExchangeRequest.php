<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SsoExchangeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $expected = (string) config('services.sso.shared_secret');
        $provided = (string) $this->header('X-SSO-Secret');

        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', 'in:employee,admin'],
        ];
    }
}
