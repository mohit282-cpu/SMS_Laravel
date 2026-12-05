<?php

namespace App\Http\Requests\MyClass;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassUpdate extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $classId = $this->route('class') ?? $this->route('id');

        return [
            'name' => 'required|string|min:3',
            'code' => ['nullable', 'string', 'max:20', Rule::unique('my_classes', 'code')->ignore($classId)],
        ];
    }
}
