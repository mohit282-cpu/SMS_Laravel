<?php

namespace App;

use App\Models\BloodGroup;
use App\Models\Lga;
use App\Models\Nationality;
use App\Models\NepalDistrict;
use App\Models\NepalLocalLevel;
use App\Models\NepalProvince;
use App\Models\StaffRecord;
use App\Models\State;
use App\Models\StudentRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'username', 'email', 'phone', 'phone2', 'dob', 'gender', 'photo', 'address', 'bg_id', 'password', 'nal_id', 'state_id', 'lga_id', 'province_id', 'district_id', 'local_level_id', 'ward_no', 'tole', 'street', 'code', 'user_type', 'email_verified_at', 'locale', 'calendar_display', 'activation_token', 'activation_token_expires_at', 'is_active', 'force_password_change'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
        'force_password_change' => 'boolean',
        'activation_token_expires_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'activation_token',
    ];

    public function student_record()
    {
        return $this->hasOne(StudentRecord::class);
    }

    public function children()
    {
        return $this->hasMany(StudentRecord::class, 'my_parent_id');
    }

    public function lga()
    {
        return $this->belongsTo(Lga::class);
    }

    public function province()
    {
        return $this->belongsTo(NepalProvince::class, 'province_id');
    }

    public function district()
    {
        return $this->belongsTo(NepalDistrict::class, 'district_id');
    }

    public function localLevel()
    {
        return $this->belongsTo(NepalLocalLevel::class, 'local_level_id');
    }

    public function state()
    {
        return $this->belongsTo(State::class);
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class, 'nal_id');
    }

    public function blood_group()
    {
        return $this->belongsTo(BloodGroup::class, 'bg_id');
    }

    public function staff()
    {
        return $this->hasMany(StaffRecord::class);
    }

    public function getPhotoAttribute($value)
    {
        $default = asset('global_assets/images/user.png');

        if (!$value) {
            return $default;
        }

        // Default avatar referenced in any form (absolute or relative)
        if (str_contains($value, 'user.png')) {
            return $default;
        }

        // Uploaded photo with storage/ path
        if (str_contains($value, 'storage/')) {
            $storagePos = strpos($value, 'storage/');
            $subPath = substr($value, $storagePos + 8);
            if (file_exists(storage_path('app/public/' . $subPath))) {
                return asset('storage/' . $subPath);
            }
            return $default;
        }

        // Relative path starting with uploads/
        if (str_starts_with($value, 'uploads/')) {
            if (file_exists(storage_path('app/public/' . $value))) {
                return asset('storage/' . $value);
            }
            return $default;
        }

        // Full URL
        if (filter_var($value, FILTER_VALIDATE_URL)) {
            $path = parse_url($value, PHP_URL_PATH);
            if ($path && str_contains($path, 'storage/')) {
                $storagePos = strpos($path, 'storage/');
                $subPath = substr($path, $storagePos + 8);
                if (file_exists(storage_path('app/public/' . $subPath))) {
                    return asset('storage/' . $subPath);
                }
                return $default;
            }
            return $value;
        }

        return $default;
    }

    public function bookRequests()
    {
        return $this->hasMany(\App\Models\BookRequest::class, 'user_id');
    }

    public function pushSubscriptions()
    {
        return $this->hasMany(\App\Models\PushSubscription::class, 'user_id');
    }
}
