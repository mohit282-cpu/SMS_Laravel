<?php

namespace App\Models;

use Eloquent;
use Illuminate\Support\Facades\Schema;

class MyClass extends Eloquent
{
    protected $fillable = ['name', 'code', 'class_type_id'];

    protected static function booted(): void
    {
        static::creating(function (MyClass $model) {
            if (Schema::hasColumn($model->getTable(), 'code') && blank($model->code)) {
                $model->code = static::generateNextCode();
            }
        });
    }

    public static function generateNextCode(): string
    {
        $used = static::whereNotNull('code')->pluck('code')->map(fn ($c) => (string) $c)->all();
        $nextSlot = ((int) (static::max('id') ?? 0) + 1) * 100;
        if ($nextSlot > 999) {
            $nextSlot = 100;
        }
        $num = $nextSlot;
        while (in_array(str_pad((string) $num, 3, '0', STR_PAD_LEFT), $used, true) && $num < 999) {
            $num++;
        }
        if (in_array(str_pad((string) $num, 3, '0', STR_PAD_LEFT), $used, true)) {
            $num = 1;
            while (in_array(str_pad((string) $num, 3, '0', STR_PAD_LEFT), $used, true) && $num < 999) {
                $num++;
            }
        }

        return str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }

    public function section()
    {
        return $this->hasMany(Section::class);
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function class_type()
    {
        return $this->belongsTo(ClassType::class);
    }

    public function student_record()
    {
        return $this->hasMany(StudentRecord::class);
    }
}
