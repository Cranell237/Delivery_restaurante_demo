<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Usuarios del personal (RF-AUT-05): admin, staff o courier del restaurante.
 */
class StaffUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user
            ? $this->user()->can('update', $user)
            : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        $editing = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users')->where('tenant_id', $this->user()->tenant_id)->ignore($editing)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Staff->value, UserRole::Courier->value])],
            'password' => [$editing ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * RN-61: el último admin activo no puede dejar de ser admin.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $editing = $this->route('user');

                if ($editing?->isAdmin() && $this->input('role') !== UserRole::Admin->value
                    && $this->user()->cannot('deactivate', $editing)) {
                    $validator->errors()->add('role', __('Debe quedar al menos un administrador activo.'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'role' => __('rol'),
            'phone' => __('teléfono'),
        ];
    }
}
