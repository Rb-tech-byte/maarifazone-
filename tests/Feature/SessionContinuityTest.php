<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SessionContinuityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_guest_clicking_checkout_continues_directly_to_checkout_after_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'learner@maarifa23.com',
            'password' => Hash::make('StrongPass123!'),
            'is_approved' => true,
            'email_verified_at' => now(),
            'password_changed_at' => now(),
        ]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Cloud Architecture',
            'description' => 'Cloud architecture course',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 30000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        $checkoutUrl = route('courses.checkout', $course->id);

        // 1. Guest clicks Enroll / Pay Online -> redirected to login with intended checkout stored
        $this->get($checkoutUrl)->assertRedirect(route('login'));

        // 2. Guest logs in -> resumes directly at checkout instead of student dashboard
        $loginRes = $this->post(route('login'), [
            'email' => $student->email,
            'password' => 'StrongPass123!',
        ]);

        $loginRes->assertRedirect("/courses/{$course->id}/checkout");
    }

    public function test_guest_clicking_checkout_and_registering_continues_directly_to_checkout(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Bass Guitar Fundamentals',
            'description' => 'Bass guitar course',
            'visibility' => 'public',
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 20000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        // Guest clicks checkout -> redirected to login -> navigates to register -> submits registration
        $this->get(route('courses.checkout', $course->id))->assertRedirect(route('login'));
        $this->get(route('register'))->assertOk();

        $registerRes = $this->post(route('register'), [
            'first_name' => 'Amina',
            'last_name' => 'Juma',
            'email' => 'amina.new@maarifa23.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'terms' => '1',
        ]);

        $registerRes->assertRedirect("/courses/{$course->id}/checkout");
    }

    public function test_admin_idle_logout_on_course_builder_returns_to_course_builder_after_relogin(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin.resume@maarifa23.com',
            'password' => Hash::make('AdminPass123!'),
            'is_approved' => true,
            'email_verified_at' => now(),
            'password_changed_at' => now(),
        ]);

        // Simulate an idle-expired admin session visiting /admin/courses/create
        $expiredRes = $this->actingAs($admin)
            ->withSession(['last_activity_ts' => now()->subMinutes(15)->timestamp])
            ->get(route('admin.courses.create'));

        $expiredRes->assertRedirect();
        $location = (string) $expiredRes->headers->get('Location');
        $this->assertStringContainsString('/login', $location);
        $this->assertStringContainsString(urlencode('/admin/courses/create'), $location);

        // Admin signs back in -> lands straight back on /admin/courses/create (where JS restores local draft)
        $reloginRes = $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'AdminPass123!',
        ]);

        $reloginRes->assertRedirect('/admin/courses/create');
    }

    public function test_intended_redirect_blocks_external_hosts_and_cross_role_admin_paths(): void
    {
        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'student.safe@maarifa23.com',
            'password' => Hash::make('SafePass123!'),
            'is_approved' => true,
            'email_verified_at' => now(),
            'password_changed_at' => now(),
        ]);

        // Open redirect attempt must be rejected
        $openRedirectRes = $this->withSession(['url.intended' => 'https://evil.example/steal'])
            ->post(route('login'), [
                'email' => $student->email,
                'password' => 'SafePass123!',
                'redirect' => 'https://evil.example/steal',
            ]);
        $openRedirectRes->assertRedirect(route('student.dashboard'));

        $this->get('/logout');
        auth()->logout();

        // Student logging in when session has an /admin/* intended path must go to student dashboard
        $roleGuardRes = $this->withSession(['url.intended' => '/admin/courses/create'])
            ->post(route('login'), [
                'email' => $student->email,
                'password' => 'SafePass123!',
            ]);
        $roleGuardRes->assertRedirect(route('student.dashboard'));
    }

    public function test_course_builder_keepalive_and_draft_hooks_work_cleanly(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_approved' => true,
            'password_changed_at' => now(),
        ]);

        $builderRes = $this->actingAs($admin)->get(route('admin.courses.create'));
        $builderRes->assertOk()
            ->assertSee('data-no-draft="1"', false)
            ->assertSee('/admin/media/session-keepalive', false);

        $keepaliveRes = $this->actingAs($admin)
            ->getJson(route('media.upload.keepalive'));
        $keepaliveRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['ok', 'csrf']);

        // Idle-expired AJAX keepalive returns 401 JSON with login_url pointing back to builder
        $expiredAjax = $this->actingAs($admin)
            ->withSession(['last_activity_ts' => now()->subMinutes(15)->timestamp])
            ->withHeader('Referer', url('/admin/courses/create'))
            ->getJson(route('media.upload.keepalive'));

        $expiredAjax->assertUnauthorized()
            ->assertJsonStructure(['message', 'login_url']);
        $this->assertStringContainsString(urlencode('/admin/courses/create'), (string) $expiredAjax->json('login_url'));
    }
}

