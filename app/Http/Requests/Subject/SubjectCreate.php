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

        $this->getInputSource()->replace($input);

        return parent::getValidatorInstance();
    }
}
