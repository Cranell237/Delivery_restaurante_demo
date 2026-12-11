<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Login de la API. Como no hay subdominio, el cliente dice a qué restaurante
 * entra (el mismo email puede existir en dos restaurantes, SUP-02).
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /**
             * Slug del restaurante (su subdominio).
             *
             * @example pizzeria
             */
            'restaurant' => ['required', 'string', 'max:63'],
            /** @example cliente@pizzeria.test */
            'email' => ['required', 'string', 'email', 'max:255'],
            /** @example password */
            'password' => ['required', 'string', 'max:255'],
            /**
             * Nombre del dispositivo, para identificar el token.
             *
             * @example postman
             */
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'restaurant' => __('restaurante'),
            'device_name' => __('dispositivo'),
        ];
    }
}
