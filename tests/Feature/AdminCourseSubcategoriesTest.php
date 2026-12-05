<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCourseSubcategoriesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');

        $this->admin = User::create([
            'name' => 'Category Admin',
            'email' => 'cat-admin-' . Str::random(6) . '@maarifa23.com',
            'password' => Hash::make('Secret@123'),
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);
        if (method_exists($this->admin, 'assignRole')) {
            try {
                $this->admin->assignRole('admin');
            } catch (\Throwable) {
            }
        }
    }

    public function test_admin_can_create_filter_edit_and_delete_categories_and_subcategories(): void
    {
        // 1. Create a main (parent) category
        $parentSlug = 'engineering-' . Str::lower(Str::random(5));
        $this->actingAs($this->admin)
            ->post(route('admin.course-categories.store'), [
                'name' => 'Engineering Hub',
                'slug' => $parentSlug,
                'icon' => 'fas fa-cogs',
                'is_active' => 1,
                'display_order' => 1,
            ])
            ->assertRedirect(route('admin.course-categories.index'));

        $parent = CourseCategory::where('slug', $parentSlug)->firstOrFail();
        $this->assertNull($parent->parent_id);

        // 2. Create form with ?parent_id preselects the parent
        $this->actingAs($this->admin)
            ->get(route('admin.course-categories.create', ['parent_id' => $parent->id]))
            ->assertOk()
            ->assertSee('Parent Category', false)
            ->assertSee($parent->name, false);

        // 3. Create a subcategory under the parent
        $subSlug = 'embedded-systems-' . Str::lower(Str::random(5));
        $this->actingAs($this->admin)
            ->post(route('admin.course-categories.store'), [
                'parent_id' => $parent->id,
                'name' => 'Embedded Systems',
                'slug' => $subSlug,
                'is_active' => 1,
                'display_order' => 1,
            ])
            ->assertRedirect(route('admin.course-categories.index'));

        $sub = CourseCategory::where('slug', $subSlug)->firstOrFail();
        $this->assertSame($parent->id, $sub->parent_id);
        $this->assertTrue($sub->isSubcategory());
        $this->assertSame('Engineering Hub › Embedded Systems', $sub->full_name);

        // 4. Index supports filtering by subcategories and by parent_id
        $this->actingAs($this->admin)
            ->get(route('admin.course-categories.index', ['parent_id' => $parent->id]))
            ->assertOk()
            ->assertSee('Embedded Systems', false)
            ->assertSee('Subcategory', false);

        // 5. Prevent nesting a subcategory under another subcategory (max 2 levels)
        $this->actingAs($this->admin)
            ->post(route('admin.course-categories.store'), [
                'parent_id' => $sub->id,
                'name' => 'Invalid Deep Child',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        // 6. Prevent converting a parent with children into a subcategory
        $otherParent = CourseCategory::create([
            'name' => 'Other Parent ' . Str::random(4),
            'slug' => 'other-parent-' . Str::lower(Str::random(5)),
            'is_active' => true,
            'display_order' => 2,
        ]);
        $this->actingAs($this->admin)
            ->put(route('admin.course-categories.update', $parent), [
                'parent_id' => $otherParent->id,
                'name' => $parent->name,
                'slug' => $parent->slug,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        // 7. Course Builder displays parent & subcategory hierarchy cleanly
        $this->actingAs($this->admin)
            ->get(route('admin.courses.create'))
            ->assertOk()
            ->assertSee('Engineering Hub', false)
            ->assertSee('Embedded Systems', false);

        // 8. Storefront catalog filtering by parent category includes subcategory courses
        $course = Course::create([
            'instructor_id' => $this->admin->id,
            'title' => 'STM32 Firmware Mastery ' . Str::random(4),
            'description' => 'Subcategory filtering check',
            'course_category_id' => $sub->id,
            'category' => $sub->name,
            'visibility' => 'public',
            'difficulty' => 'intermediate',
            'pricing_model' => 'free',
            'status' => 'published',
        ]);

        $this->get(route('courses.index', ['category' => $parent->name]))
            ->assertOk()
            ->assertSee($course->title, false);

        // 9. Deleting parent promotes child subcategories cleanly to top-level
        $this->actingAs($this->admin)
            ->delete(route('admin.course-categories.destroy', $parent))
            ->assertRedirect(route('admin.course-categories.index'));

        $this->assertNull($sub->fresh()->parent_id);
    }
}

