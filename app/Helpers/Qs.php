<?php

namespace App\Helpers;

use App\Models\Setting;
use App\Models\StudentRecord;
use App\Models\Subject;
use Hashids\Hashids;
use Illuminate\Support\Facades\Auth;

class Qs
{
    public static function displayError($errors)
    {
        foreach ($errors as $err) {
            $data[] = $err;
        }
        return '
                <div class="alert alert-danger alert-styled-left alert-dismissible">
									<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
									<span class="font-weight-semibold">Oops!</span> '.
        implode(' ', $data).'
							    </div>
                ';
    }

    public static function getAppCode()
    {
        return self::getSetting('system_title') ?: 'SMSA';
    }

    public static function getDefaultUserImage()
    {
        return asset('global_assets/images/user.png');
    }

    public static function getSchoolLogo(?string $logo = null): string
    {
        $value = $logo ?: (self::getSetting('landing_logo') ?: self::getSetting('logo'));
        $default = asset('landing_assets/images/logo.png');

        return self::resolveAssetUrl($value, $default);
    }

    public static function getSiteFavicon(?string $favicon = null): string
    {
        $value = $favicon ?: self::getSetting('landing_favicon');
        $default = asset('landing_assets/icons/icon-192.png');

        return self::resolveAssetUrl($value, $default);
    }

