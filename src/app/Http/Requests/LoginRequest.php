<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class LoginRequest extends ApiRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'email:rfc', 'max:50'],
            'password' => ['bail', 'required', 'string', 'min:8'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => '「Eメール」は入力必須です。',
            'email.email' => '「Eメール」が正しい形式ではありません。',
            'email.max' => '「Eメール」は50文字以内で入力してください。',
            'password.required' => '「パスワード」は入力必須です。',
            'password.min' => '「パスワード」は8文字以上の入力が必要です。',
        ];
    }
}
