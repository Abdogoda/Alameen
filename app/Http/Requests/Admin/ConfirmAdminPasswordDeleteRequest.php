<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmAdminPasswordDeleteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Shared validation rule requiring the currently authenticated admin password.
     *
     * @return array<int, string>
     */
    public static function passwordRule(): array
    {
        return ['required', 'string', 'current_password:admin'];
    }

    /**
     * Shared attribute labels for admin password confirmation.
     *
     * @return array<string, string>
     */
    public static function passwordAttributes(): array
    {
        return [
            'admin_password' => __('كلمة مرور المشرف'),
        ];
    }

    /**
     * Shared validation messages for admin password confirmation.
     *
     * @return array<string, string>
     */
    public static function passwordMessages(): array
    {
        return [
            'admin_password.required' => __('يرجى إدخال كلمة مرور المشرف لتأكيد عملية الحذف.'),
            'admin_password.current_password' => __('كلمة مرور المشرف غير صحيحة. يرجى التأكد وإعادة المحاولة.'),
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_password' => self::passwordRule(),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return self::passwordAttributes();
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::passwordMessages();
    }
}
