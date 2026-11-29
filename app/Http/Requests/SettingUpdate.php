<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingUpdate extends FormRequest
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
            'system_name' => 'required|string|min:10',
            'current_session' => 'required|string|max:50',
            'system_title' => 'sometimes|nullable|string|max:50',
            'phone' => 'sometimes|nullable|string|max:40',
            'address' => 'required|string|min:15',
            'system_email' => 'sometimes|nullable|email',
            'term_ends' => 'sometimes|nullable|string|max:40',
            'term_begins' => 'sometimes|nullable|string|max:40',
            'lock_exam' => 'required|in:0,1',
            'calendar_display' => 'sometimes|nullable|in:bs,ad,both',
            'logo' => 'sometimes|nullable|image|mimes:jpeg,gif,png,jpg|max:2048',

        ];
    }

    public function attributes()
    {
        return  [
            'system_name' => 'School Name',
            'system_email' => 'School Email',
            'current_session' => 'Current Session',
        ];
    }

}
