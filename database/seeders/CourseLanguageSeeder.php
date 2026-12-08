<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseLanguage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Course language seeder — restricts Maarifazone course languages to English & Swahili only.
 *
 * @author Renatus Bernardo
 */
class CourseLanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languages = [
            [
                'name' => 'English',
                'code' => 'en',
                'native_name' => 'English',
                'display_order' => 1,
            ],
            [
                'name' => 'Swahili',
                'code' => 'sw',
                'native_name' => 'Kiswahili',
                'display_order' => 2,
            ],
        ];

        $english = null;
        foreach ($languages as $language) {
            $record = CourseLanguage::updateOrCreate(
                ['code' => $language['code']],
                [
                    'name' => $language['name'],
                    'native_name' => Arr::get($language, 'native_name'),
                    'is_active' => Arr::get($language, 'is_active', true),
                    'display_order' => Arr::get($language, 'display_order', 0),
                ]
            );
            if ($language['code'] === 'en') {
                $english = $record;
            }
        }

        // Remove all other legacy languages (es, fr, de, tr, etc.) safely
        $obsoleteIds = CourseLanguage::whereNotIn('code', ['en', 'sw'])->pluck('id');
        if ($obsoleteIds->isNotEmpty()) {
            if ($english) {
                Course::whereIn('course_language_id', $obsoleteIds)->update([
                    'course_language_id' => $english->id,
                    'language' => $english->name,
                ]);
            }
            CourseLanguage::whereIn('id', $obsoleteIds)->delete();
        }
    }
}
