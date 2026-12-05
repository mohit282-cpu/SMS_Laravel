<?php

namespace App\Models;

use App\User;
use Eloquent;

class Subject extends Eloquent
{
    protected $fillable = [
        'name', 'my_class_id', 'teacher_id', 'slug',
        'theory_max', 'theory_pass', 'practical_max', 'practical_pass',
        'total_max', 'total_pass', 'credit_hour', 'has_practical', 'has_theory', 'use_internal_final',
        'theory_internal_max', 'theory_internal_pass', 'theory_final_max', 'theory_final_pass',
        'practical_internal_max', 'practical_internal_pass', 'practical_final_max', 'practical_final_pass',
    ];

    protected $casts = [
        'has_practical' => 'boolean',
        'has_theory' => 'boolean',
        'use_internal_final' => 'boolean',
        'credit_hour' => 'float',
        'theory_max' => 'float',
        'theory_pass' => 'float',
        'practical_max' => 'float',
        'practical_pass' => 'float',
        'total_max' => 'float',
        'total_pass' => 'float',
        'theory_internal_max' => 'float',
        'theory_internal_pass' => 'float',
        'theory_final_max' => 'float',
        'theory_final_pass' => 'float',
        'practical_internal_max' => 'float',
        'practical_internal_pass' => 'float',
        'practical_final_max' => 'float',
        'practical_final_pass' => 'float',
    ];

    /**
     * Return normalized Theory and Practical (Direct or Internal / Final Breakdown) full & pass marks.
     */
    public function getEffectiveScheme(): array
    {
        $hasPractical = (bool) $this->has_practical;
        $rawHasTheory = $this->getAttribute('has_theory');
        $hasTheory = $rawHasTheory !== null
            ? (bool) $rawHasTheory
            : (((float) ($this->theory_max ?? 0)) > 0 || ! $hasPractical);

        $tIntMax = $hasTheory ? (float) ($this->theory_internal_max ?? 0) : 0.0;
        $tFinMax = $hasTheory ? (float) ($this->theory_final_max ?? 0) : 0.0;
        $tMax = $hasTheory ? (float) ($this->theory_max ?? 0) : 0.0;
        $tIntPass = $hasTheory ? (float) ($this->theory_internal_pass ?? 0) : 0.0;
        $tFinPass = $hasTheory ? (float) ($this->theory_final_pass ?? 0) : 0.0;
        $tPass = $hasTheory ? (float) ($this->theory_pass ?? 0) : 0.0;

        $pIntMax = $hasPractical ? (float) ($this->practical_internal_max ?? 0) : 0.0;
        $pFinMax = $hasPractical ? (float) ($this->practical_final_max ?? 0) : 0.0;
        $pMax = $hasPractical ? (float) ($this->practical_max ?? 0) : 0.0;
        $pIntPass = $hasPractical ? (float) ($this->practical_internal_pass ?? 0) : 0.0;
        $pFinPass = $hasPractical ? (float) ($this->practical_final_pass ?? 0) : 0.0;
        $pPass = $hasPractical ? (float) ($this->practical_pass ?? 0) : 0.0;

        $rawUseIF = $this->getAttribute('use_internal_final');
        $useInternalFinal = $rawUseIF !== null
            ? (bool) $rawUseIF
            : (($hasTheory && $tIntMax > 0 && $tFinMax > 0) || ($hasPractical && $pIntMax > 0 && $pFinMax > 0));

        if ($useInternalFinal) {
            if ($hasTheory) {
                if (($tIntMax + $tFinMax) <= 0 && $tMax > 0) {
                    $tIntMax = round($tMax * 0.20, 2);
                    $tFinMax = round($tMax - $tIntMax, 2);
                } elseif (($tIntMax + $tFinMax) > 0 && abs(($tIntMax + $tFinMax) - $tMax) > 0.01) {
                    $tMax = round($tIntMax + $tFinMax, 2);
                }

                if (($tIntPass + $tFinPass) <= 0 && $tPass > 0) {
                    $tIntPass = round($tPass * 0.20, 2);
                    $tFinPass = round($tPass - $tIntPass, 2);
                } elseif (($tIntPass + $tFinPass) > 0 && abs(($tIntPass + $tFinPass) - $tPass) > 0.01) {
                    $tPass = round($tIntPass + $tFinPass, 2);
                }
            }

            if ($hasPractical) {
                if (($pIntMax + $pFinMax) <= 0 && $pMax > 0) {
                    $pIntMax = round($pMax * 0.60, 2);
                    $pFinMax = round($pMax - $pIntMax, 2);
                } elseif (($pIntMax + $pFinMax) > 0 && abs(($pIntMax + $pFinMax) - $pMax) > 0.01) {
                    $pMax = round($pIntMax + $pFinMax, 2);
                }

                if (($pIntPass + $pFinPass) <= 0 && $pPass > 0) {
                    $pIntPass = round($pPass * 0.60, 2);
                    $pFinPass = round($pPass - $pIntPass, 2);
                } elseif (($pIntPass + $pFinPass) > 0 && abs(($pIntPass + $pFinPass) - $pPass) > 0.01) {
                    $pPass = round($pIntPass + $pFinPass, 2);
                }
            }
        } else {
            $tIntMax = $tIntPass = $tFinMax = $tFinPass = 0.0;
            $pIntMax = $pIntPass = $pFinMax = $pFinPass = 0.0;
        }

        return [
            'has_theory' => $hasTheory,
            'has_practical' => $hasPractical,
            'use_internal_final' => $useInternalFinal,
            'theory_internal_max' => $tIntMax,
            'theory_internal_pass' => $tIntPass,
            'theory_final_max' => $tFinMax,
            'theory_final_pass' => $tFinPass,
            'theory_max' => $tMax,
            'theory_pass' => $tPass,
            'practical_internal_max' => $pIntMax,
            'practical_internal_pass' => $pIntPass,
            'practical_final_max' => $pFinMax,
            'practical_final_pass' => $pFinPass,
            'practical_max' => $pMax,
            'practical_pass' => $pPass,
            'total_max' => round($tMax + $pMax, 2),
            'total_pass' => round($tPass + $pPass, 2),
        ];
    }

    public function my_class()
    {
        return $this->belongsTo(MyClass::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