    public static function getSiteFaviconMime(?string $favicon = null): string
    {
        $url = self::getSiteFavicon($favicon);
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            default => 'image/png',
        };
    }

    public static function resolveAssetUrl(?string $value, string $default): string
    {
        if (empty($value)) {
            return $default;
        }

        if (str_contains($value, 'storage/')) {
            $subPath = substr($value, strpos($value, 'storage/') + 8);
            if (file_exists(storage_path('app/public/' . $subPath))) {
                return asset('storage/' . $subPath);
            }
            return $default;
        }

        if (file_exists(public_path(ltrim($value, '/')))) {
            return asset(ltrim($value, '/'));
        }

        if (filter_var($value, FILTER_VALIDATE_URL)) {
            return $value;
        }

        return $default;
    }

    public static function getPanelOptions()
    {
        return '    <div class="header-elements">
                    <div class="list-icons">
                        <a class="list-icons-item" data-action="collapse"></a>
                        <a class="list-icons-item" data-action="remove"></a>
                    </div>
                </div>';
    }

    public static function displaySuccess($msg)
    {
        return '
 <div class="alert alert-success alert-bordered">
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span><span class="sr-only">Close</span></button> '.
        $msg.'  </div>
                ';
    }

    public static function getTeamSA()
    {
        return ['admin', 'super_admin'];
    }

    public static function getTeamAccount()
    {
        return ['admin', 'super_admin', 'accountant'];
    }

    public static function getTeamSAT()
    {
        return ['admin', 'super_admin', 'teacher'];
    }

    public static function getTeamLibrary()
    {
        return ['admin', 'super_admin', 'librarian'];
    }

    public static function getTeamAcademic()
    {
        return ['admin', 'super_admin', 'teacher', 'student'];
    }

    public static function getTeamAdministrative()
    {
        return ['admin', 'super_admin', 'accountant'];
    }

    public static function hash($id)
    {
        $salt = hash_hmac('sha256', 'sms_hash_id', (string) config('app.key', 'sms_fallback_key'));
        $hash = new Hashids($salt, 14);
        return $hash->encode($id);
    }

    public static function getUserRecord($remove = [])
    {
        $data = ['name', 'email', 'phone', 'phone2', 'dob', 'gender', 'address', 'bg_id', 'nal_id', 'state_id', 'lga_id', 'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'street'];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStaffRecord($remove = [])
    {
        $data = ['emp_date',];

        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getStudentData($remove = [])
    {
        $data = [
            'my_class_id', 'section_id', 'my_parent_id', 'parent_relationship',
            'dorm_id', 'dorm_room_no', 'year_admitted', 'roll_no', 'house', 'age',
            'province_id', 'district_id', 'local_level_id', 'municipality', 'ward_no', 'tole', 'street',
        ];

        return $remove ? array_values(array_diff($data, $remove)) : $data;

    }

    public static function decodeHash($str, $toString = true)
    {
        $salt = hash_hmac('sha256', 'sms_hash_id', (string) config('app.key', 'sms_fallback_key'));
        $hash = new Hashids($salt, 14);
        $decoded = $hash->decode((string) $str);
        if (empty($decoded)) {
            // Backward compatibility fallback for legacy daily-salted links opened before upgrade
            $legacyHash = new Hashids(date('dMY') . 'CJ', 14);
            $decoded = $legacyHash->decode((string) $str);
        }
        return $toString ? implode(',', $decoded) : $decoded;
    }

    public static function userIsTeamAccount()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamAccount());
    }

    public static function userIsTeamSA()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamSA());
    }

    public static function userIsTeamSAT()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamSAT());
    }

    public static function userIsTeamLibrary()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamLibrary());
    }

    public static function userIsLibrarian()
    {
        return Auth::check() && Auth::user()->user_type == 'librarian';
    }

    public static function userIsAccountant()
    {
        return Auth::check() && Auth::user()->user_type == 'accountant';
    }

    public static function userIsAcademic()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamAcademic());
    }

    public static function userIsAdministrative()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getTeamAdministrative());
    }

    public static function userIsAdmin()
    {
        return Auth::check() && Auth::user()->user_type == 'admin';
    }

    public static function getUserType()
    {
        return Auth::check() ? Auth::user()->user_type : null;
    }

    public static function userIsSuperAdmin()
    {
        return Auth::check() && Auth::user()->user_type == 'super_admin';
    }

    public static function userIsStudent()
    {
        return Auth::check() && Auth::user()->user_type == 'student';
    }

    public static function userIsTeacher()
    {
        return Auth::check() && Auth::user()->user_type == 'teacher';
    }

    public static function userIsParent()
    {
        return Auth::check() && Auth::user()->user_type == 'parent';
    }

    public static function userIsStaff()
    {
        return Auth::check() && in_array(Auth::user()->user_type, self::getStaff());
    }

    public static function getStaff($remove=[])
    {
        $data =  ['super_admin', 'admin', 'teacher', 'accountant', 'librarian'];
        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    public static function getAllUserTypes($remove=[])
    {
        $data =  ['super_admin', 'admin', 'teacher', 'accountant', 'librarian', 'student', 'parent'];
        return $remove ? array_values(array_diff($data, $remove)) : $data;
    }

    // Check if User is Head of Super Admins (Untouchable)
    public static function headSA(int $user_id)
    {
        return $user_id === 1;
    }

    public static function userIsPTA()
    {
        return in_array(Auth::user()->user_type, self::getPTA());
    }

    public static function userIsMyChild($student_id, $parent_id)
    {
        $data = ['user_id' => $student_id, 'my_parent_id' =>$parent_id];
        return StudentRecord::where($data)->exists();
    }

    public static function getSRByUserID($user_id)
    {
        return StudentRecord::where('user_id', $user_id)->first();
    }

    public static function getPTA()
    {
        return ['super_admin', 'admin', 'teacher', 'parent'];
    }

    /*public static function filesToUpload($programme)
    {
        return ['birth_cert', 'passport',  'neco_cert', 'waec_cert', 'ref1', 'ref2'];
    }*/

    public static function getPublicUploadPath()
    {
        return 'uploads/';
    }

    public static function getUserUploadPath()
    {
        return 'uploads/'.date('Y').'/'.date('m').'/'.date('d').'/';
    }

    public static function getUploadPath($user_type)
    {
        return 'uploads/'.$user_type.'/';
    }

    public static function getFileMetaData($file)
    {
        // Guess extension based on server-verified MIME inspection first, fallback to safe sanitized extension
        $guessed = method_exists($file, 'extension') ? $file->extension() : null;
        $clientExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$file->getClientOriginalExtension()));
        $dataFile['ext'] = $guessed ?: ($clientExt ?: 'bin');
        $dataFile['type'] = method_exists($file, 'getMimeType') ? $file->getMimeType() : $file->getClientMimeType();
        $dataFile['size'] = self::formatBytes($file->getSize());
        return $dataFile;
    }

    public static function generateUserCode()
    {
        return substr(uniqid(mt_rand()), -7, 7);
    }

    public static function formatBytes($size, $precision = 2)
    {
        $base = log($size, 1024);
        $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');

        return round(pow(1024, $base - floor($base)), $precision) .' '. $suffixes[floor($base)];
    }

    public static function getSetting($type)
    {
        try {
            $setting = Setting::where('type', $type)->first();
            return $setting ? $setting->description : null;
        } catch (\Illuminate\Database\QueryException $e) {
            // SQLSTATE 42S02: Base table or view not found (e.g. during route:list before migrations)
            if ($e->getCode() === '42S02' || str_contains($e->getMessage(), 'Base table or view not found') || str_contains($e->getMessage(), "doesn't exist")) {
                return null;
            }
            throw $e;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42S02' || str_contains($e->getMessage(), 'Base table or view not found') || str_contains($e->getMessage(), "doesn't exist")) {
                return null;
            }
            throw $e;
        }
    }

    public static function getCurrentSession()
    {
        try {
            $activeYear = \App\Models\AcademicYear::current();
            if ($activeYear) {
                return $activeYear->name;
            }
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() !== '42S02' && !str_contains($e->getMessage(), 'Base table or view not found') && !str_contains($e->getMessage(), "doesn't exist")) {
                throw $e;
            }
        } catch (\PDOException $e) {
            if ($e->getCode() !== '42S02' && !str_contains($e->getMessage(), 'Base table or view not found') && !str_contains($e->getMessage(), "doesn't exist")) {
                throw $e;
            }
        } catch (\Exception $e) {
            // fallback if table does not exist or error occurs
        }

        $configured = trim((string) self::getSetting('current_session'));
        if ($configured !== '') {
            return $configured;
        }

        try {
            $todayBs = app(\App\Services\BikramSambatService::class)->adToBs(date('Y-m-d'));
            if (!empty($todayBs['bs_year'])) {
                return (string) $todayBs['bs_year'];
            }
        } catch (\Throwable $e) {
            // fallback below
        }

        return (string) ((int) date('Y') + 57);
    }

    public static function getNextSession($session = null)
    {
        $current = $session ?: self::getCurrentSession();

        // 1. Try to find the next active or configured AcademicYear in the database
        try {
            if ($session) {
                $yearRec = \App\Models\AcademicYear::where('name', $session)->first();
                if ($yearRec) {
                    $nextYear = \App\Models\AcademicYear::where('year_bs', '>', $yearRec->year_bs)
                        ->orderBy('year_bs', 'asc')
                        ->first();
                    if ($nextYear) {
                        return $nextYear->name;
                    }
                }
            } else {
                $activeYear = \App\Models\AcademicYear::current();
                if ($activeYear) {
                    $nextYear = \App\Models\AcademicYear::where('year_bs', '>', $activeYear->year_bs)
                        ->orderBy('year_bs', 'asc')
                        ->first();

                    if ($nextYear) {
                        return $nextYear->name;
                    }

                    $nextYearBs = $activeYear->year_bs + 1;
                    if (strpos($activeYear->name, '/') !== false) {
                        $nextShort = ($nextYearBs + 1) % 100;
                        $suffix = stripos($activeYear->name, 'BS') !== false ? ' BS' : '';
                        return sprintf('%04d/%02d%s', $nextYearBs, $nextShort, $suffix);
                    }
                    return (string) $nextYearBs;
                }
            }
        } catch (\Exception $e) {
            // fallback if academic_years table does not exist
        }

        // 2. Pattern matching on session string
        // Match formats like "2083/84 BS", "2083/2084 BS", "2083-2084", "2083/84", "2018-2019"
        if (preg_match('/(\d{4})([\/\-])(\d{2,4})/i', $current, $m)) {
            $y1 = (int) $m[1];
            $sep = $m[2];
            $y2Str = $m[3];

            $nextY1 = $y1 + 1;
            if (strlen($y2Str) === 2) {
                $nextY2 = sprintf('%02d', (((int) $y2Str) + 1) % 100);
            } else {
                $nextY2 = sprintf('%04d', ((int) $y2Str) + 1);
            }

            $hasBs = stripos($current, 'BS') !== false;
            $hasAd = stripos($current, 'AD') !== false;
            $suffix = $hasBs ? ' BS' : ($hasAd ? ' AD' : '');

            return $nextY1 . $sep . $nextY2 . $suffix;
        }

        // Match single 4-digit year like "2083" or "2083 BS"
        if (preg_match('/(\d{4})/i', $current, $m)) {
            $nextY = ((int) $m[1]) + 1;
            $hasBs = stripos($current, 'BS') !== false;
            $hasAd = stripos($current, 'AD') !== false;
            $suffix = $hasBs ? ' BS' : ($hasAd ? ' AD' : '');
            return $nextY . $suffix;
        }

        return $current;
    }

    public static function getSystemName()
    {
        return self::getSetting('system_name') ?: 'School Management System Academy';
    }

    public static function getSystemTitle()
    {
        return self::getSetting('system_title') ?: 'SMS Academy';
    }

    public static function findMyChildren($parent_id)
    {
        return StudentRecord::where('my_parent_id', $parent_id)->with(['user', 'my_class'])->get();
    }

    public static function findTeacherSubjects($teacher_id)
    {
        return Subject::where('teacher_id', $teacher_id)->with('my_class')->get();
    }

    public static function findStudentRecord($user_id)
    {
        return StudentRecord::where('user_id', $user_id)->first();
    }

    public static function getMarkType($class_type)
    {
       switch($class_type){
           case 'J' : return 'junior';
           case 'S' : return 'senior';
           case 'N' : return 'nursery';
           case 'P' : return 'primary';
           case 'PN' : return 'pre_nursery';
           case 'C' : return 'creche';
       }
        return $class_type;
    }

    public static function json($msg, $ok = TRUE, $arr = [])
    {
        return $arr ? response()->json($arr) : response()->json(['ok' => $ok, 'msg' => $msg]);
    }

    public static function jsonStoreOk()
    {
        return self::json(__('msg.store_ok'));
    }

    public static function jsonUpdateOk()
    {
        return self::json(__('msg.update_ok'));
    }

    public static function storeOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.store_ok'));
    }

    public static function deleteOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.del_ok'));
    }

    public static function updateOk($routeName)
    {
        return self::goWithSuccess($routeName, __('msg.update_ok'));
    }

    public static function goToRoute($goto, $status = 302, $headers = [], $secure = null)
    {
        $data = [];
        $to = (is_array($goto) ? $goto[0] : $goto) ?: 'dashboard';
        if(is_array($goto)){
            array_shift($goto);
            $data = $goto;
        }
        return app('redirect')->to(route($to, $data), $status, $headers, $secure);
    }

    public static function goWithDanger($to = 'dashboard', $msg = NULL)
    {
        $msg = $msg ? $msg : __('msg.rnf');
        return self::goToRoute($to)->with('flash_danger', $msg);
    }

    public static function goWithSuccess($to, $msg)
    {
        return self::goToRoute($to)->with('flash_success', $msg);
    }

    public static function getDaysOfTheWeek()
    {
        return [
            __('Monday'),
            __('Tuesday'),
            __('Wednesday'),
            __('Thursday'),
            __('Friday'),
            __('Saturday'),
            __('Sunday'),
        ];
    }

    public static function formatNumber($number, $useDevanagari = null)
    {
        return NepaliHelper::formatNumber($number, $useDevanagari);
    }

    public static function formatMoney($amount, $decimals = 2, $useDevanagari = null)
    {
        return NepaliHelper::formatNpr($amount, $decimals, $useDevanagari);
    }

    public static function getLocale()
    {
        return app()->getLocale();
    }

    /**
     * Normalize a phone or mobile number for consistent comparison and storage.
     * Strips whitespace, non-digits, and handles country code (+977) and trunk prefixes.
     *
     * @param string|null $phone
     * @return string|null
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $clean = trim($phone);
        $digits = preg_replace('/[^0-9]/', '', $clean);

        if (empty($digits)) {
            return null;
        }

        // Nepal country code prefix (977) followed by 10-digit mobile number (total 13 digits)
        if (strlen($digits) === 13 && str_starts_with($digits, '977')) {
            $digits = substr($digits, 3);
        }

        // Trunk prefix (0) followed by 10-digit mobile number (total 11 digits starting with 09)
        if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }

}
