<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Exceptions\ApiException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use LogicException;

abstract class ApiRequest extends FormRequest
{
    protected $stopOnFirstFailure = false;

    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): never
    {
        /** @var list<string> $errors */
        $errors = array_values(array_map(
            static fn (array $messages): string => (string) $messages[0],
            $validator->errors()->toArray(),
        ));

        throw new ApiException($errors);
    }

    protected function valueString(string $key): string
    {
        $value = $this->validated($key);
        if (! is_string($value) && ! is_numeric($value)) {
            throw new LogicException("Validated value {$key} is not a string.");
        }

        return (string) $value;
    }

    protected function valueInt(string $key): int
    {
        $value = $this->validated($key);
        if (! is_int($value) && ! is_numeric($value)) {
            throw new LogicException("Validated value {$key} is not an integer.");
        }

        return (int) $value;
    }

    /** @return list<int> */
    protected function valueIntList(string $key): array
    {
        $value = $this->validated($key, []);
        if (! is_array($value)) {
            throw new LogicException("Validated value {$key} is not an array.");
        }

        return array_values(array_map(static function (mixed $item): int {
            if (! is_int($item) && ! is_numeric($item)) {
                throw new LogicException('Validated list item is not an integer.');
            }

            return (int) $item;
        }, $value));
    }
}
