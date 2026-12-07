<?php
namespace App\Services;
use App\Models\FeeStructure;
use App\Models\StudentEnrollment;
use Illuminate\Validation\ValidationException;

class FeeTemplateEligibility
{
    // Legacy templates retain their existing section precedence. Category-specific
    // templates require an explicit enrollment category; no guessed classification.
    public static function restrict($query, FeeStructure $template): void
    {
        $category = $template->admission_category ?? 'all';
        if ($category !== 'all') {
            $query->where('admission_category', $category);
        }
        if ($template->section_id) {
            $query->where('section_id', $template->section_id);
        }
        $alternatives = FeeStructure::where('school_id', $template->school_id)
            ->where('academic_year_id', $template->academic_year_id)
            ->where('school_class_id', $template->school_class_id)
            ->where('status', 1)->where('id', '<>', $template->id)
            ->get(['id', 'section_id', 'admission_category']);
        foreach ($alternatives as $other) {
            $otherCategory = $other->admission_category ?? 'all';
            if ($category !== 'all' && $otherCategory !== 'all' && $otherCategory !== $category) continue;
            if ($template->section_id && $other->section_id && (int)$template->section_id !== (int)$other->section_id) continue;
            // Section specificity wins first, then admission category specificity.
            $rank = ($template->section_id ? 2 : 0) + ($category !== 'all' ? 1 : 0);
            $otherRank = ($other->section_id ? 2 : 0) + ($otherCategory !== 'all' ? 1 : 0);
            if ($otherRank < $rank) continue;
            // Preserve legacy choice between equally specific All templates.
            if ($rank === $otherRank && $category === 'all' && $otherCategory === 'all') continue;
            $query->where(function ($q) use ($other, $otherCategory) {
                // Exclude students eligible for a competing template, including
                // unclassified students when a category-specific template exists.
                $q->whereRaw('1 = 0');
                if ($other->section_id) $q->orWhere('section_id', '<>', $other->section_id)->orWhereNull('section_id');
                if ($otherCategory !== 'all') $q->orWhere(function ($c) use ($otherCategory) {
                    $c->whereNotNull('admission_category')->where('admission_category', '<>', $otherCategory);
                });
            });
        }
        // Do not let a generic section template bypass unknown category when
        // any applicable category-specific template exists at a lower rank.
        if ($category === 'all') {
            foreach ($alternatives as $other) {
                if (($other->admission_category ?? 'all') === 'all') continue;
                $query->where(function ($q) use ($other) {
                    $q->whereNotNull('admission_category');
                    if ($other->section_id) $q->orWhere('section_id', '<>', $other->section_id)->orWhereNull('section_id');
                });
            }
        }
    }

    public static function assertEligible(StudentEnrollment $enrollment, FeeStructure $template): void
    {
        $query = StudentEnrollment::whereKey($enrollment->id)
            ->where('school_id', $template->school_id)
            ->where('academic_year_id', $template->academic_year_id)
            ->where('school_class_id', $template->school_class_id)->where('status', 1);
        self::restrict($query, $template);
        if (!$template->status || !$query->exists()) {
            throw ValidationException::withMessages(['fee_structure_id' => 'Student is not eligible for this template. Check enrollment admission category, section and competing active templates.']);
        }
    }
}
