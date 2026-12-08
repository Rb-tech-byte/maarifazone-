<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CoursePaywallAndMyCoursesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_publishing_course_immediately_sets_visibility_to_public(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true, 'password_changed_at' => now()]);

        // 1. Publishing a brand new course immediately sets visibility=public even if draft was submitted
        $storeRes = $this->actingAs($admin)->postJson(route('admin.courses.store'), [
            'instructor_id' => $instructor->id,
            'title' => 'Instant Public Published Course',
            'description' => 'Testing immediate public visibility on publish',
            'visibility' => 'draft',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 45000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);
        $storeRes->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('courses', [
            'title' => 'Instant Public Published Course',
            'status' => 'published',
            'visibility' => 'public',
        ]);

        // 2. Admin approving a pending/draft-visibility course also sets visibility=public
        $pending = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Pending Visibility Course',
            'description' => 'Pending course',
            'visibility' => 'draft',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 25000,
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->post(route('admin.courses.approve', $pending->id))->assertRedirect();
        $pending->refresh();
        $this->assertSame('published', $pending->status);
        $this->assertSame('public', $pending->visibility);
    }

    public function test_paid_course_and_paid_modules_stay_strictly_locked_and_no_certificate_shown(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Paid Bass Guitar Pro',
            'description' => 'Paid course with modular topics',
            'visibility' => 'public',
            'difficulty' => 'intermediate',
            'pricing_model' => 'paid',
            'regular_price' => 50000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        // Topic 1: Paid course topic with standalone price 0 (included in full course ONLY — NOT free!)
        $topicIncludedInCourse = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1: Core Technique',
            'is_free' => false,
            'price' => 0,
            'order' => 0,
        ]);

        // Topic 2: Standalone paid module (price 15,000 TZS)
        $topicPaidModule = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 2: Slap & Groove',
            'is_free' => false,
            'price' => 15000,
            'order' => 1,
        ]);

        $asset1 = MediaAsset::create([
            'course_id' => $course->id,
            'uploaded_by' => $admin->id,
            'kind' => MediaAsset::KIND_VIDEO,
            'original_filename' => 'core-paid.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 50000,
            'storage_disk' => 'media_local',
            'raw_bucket' => 'media_local',
            'raw_path' => 'videos/core-paid.mp4',
            'status' => MediaAsset::STATUS_READY,
        ]);

        $lesson1 = Lesson::create([
            'course_topic_id' => $topicIncludedInCourse->id,
            'title' => 'Paid Core Lesson',
            'lesson_type' => 'video',
            'video_type' => 'vault',
            'video_media_asset_id' => $asset1->id,
            'is_free' => false,
            'is_preview' => false,
            'order' => 0,
        ]);
        $asset1->update(['lesson_id' => $lesson1->id]);

        $lesson2 = Lesson::create([
            'course_topic_id' => $topicPaidModule->id,
            'title' => 'Paid Module 2 Lesson',
            'lesson_type' => 'video',
            'video_type' => 'vault',
            'is_free' => false,
            'is_preview' => false,
            'order' => 0,
        ]);

        // 1. Unenrolled student visiting /student/courses/{id}/access?item_type=lesson&item_id={lesson1}
        //    must NOT be auto-enrolled AND must see the locked paywall (never the video player)!
        $res1 = $this->actingAs($student)->get(route('student.courses.access', [
            'courseId' => $course->id,
            'item_type' => 'lesson',
            'item_id' => $lesson1->id,
        ]));
        $res1->assertOk()
            ->assertSee('mz-locked-module-wrapper', false)
            ->assertSee('Enroll / Pay Online', false)
            ->assertDontSee('Unlock This Topic Only', false) // topic price is 0 -> do not show TZS 0 button
            ->assertDontSee('Download your certificate', false)
            ->assertDontSee('Congratulations! Course Completed', false);

        // Zero bogus auto-enrollment created!
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // Direct media stream/config for paid lesson1 (even though topic.price == 0) MUST return 403!
        $this->actingAs($student)->get(route('media.stream', ['uuid' => $asset1->uuid]))->assertForbidden();
        $this->actingAs($student)->get(route('media.player.config', ['uuid' => $asset1->uuid]))->assertForbidden();

        // 2. Unenrolled student visiting paid standalone module lesson2 sees BOTH module unlock & full course unlock
        $res2 = $this->actingAs($student)->get(route('student.courses.access', [
            'courseId' => $course->id,
            'item_type' => 'lesson',
            'item_id' => $lesson2->id,
        ]));
        $res2->assertOk()
            ->assertSee('mz-locked-module-wrapper', false)
            ->assertSee('Pay &amp; Unlock This Module', false)
            ->assertSee('Enroll / Pay Online', false);

        // 3. Student who paid ONLY for Module 2 still sees Module 1 locked (cannot watch unpaid modules!)
        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_topic_id' => $topicPaidModule->id,
            'status' => Enrollment::STATUS_APPROVED,
            'enrolled_at' => now(),
        ]);

        $resModuleOnly = $this->actingAs($student)->get(route('student.courses.access', [
            'courseId' => $course->id,
            'item_type' => 'lesson',
            'item_id' => $lesson1->id,
        ]));
        $resModuleOnly->assertOk()->assertSee('mz-locked-module-wrapper', false);
        $this->actingAs($student)->get(route('media.stream', ['uuid' => $asset1->uuid]))->assertForbidden();

        // 4. Completion/certificate route no longer exists (removed for this business model)
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('student.courses.completion'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('quizzes'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('assignments'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('certificate_templates'));

        // 5. New Maarifa23 branding assets exist
        $this->assertFileExists(public_path('assets/front/img/logo/maarifazone-logo.png'));
        $this->assertFileExists(public_path('assets/front/img/logo/maarifazone-logo-dark.png'));
        $this->assertFileExists(public_path('assets/front/img/logo/maarifazone-favicon.png'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
    }

    public function test_my_courses_pagination_page_2_with_completed_enrollments_returns_200_json(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        // Create 5 enrollments (mixing approved and completed) so page 2 with per_page=3 renders completed items
        for ($i = 1; $i <= 5; $i++) {
            $course = Course::create([
                'instructor_id' => $admin->id,
                'title' => "My Paginated Course {$i}",
                'description' => 'Pagination test course',
                'visibility' => 'public',
                'difficulty' => 'beginner',
                'pricing_model' => 'free',
                'status' => 'published',
            ]);

            Enrollment::create([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'status' => $i >= 4 ? Enrollment::STATUS_COMPLETED : Enrollment::STATUS_APPROVED,
                'enrolled_at' => now()->subDays($i),
            ]);
        }

        // Exact query string reported in production (AJAX request for page 2, per_page=3)
        $page2 = $this->actingAs($student)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson('/student/my-courses?page=2&status=all&search=&sort=latest&per_page=3');

        $page2->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('total', 5)
            ->assertJsonStructure(['html', 'pagination', 'total', 'from', 'to', 'hasPages', 'statusCounts']);

        $this->assertStringNotContainsString('View Certificate', (string) $page2->json('html'));
    }

    public function test_editing_published_course_keeps_it_published_and_public_unless_explicit_draft(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $instructor = User::factory()->create(['role' => 'instructor', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $instructor->id,
            'title' => 'Published Guitar Course',
            'description' => 'Live published course',
            'visibility' => 'public',
            'public_course' => true,
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 30000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        // Normal edit save (even if legacy form sent status=draft & visibility=draft without explicit_draft) MUST keep published & public
        $updateRes = $this->actingAs($admin)->putJson(route('admin.courses.update', $course->id), [
            'instructor_id' => $instructor->id,
            'title' => 'Published Guitar Course Updated',
            'description' => 'Updated live course',
            'visibility' => 'draft',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 30000,
            'price_currency' => 'TZS',
            'status' => 'draft',
        ]);

        $updateRes->assertOk()->assertJsonPath('course.status', 'published');
        $course->refresh();
        $this->assertSame('published', $course->status);
        $this->assertSame('public', $course->visibility);
        $this->assertTrue((bool) $course->public_course);

        // Explicit draft move still works when intentionally requested
        $draftRes = $this->actingAs($admin)->putJson(route('admin.courses.update', $course->id), [
            'instructor_id' => $instructor->id,
            'title' => 'Published Guitar Course Updated',
            'description' => 'Updated live course',
            'visibility' => 'draft',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 30000,
            'price_currency' => 'TZS',
            'status' => 'draft',
            'explicit_draft' => '1',
        ]);
        $draftRes->assertOk()->assertJsonPath('course.status', 'draft');
    }

    public function test_enroll_links_to_course_access_with_modular_choices_and_pesapal_uses_direct_checkout(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Modular Music Production',
            'description' => 'Learn modular music production',
            'visibility' => 'public',
            'public_course' => true,
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 40000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        $paidTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1: Studio Mixing',
            'is_free' => false,
            'price' => 12000,
            'order' => 0,
        ]);

        Lesson::create([
            'course_topic_id' => $paidTopic->id,
            'title' => 'EQ & Compression Basics',
            'lesson_type' => 'video',
            'video_type' => 'vault',
            'is_free' => false,
            'is_preview' => false,
            'order' => 0,
        ]);

        // 1. Course details page primary Enroll CTA links directly to /student/courses/{id}/access (not /checkout)
        $detailsRes = $this->get(route('courses.show', $course->id));
        $detailsRes->assertOk()
            ->assertSee(route('student.courses.access', $course->id), false);

        // 2. Unenrolled student opening /student/courses/{id}/access directly (no ?item_id) stays on access page
        //    and sees BOTH single-module and full-course unlock options (never auto-redirected to /checkout!)
        $accessRes = $this->actingAs($student)->get(route('student.courses.access', $course->id));
        $accessRes->assertOk()
            ->assertSee('mz-locked-module-wrapper', false)
            ->assertSee('Pay &amp; Unlock This Module', false)
            ->assertSee('Enroll / Pay Online', false);

        // 3. Checkout page renders Pesapal direct hosted checkout with ZERO cross-origin iframe
        $checkoutRes = $this->actingAs($student)->get(route('courses.checkout', $course->id));
        $checkoutRes->assertOk()
            ->assertDontSee('id="pesapalCheckoutIframe"', false);
    }

    public function test_catalog_cards_click_to_details_next_prev_never_403_and_mobile_drawer_present(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Full-Stack Production Mastery',
            'description' => 'Modular full-stack course',
            'visibility' => 'public',
            'public_course' => true,
            'difficulty' => 'intermediate',
            'pricing_model' => 'paid',
            'regular_price' => 1500000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        $freeTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 1: Core Foundations',
            'is_free' => true,
            'price' => 0,
            'order' => 0,
        ]);
        $paidTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Module 2: Production Systems',
            'is_free' => false,
            'price' => 950000,
            'order' => 1,
        ]);

        $freeLesson = Lesson::create([
            'course_topic_id' => $freeTopic->id,
            'title' => 'Welcome & Setup',
            'lesson_type' => 'text',
            'content_text' => '<p>Welcome to Module 1</p>',
            'is_free' => true,
            'is_preview' => true,
            'order' => 0,
        ]);
        $paidLesson = Lesson::create([
            'course_topic_id' => $paidTopic->id,
            'title' => 'Building Production Systems',
            'lesson_type' => 'text',
            'content_text' => '<p>Paid production content</p>',
            'is_free' => false,
            'is_preview' => false,
            'order' => 0,
        ]);

        // 1. /courses renders clickable cards pointing to /courses/{id} with NO inline video hijack
        $catalogRes = $this->get(route('courses.index'));
        $catalogRes->assertOk()
            ->assertSee('mz-clickable-course-card', false)
            ->assertSee(route('courses.show', $course->id), false)
            ->assertDontSee('data-mz-card-play', false);

        // 2. Unenrolled student on /student/courses/{id}/access gets next & previous with 200 OK (never 403!)
        $nextRes = $this->actingAs($student)->getJson(route('student.courses.item.next', [
            'courseId' => $course->id,
            'itemId' => $freeLesson->id,
            'type' => 'lesson',
        ]));
        $nextRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_id', $paidLesson->id)
            ->assertJsonPath('is_accessible', false);

        $prevRes = $this->actingAs($student)->getJson(route('student.courses.item.previous', [
            'courseId' => $course->id,
            'itemId' => $paidLesson->id,
            'type' => 'lesson',
        ]));
        $prevRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_id', $freeLesson->id)
            ->assertJsonPath('is_accessible', true);

        // 3. Free lesson completion without paid enrollment returns 200 OK (never 404)
        $completeRes = $this->actingAs($student)->postJson(route('student.courses.lesson.complete', $course->id), [
            'course_id' => $course->id,
            'lesson_id' => $freeLesson->id,
        ]);
        $completeRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('next_item.id', $paidLesson->id);

        // 4. Mobile app drawer elements present on /student/courses/{id}/access
        $accessRes = $this->actingAs($student)->get(route('student.courses.access', $course->id));
        $accessRes->assertOk()
            ->assertSee('mz-drawer-backdrop', false)
            ->assertSee('mz-mobile-drawer-header', false)
            ->assertSee('mobile-drawer-btn', false);
    }
}

