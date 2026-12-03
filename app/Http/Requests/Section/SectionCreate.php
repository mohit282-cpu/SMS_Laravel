<?php

namespace App\Http\Requests\Section;

use App\Helpers\Qs;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionCreate extends FormRequest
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
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sections', 'name')->where(function ($query) {
                    return $query->where('my_class_id', $this->input('my_class_id'));
                }),
            ],
            'my_class_id' => 'required|exists:my_classes,id',
            'teacher_id' => 'required|exists:users,id',
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => __('This section name already exists for the selected class.'),
            'teacher_id.required' => __('Please select a class teacher.'),
        ];
    }

    public function attributes()
    {
        return  [
            'my_class_id' => 'Class',
            'teacher_id' => 'Teacher',
        ];
    }

    protected function prepareForValidation()
    {
        $raw = $this->input('teacher_id');
        $teacherId = null;

        if ($raw !== null && $raw !== '') {
            if (ctype_digit((string) $raw)) {
                $teacherId = (int) $raw;
            } else {
                $decoded = Qs::decodeHash($raw);
                if ($decoded !== '' && ctype_digit((string) $decoded)) {
                    $teacherId = (int) $decoded;
                }
            }
        }

        $this->merge(['teacher_id' => $teacherId]);
    }

}
