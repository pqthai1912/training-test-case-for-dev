<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTO\CreateUserData;
use Illuminate\Validation\Rule;

final class CreateUserRequest extends ApiRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'authority' => ['bail', 'required', 'integer', Rule::in([0, 1, 2])],
            'name' => ['bail', 'required', 'string', 'max:20'],
            'email' => ['bail', 'required', 'email:rfc', 'max:50'],
            'password' => ['bail', 'required', 'string', 'ascii', 'min:8'],
            'imageFile' => ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'organizationId' => ['bail', 'required', 'integer'],
            'adminFlag' => ['bail', 'nullable', 'integer', Rule::in([0, 1])],
            'mailDeliveryPermit' => ['bail', 'nullable', 'integer', Rule::in([0, 1])],
            'userGroupIdList' => ['array'],
            'userGroupIdList.*' => ['integer'],
            'defaultPublicGroupIdList' => ['array'],
            'defaultPublicGroupIdList.*' => ['integer'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => '「:attribute」は入力必須です。',
            'name.max' => '「氏名」は20文字以内で入力してください。',
            'email.email' => '「E-mail」が正しい形式ではありません。',
            'email.max' => '「E-mail」は50文字以内で入力してください。',
            'password.ascii' => '「パスワード」は半角英数字、記号で入力してください。',
            'password.min' => '「パスワード」は8文字以上の入力が必要です。',
            'imageFile.mimes' => '画像の形式が正しくありません。png, jpeg, jpgをアップロードしてください。',
            'imageFile.max' => '画像アップロードサイズの上限(2MB)を超えています。',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['authority' => '権限', 'name' => '氏名', 'email' => 'E-mail', 'password' => 'パスワード', 'organizationId' => '所属'];
    }

    public function toDto(): CreateUserData
    {
        return new CreateUserData(
            authority: $this->valueInt('authority'),
            name: $this->valueString('name'),
            email: $this->valueString('email'),
            password: $this->valueString('password'),
            image: $this->file('imageFile'),
            organizationId: $this->valueInt('organizationId'),
            adminFlag: $this->filled('adminFlag') ? $this->valueInt('adminFlag') : 0,
            mailDeliveryPermit: $this->filled('mailDeliveryPermit') ? $this->valueInt('mailDeliveryPermit') : 1,
            userGroupIds: $this->valueIntList('userGroupIdList'),
            defaultPublicGroupIds: $this->valueIntList('defaultPublicGroupIdList'),
        );
    }
}
