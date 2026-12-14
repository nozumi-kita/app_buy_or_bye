<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexUserRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ];
    }

    public function keyword(): ?string
    {
        return $this->validated('keyword');
    }

    public function role(): ?UserRole
    {
        return $this->enum('role', UserRole::class);
    }

    public function status(): ?string
    {
        return $this->validated('status');
    }
}
