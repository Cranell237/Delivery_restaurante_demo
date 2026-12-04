<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Registro de restaurante en el dominio central (RF-TEN-02).
 * El email no se valida como único: el restaurante es nuevo, así que
 * su administrador no puede chocar con nadie (unique por tenant).
 */
class RegisterRestaurantRequest extends FormRequest
{
    /**
     * Si falla la validación (por ejemplo desde el landing), se vuelve a
     * la página de registro, que muestra los errores junto al formulario.
     */
    protected $redirectRoute = 'register';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'restaurant_name' => ['required', 'string', 'min:3', 'max:80', 'regex:/[\pL\pN]/u'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return [
            'restaurant_name' => __('nombre del restaurante'),
        ];
    }
}
