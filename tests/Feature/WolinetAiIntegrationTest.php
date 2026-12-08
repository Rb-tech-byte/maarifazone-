<?php

namespace Tests\Feature;

use App\Models\AiChatMessage;
use App\Models\User;
use App\Services\SettingsRepository;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class WolinetAiIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        URL::forceRootUrl('http://localhost');

        config([
            'wolinet.api_key' => 'feature-test-wolinet-key',
            'wolinet.base_url' => 'https://lango.wolinet.com/v1',
            'wolinet.model' => 'Wolinet Max',
            'wolinet.timeout' => 30,
        ]);

        // Clear any DB-stored ai.config inside this transaction so config() controls tests deterministically
        app(SettingsRepository::class)->set('ai.config', [], 'ai', 'array', true);
    }

    public function test_student_ai_chat_send_message_uses_wolinet_and_persists_history(): void
    {
        $student = User::where('role', 'student')->first()
            ?? User::factory()->create(['role' => 'student']);

        AiChatMessage::create([
            'user_id' => $student->id,
            'message' => 'Earlier question',
            'is_ai' => false,
        ]);
        AiChatMessage::create([
            'user_id' => $student->id,
            'message' => 'Earlier answer',
            'is_ai' => true,
        ]);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response([
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Wolinet AI tutor reply for your course question.',
                        ],
                    ],
                ],
                'usage' => ['total_tokens' => 42],
            ], 200),
        ]);

        $response = $this->actingAs($student)->postJson(route('student.ai-chat.send'), [
            'message' => 'Explain bass guitar scales.',
        ]);

        $response->assertOk()
            ->assertJsonPath('user_message.message', 'Explain bass guitar scales.')
            ->assertJsonPath('ai_message.message', 'Wolinet AI tutor reply for your course question.')
            ->assertJsonPath('ai_message.is_ai', true);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://lango.wolinet.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer feature-test-wolinet-key')
                && $request['model'] === 'Wolinet Max'
                && count($request['messages']) >= 3
                && $request['messages'][count($request['messages']) - 1]['content'] === 'Explain bass guitar scales.';
        });
    }

    public function test_admin_course_builder_ai_endpoints_use_wolinet(): void
    {
        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin']);

        $draftPayload = json_encode([
            'title' => 'Practical Bass Mastery',
            'subtitle' => 'Step-by-step bass foundation',
            'description' => '<p>Master bass guitar grooves.</p>',
            'outcomes' => ['Play major scales'],
            'requirements' => ['A 4-string bass'],
            'seo_title' => 'Practical Bass Mastery',
            'seo_description' => 'Learn bass guitar online.',
            'seo_tags' => 'bass, music, maarifa23',
            'marketing_copy' => ['email' => 'Enroll now', 'social' => 'New bass course'],
            'topics' => [
                [
                    'title' => 'Module 1: Groove Basics',
                    'description' => 'Foundational timing',
                    'lessons' => [
                        ['title' => 'Intro to Rhythm', 'duration_minutes' => 10, 'is_preview' => true, 'content_text' => '<p>Welcome</p>'],
                    ],
                ],
            ],
        ]);

        $studioPayload = json_encode([
            'faqs' => [
                ['question' => 'Do I need a bass guitar?', 'answer' => 'Yes, any 4-string bass works.'],
            ],
        ]);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [['message' => ['content' => '<h2>Overview</h2><p>Great course description.</p>']]],
                ], 200)
                ->push([
                    'choices' => [['message' => ['content' => $draftPayload]]],
                ], 200)
                ->push([
                    'choices' => [['message' => ['content' => $studioPayload]]],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.courses.generate-description'), ['title' => 'Practical Bass Mastery'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('description', '<h2>Overview</h2><p>Great course description.</p>');

        $this->actingAs($admin)
            ->postJson(route('admin.courses.ai-builder'), ['prompt' => 'Practical Bass Mastery'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'wolinet')
            ->assertJsonPath('draft.title', 'Practical Bass Mastery');

        $this->actingAs($admin)
            ->postJson(route('admin.courses.ai-studio'), [
                'mode' => 'faqs',
                'prompt' => 'Practical Bass Mastery',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('source', 'wolinet')
            ->assertJsonPath('data.faqs.0.question', 'Do I need a bass guitar?');
    }

    public function test_admin_ai_settings_page_and_update_preserve_saved_key_when_blank(): void
    {
        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.settings.ai'))
            ->assertOk()
            ->assertSee('Wolinet AI Configuration')
            ->assertDontSee('feature-test-wolinet-key');

        $this->actingAs($admin)
            ->put(route('admin.settings.ai.update'), [
                'wolinet_api_key' => 'saved-admin-wolinet-key',
                'wolinet_base_url' => 'https://lango.wolinet.com/v1',
                'wolinet_model' => 'Wolinet Max',
            ])
            ->assertRedirect();

        $saved = app(SettingsRepository::class)->get('ai.config', []);
        $this->assertSame('saved-admin-wolinet-key', $saved['wolinet_api_key']);
        $this->assertSame('Wolinet Max', $saved['wolinet_model']);

        // Submitting blank API key must keep existing saved key intact
        $this->actingAs($admin)
            ->put(route('admin.settings.ai.update'), [
                'wolinet_api_key' => '',
                'wolinet_base_url' => 'https://lango.wolinet.com/v1',
                'wolinet_model' => 'Wolinet Max',
            ])
            ->assertRedirect();

        $afterBlank = app(SettingsRepository::class)->get('ai.config', []);
        $this->assertSame('saved-admin-wolinet-key', $afterBlank['wolinet_api_key']);
    }

    public function test_admin_course_builder_and_details_views_use_unified_ai_card_and_fa5_icons(): void
    {
        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin']);
        $course = \App\Models\Course::first();

        $createResp = $this->actingAs($admin)->get(route('admin.courses.create'));
        $createResp->assertOk()
            ->assertSee('Create Course with AI')
            ->assertDontSee('aiCourseBuilderModal')
            ->assertDontSee('aiStudioModal')
            ->assertDontSee('fa-solid');

        if ($course) {
            $editResp = $this->actingAs($admin)->get(route('admin.courses.edit', $course->id));
            $editResp->assertOk()
                ->assertSee('Create Course with AI')
                ->assertDontSee('fa-solid');

            $showResp = $this->actingAs($admin)->get(route('admin.courses.show', $course->id));
            $showResp->assertOk()
                ->assertSee($course->title)
                ->assertSee('mz-cd-card')
                ->assertDontSee('fa-solid');
        }
    }

    public function test_ai_course_builder_returns_honest_error_instead_of_hardcoded_template_when_unconfigured(): void
    {
        config(['wolinet.api_key' => null]);

        $admin = User::where('role', 'admin')->first()
            ?? User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->postJson(route('admin.courses.ai-builder'), ['prompt' => 'Solar Energy Engineering'])
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }
}

