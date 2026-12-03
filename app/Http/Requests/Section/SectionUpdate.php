<?php

namespace App\Http\Requests\Section;

use App\Helpers\Qs;
use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionUpdate extends FormRequest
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
        $sectionId = $this->route('section');
        $section = $sectionId ? Section::find($sectionId) : null;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('sections', 'name')
                    ->ignore($sectionId)
                    ->where(function ($query) use ($section) {
                        if ($section) {
                            $query->where('my_class_id', $section->my_class_id);
                        }
                    }),
            ],
            'teacher_id' => 'sometimes|nullable|exists:users,id',
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => __('This section name already exists for this class.'),
        ];
    }

    public function attributes()
    {
        return  [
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
