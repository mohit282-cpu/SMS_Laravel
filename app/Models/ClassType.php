<?php

namespace App\Models;

use Eloquent;

class ClassType extends Eloquent
{
    protected $fillable = ['name', 'code'];

    public function classes()
    {
        return $this->hasMany(MyClass::class, 'class_type_id');
    }

    public function grades()
    {
        return $this->hasMany(Grade::class, 'class_type_id');
    }
}
