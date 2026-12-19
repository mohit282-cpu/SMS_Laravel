<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Helpers\Qs;
use App\Http\Controllers\Controller;
use App\Http\Requests\SettingUpdate;
use App\Repositories\MyClassRepo;
use App\Repositories\SettingRepo;

class SettingController extends Controller
{
    protected $setting, $my_class;

    public function __construct(SettingRepo $setting, MyClassRepo $my_class)
    {
        $this->setting = $setting;
        $this->my_class = $my_class;
    }

    public function index()
    {
         $s = $this->setting->all();
         $d['class_types'] = $this->my_class->getTypes();
         $d['s'] = $s->flatMap(function($s){
            return [$s->type => $s->description];
        });
        return view('pages.super_admin.settings', $d);
    }

    public function update(SettingUpdate $req)
    {
        $allowedKeys = [
            'system_name',
            'current_session',
            'system_title',
            'phone',
            'system_email',
            'alt_email',
            'email_host',
            'email_pass',
            'address',
            'term_ends',
            'term_begins',
            'lock_exam',
            'calendar_display',
        ];

        $classTypeCodes = $this->my_class->getTypes()->pluck('code')->map(function ($code) {
            return 'next_term_fees_' . strtolower((string) $code);
        })->all();

        $allowedKeys = array_merge($allowedKeys, $classTypeCodes);

        $sets = $req->only($allowedKeys);
        $sets['lock_exam'] = (isset($sets['lock_exam']) && (int) $sets['lock_exam'] === 1) ? 1 : 0;

        foreach ($sets as $key => $value) {
            $this->setting->update($key, $value);
        }

        if($req->hasFile('logo')) {
            $logo = $req->file('logo');
            $f = Qs::getFileMetaData($logo);
            $f['name'] = 'logo.' . $f['ext'];
            $f['path'] = $logo->storeAs(Qs::getPublicUploadPath(), $f['name']);
            $logo_path = 'storage/' . $f['path'];
            $this->setting->update('logo', $logo_path);
            $this->setting->update('landing_logo', $logo_path);
            $sets['logo'] = $logo_path;
        }

        app(\App\Services\AuditLogService::class)->log(
            'settings.update',
            'administration',
            'Updated school and system configuration settings.',
            null,
            [],
            $sets,
            'success'
        );

        return back()->with('flash_success', __('msg.update_ok'));

    }
}
