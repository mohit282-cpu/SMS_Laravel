<?php

namespace App\Http\Requests\TimeTable;

use Illuminate\Foundation\Http\FormRequest;

class TSRequest extends FormRequest
{

    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $updates = [];
        if ($this->filled('time_from_input')) {
            $ts = strtotime('1970-01-01 ' . $this->input('time_from_input'));
            if ($ts !== false) {
                $updates['hour_from'] = (int) date('g', $ts);
                $updates['min_from'] = date('i', $ts);
                $updates['meridian_from'] = date('A', $ts);
            }
        }
        if ($this->filled('time_to_input')) {
            $ts = strtotime('1970-01-01 ' . $this->input('time_to_input'));
            if ($ts !== false) {
                $updates['hour_to'] = (int) date('g', $ts);
                $updates['min_to'] = date('i', $ts);
                $updates['meridian_to'] = date('A', $ts);
            }
        }
        if (!empty($updates)) {
            $this->merge($updates);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     * @return array
     */
    public function rules()
    {
        return [
            'ttr_id' => 'required|exists:time_table_records,id',
            'hour_from' => 'required|numeric|between:1,12',
            'min_from' => 'required|string|size:2',
            'meridian_from' => 'required|string|size:2',
            'hour_to' => 'required|numeric|between:1,12',
            'min_to' => 'required|string|size:2',
            'meridian_to' => 'required|string|size:2',
        ];
    }

    public function attributes()
    {
        return  [
            'ttr_id' => 'TimeTable Record',
            'hour_from' => 'Start Hour',
            'min_from' => 'Start Minute',
            'meridian_from' => 'Start Meridian',
            'hour_to' => 'End Hour',
            'min_to' => 'End Minute',
            'meridian_to' => 'End Meridian',
        ];
    }

}
