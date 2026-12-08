<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Course;
use App\Models\CourseTopic;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LanguageManagerService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SwahiliEnglishLocalizationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
    }

    public function test_only_english_and_swahili_are_supported_and_all_translation_files_have_full_parity(): void
    {
        $locales = app(LanguageManagerService::class)->getSupportedLocales();

        $this->assertSame(['en', 'sw'], array_keys($locales));
        $this->assertSame('English', $locales['en']['native']);
        $this->assertSame('Kiswahili', $locales['sw']['native']);

        foreach (['auth', 'frontend', 'instructor', 'student'] as $group) {
            $en = Arr::dot(require resource_path("lang/en/{$group}.php"));
            $sw = Arr::dot(require resource_path("lang/sw/{$group}.php"));

            $this->assertSame(
                [],
                array_keys(array_diff_key($en, $sw)),
                "Missing Swahili keys in {$group}.php"
            );
            $this->assertSame(
                [],
                array_keys(array_diff_key($sw, $en)),
                "Extra Swahili keys missing in en/{$group}.php"
            );
        }

        $this->assertFileExists(resource_path('lang/vendor/cookie-consent/sw/texts.php'));
    }

    public function test_switching_to_swahili_persists_across_pages_and_translates_storefront_auth_and_student_player(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_approved' => true, 'password_changed_at' => now()]);
        $student = User::factory()->create(['role' => 'student', 'is_approved' => true, 'password_changed_at' => now()]);

        $course = Course::create([
            'instructor_id' => $admin->id,
            'title' => 'Upigaji wa Bass Guitar',
            'description' => 'Kozi ya gitaa la besi',
            'visibility' => 'public',
            'public_course' => true,
            'difficulty' => 'beginner',
            'pricing_model' => 'paid',
            'regular_price' => 50000,
            'price_currency' => 'TZS',
            'status' => 'published',
        ]);

        $paidTopic = CourseTopic::create([
            'course_id' => $course->id,
            'title' => 'Moduli ya Pili',
            'is_free' => false,
            'price' => 20000,
            'order' => 0,
        ]);

        Lesson::create([
            'course_topic_id' => $paidTopic->id,
            'title' => 'Somo la Kwanza',
            'lesson_type' => 'text',
            'content_text' => '<p>Maelezo</p>',
            'is_free' => false,
            'is_preview' => false,
            'order' => 0,
        ]);

        // 1. Switch locale to Swahili via dedicated route -> stores session + plain cookie
        $switchRes = $this->from(route('courses'))->get(route('locale.switch', 'sw'));
        $switchRes->assertRedirect(route('courses'))
            ->assertSessionHas('locale', 'sw')
            ->assertPlainCookie(SetLocale::COOKIE_NAME, 'sw');

        // 2. Storefront homepage renders Swahili UI
        $homeRes = $this->withSession(['locale' => 'sw'])->get(route('home'));
        $homeRes->assertOk()
            ->assertSee('lang="sw"', false)
            ->assertSee('Jifunze bila mipaka,')
            ->assertSee('Kwa nini ujifunze nasi')
            ->assertSee('Endelea kupata taarifa');

        // 3. Courses catalog renders Swahili filters & labels
        $catalogRes = $this->withSession(['locale' => 'sw'])->get(route('courses'));
        $catalogRes->assertOk()
            ->assertSee('ORODHA YA KOZI')
            ->assertSee('Kategoria Zote')
            ->assertSee('Futa Vichujio');

        // 4. Login page renders Swahili UI & EN/SW switcher
        $loginRes = $this->withSession(['locale' => 'sw'])->get(route('login'));
        $loginRes->assertOk()
            ->assertSee('Karibu tena')
            ->assertSee('Rudi kwenye tovuti')
            ->assertSee('Kiswahili');

        // 5. Student course-access & locked paywall render Swahili UI
        $accessRes = $this->actingAs($student)->withSession(['locale' => 'sw'])->get(route('student.courses.access', $course->id));
        $accessRes->assertOk()
            ->assertSee('Moduli ya Kulipia')
            ->assertSee('Fungua Moduli Hii Pekee')
            ->assertSee('Fungua Kozi Nzima');

        // 6. Switch back to English via ?lang=en works immediately
        $enRes = $this->withSession(['locale' => 'sw'])->get(route('courses', ['lang' => 'en']));
        $enRes->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('COURSE CATALOG')
            ->assertSee('Reset Filters');
    }

    public function test_cookie_persists_swahili_when_session_is_fresh(): void
    {
        $res = $this->withUnencryptedCookie(SetLocale::COOKIE_NAME, 'sw')->get(route('login'));
        $res->assertOk()
            ->assertSee('lang="sw"', false)
            ->assertSee('Karibu tena');
    }
}

