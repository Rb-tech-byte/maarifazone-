<?php

namespace Database\Seeders;

use App\Models\CourseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Course category seeder — seeds baseline institutional, RBAC, or reference records.
 *
 * @author Renatus Bernardo
 */
class CourseCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Development',
                'slug' => 'development',
                'description' => 'Coding, web, and software engineering programs for all skill levels.',
                'icon' => 'fas fa-code',
                'display_order' => 1,
                'subcategories' => [
                    ['name' => 'Web & Full-Stack', 'slug' => 'web-full-stack', 'icon' => 'fas fa-globe', 'display_order' => 1],
                    ['name' => 'Cloud & DevOps', 'slug' => 'cloud-devops', 'icon' => 'fas fa-cloud', 'display_order' => 2],
                    ['name' => 'AI & Machine Learning', 'slug' => 'ai-machine-learning', 'icon' => 'fas fa-robot', 'display_order' => 3],
                ],
            ],
            [
                'name' => 'Design',
                'slug' => 'design',
                'description' => 'UI/UX, graphic design, and creative direction courses.',
                'icon' => 'fas fa-pencil-ruler',
                'display_order' => 2,
                'subcategories' => [
                    ['name' => 'UI/UX & Product Design', 'slug' => 'ui-ux-product-design', 'icon' => 'fas fa-object-group', 'display_order' => 1],
                ],
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'description' => 'Entrepreneurship, marketing, and leadership training.',
                'icon' => 'fas fa-briefcase',
                'display_order' => 3,
                'subcategories' => [
                    ['name' => 'Product Management', 'slug' => 'product-management', 'icon' => 'fas fa-tasks', 'display_order' => 1],
                    ['name' => 'Digital Marketing & Growth', 'slug' => 'digital-marketing-growth', 'icon' => 'fas fa-chart-line', 'display_order' => 2],
                ],
            ],
            [
                'name' => 'Education & Teaching',
                'slug' => 'education-teaching',
                'description' => 'Instructional design, pedagogy, and classroom strategies.',
                'icon' => 'fas fa-chalkboard-teacher',
                'display_order' => 4,
                'subcategories' => [
                    ['name' => 'Curriculum & E-Learning', 'slug' => 'curriculum-e-learning', 'icon' => 'fas fa-book-open', 'display_order' => 1],
                ],
            ],
        ];

        foreach ($categories as $category) {
            $slug = Str::slug(Arr::get($category, 'slug', $category['name']));

            $parent = CourseCategory::updateOrCreate(
                ['slug' => $slug],
                [
                    'parent_id' => null,
                    'name' => $category['name'],
                    'description' => Arr::get($category, 'description'),
                    'icon' => Arr::get($category, 'icon'),
                    'is_active' => Arr::get($category, 'is_active', true),
                    'display_order' => Arr::get($category, 'display_order', 0),
                ]
            );

            foreach (Arr::get($category, 'subcategories', []) as $sub) {
                $subSlug = Str::slug(Arr::get($sub, 'slug', $sub['name']));
                CourseCategory::updateOrCreate(
                    ['slug' => $subSlug],
                    [
                        'parent_id' => $parent->id,
                        'name' => $sub['name'],
                        'description' => Arr::get($sub, 'description'),
                        'icon' => Arr::get($sub, 'icon'),
                        'is_active' => Arr::get($sub, 'is_active', true),
                        'display_order' => Arr::get($sub, 'display_order', 0),
                    ]
                );
            }
        }
    }
}
