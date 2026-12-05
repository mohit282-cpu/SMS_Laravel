<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudyMaterialFile extends Model
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    protected $fillable = [
        'study_material_id',
        'file_path',
        'file_name',
        'file_size',
        'file_type',
        'mime_type',
        'is_image',
        'sort_order',
    ];

    protected $casts = [
        'is_image' => 'boolean',
        'file_size' => 'integer',
        'sort_order' => 'integer',
    ];

    public function study_material()
    {
        return $this->belongsTo(StudyMaterial::class, 'study_material_id');
    }

    public static function isImageExtension(?string $extension): bool
    {
        return in_array(strtolower((string) $extension), self::IMAGE_EXTENSIONS, true);
    }
}
