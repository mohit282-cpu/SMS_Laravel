<?php

namespace App\Models;

use App\User;
use Eloquent;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StudentRecord extends Eloquent
{
    use HasFactory;

    protected $fillable = [
        'session', 'user_id', 'my_class_id', 'section_id', 'my_parent_id', 'parent_relationship',
        'dorm_id', 'dorm_room_no', 'adm_no', 'roll_no', 'year_admitted', 'wd', 'wd_date', 'grad', 'grad_date',
        'house', 'age', 'name_ne', 'dob_bs', 'admission_date_bs', 'father_name', 'mother_name',
        'province_id', 'district_id', 'local_level_id',
        'municipality', 'ward_no', 'tole', 'street', 'scholarship_category', 'previous_school', 'enrollment_status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function my_parent()
    {
        return $this->belongsTo(User::class);
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function dorm()
    {
        return $this->belongsTo(Dorm::class);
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

    public function attendances()
    {
        return $this->hasMany(StudentAttendance::class, 'student_record_id');
    }

    public function getPhotoAttribute()
    {
        return $this->user ? $this->user->photo : asset('global_assets/images/user.png');
    }
}
