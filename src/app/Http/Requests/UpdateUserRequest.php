<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTO\UpdateUserData;
use Illuminate\Validation\Rule;

final class UpdateUserRequest extends ApiRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'authority' => ['bail', 'nullable', 'integer', Rule::in([0, 1, 2])],
            'name' => ['bail', 'required', 'string', 'max:20'],
            'email' => ['bail', 'required', 'email:rfc', 'max:50'],
            'password' => ['bail', 'nullable', 'string', 'ascii', 'min:8'],
            'imageFile' => ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'needsImageDelete' => ['nullable', 'integer', Rule::in([0, 1])],
            'organizationId' => ['bail', 'nullable', 'integer'],
            'adminFlag' => ['bail', 'nullable', 'integer', Rule::in([0, 1])],
            'mailDeliveryPermit' => ['bail', 'nullable', 'integer', Rule::in([0, 1])],
            'userGroupIdList' => ['array'],
            'userGroupIdList.*' => ['integer'],
            'defaultPublicGroupIdList' => ['array'],
            'defaultPublicGroupIdList.*' => ['integer'],
            'myPageFlag' => ['nullable', 'integer', Rule::in([0, 1])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return (new CreateUserRequest)->messages();
    }

    public function toDto(): UpdateUserData
    {
        return new UpdateUserData(
            authority: $this->filled('authority') ? $this->valueInt('authority') : null,
            name: $this->valueString('name'),
            email: $this->valueString('email'),
            password: $this->filled('password') ? $this->valueString('password') : null,
            image: $this->file('imageFile'),
            deleteImage: $this->filled('needsImageDelete') && $this->valueInt('needsImageDelete') === 1,
            organizationId: $this->filled('organizationId') ? $this->valueInt('organizationId') : null,
            adminFlag: $this->filled('adminFlag') ? $this->valueInt('adminFlag') : null,
            mailDeliveryPermit: $this->filled('mailDeliveryPermit') ? $this->valueInt('mailDeliveryPermit') : null,
            userGroupIds: $this->valueIntList('userGroupIdList'),
            defaultPublicGroupIds: $this->valueIntList('defaultPublicGroupIdList'),
            myPage: $this->filled('myPageFlag') && $this->valueInt('myPageFlag') === 1,
        );
    }
}
