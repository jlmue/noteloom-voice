<?php

namespace App\Http\Requests\Settings;

use App\Enums\RoleEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRoleUpdateRequest extends FormRequest
{
    /**
     * Nobody changes their own role, so the last superadmin cannot lock everyone out.
     */
    public function authorize(): bool
    {
        return ! $this->user()->is($this->route('user'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::enum(RoleEnum::class)],
        ];
    }

    public function role(): RoleEnum
    {
        return $this->enum('role', RoleEnum::class);
    }
}
