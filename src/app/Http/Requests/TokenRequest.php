<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class TokenRequest extends ApiRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['refreshToken' => ['bail', 'required', 'uuid', 'max:50']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'refreshToken.required' => '「リフレッシュトークン」は入力必須です。',
            'refreshToken.uuid' => '「リフレッシュトークン」を正しい形式で入力してください。',
            'refreshToken.max' => '「リフレッシュトークン」は50文字以内で入力してください。',
        ];
    }
}
