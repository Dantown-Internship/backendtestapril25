<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreUserRequest extends ApiRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Shared by POST /api/register and POST /api/users (both admin-only).
     * `company_id` is intentionally absent — it is always derived from the
     * authenticated admin, never accepted from client input.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->withoutTrashed()],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', Rule::enum(Role::class)],
        ];
    }
}
