<?php

namespace App\Http\Requests\Subject;

use App\Helpers\Qs;
use Illuminate\Foundation\Http\FormRequest;

class SubjectCreate extends FormRequest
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
            'name' => 'required|string|min:3',
            'my_class_id' => 'required_without:my_class_ids|nullable|exists:my_classes,id',
            'my_class_ids' => 'required_without:my_class_id|array|min:1',
            'my_class_ids.*' => 'exists:my_classes,id',
            'teacher_id' => 'nullable|exists:users,id',
            'slug' => 'nullable|string|min:2|max:20',
            'has_theory' => 'sometimes|boolean',
            'has_practical' => 'sometimes|boolean',
            'use_internal_final' => 'sometimes|boolean',
            'credit_hour' => 'nullable|numeric|min:0.5|max:20',
            'theory_internal_max' => 'nullable|numeric|min:0|max:500',
            'theory_internal_pass' => 'nullable|numeric|min:0|max:500',
            'theory_final_max' => 'nullable|numeric|min:0|max:500',
            'theory_final_pass' => 'nullable|numeric|min:0|max:500',
            'practical_internal_max' => 'nullable|numeric|min:0|max:500',
            'practical_internal_pass' => 'nullable|numeric|min:0|max:500',
            'practical_final_max' => 'nullable|numeric|min:0|max:500',
            'practical_final_pass' => 'nullable|numeric|min:0|max:500',
            'theory_max' => 'nullable|numeric|min:0|max:1000',
            'theory_pass' => 'nullable|numeric|min:0|max:1000',
            'practical_max' => 'nullable|numeric|min:0|max:1000',
            'practical_pass' => 'nullable|numeric|min:0|max:1000',
        ];
    }

    public function attributes()
    {
        return  [
            'my_class_id' => 'Class',
            'my_class_ids' => 'Classes',
            'teacher_id' => 'Teacher',
            'slug' => 'Short Name',
        ];
    }

    protected function getValidatorInstance()
    {
        $input = $this->all();

        if (!empty($input['teacher_id'])) {
            $decoded = Qs::decodeHash($input['teacher_id']);
            $input['teacher_id'] = $decoded !== ''
                ? (int) $decoded
                : (is_numeric($input['teacher_id']) ? (int) $input['teacher_id'] : null);
        } else {
            $input['teacher_id'] = null;
        }

        if (array_key_exists('has_theory', $input)) {
            $input['has_theory'] = filter_var($input['has_theory'], FILTER_VALIDATE_BOOLEAN);
        }
        $input['has_practical'] = filter_var($input['has_practical'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (array_key_exists('use_internal_final', $input)) {
            $input['use_internal_final'] = filter_var($input['use_internal_final'], FILTER_VALIDATE_BOOLEAN);
        }

        $this->getInputSource()->replace($input);

        return parent::getValidatorInstance();
    }
}
