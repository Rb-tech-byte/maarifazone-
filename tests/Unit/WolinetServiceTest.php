<?php

namespace Tests\Unit;

use App\Exceptions\WolinetException;
use App\Services\WolinetService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WolinetServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'wolinet.api_key' => 'test-wolinet-secret-key',
            'wolinet.base_url' => 'https://lango.wolinet.com/v1',
            'wolinet.model' => 'Wolinet Max',
            'wolinet.timeout' => 30,
        ]);
    }

    public function test_chat_sends_openai_compatible_payload_and_returns_content_raw_and_usage(): void
    {
        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response([
                'id' => 'chatcmpl-123',
                'model' => 'Wolinet Max',
                'choices' => [
                    [
                        'index' => 0,
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Wolinet AI delivers fast reasoning and multimodal capabilities.',
                        ],
                        'finish_reason' => 'stop',
                    ],
                ],
                'usage' => [
                    'prompt_tokens' => 12,
                    'completion_tokens' => 10,
                    'total_tokens' => 22,
                ],
            ], 200),
        ]);

        $service = new WolinetService();
        $result = $service->chat('Introduce Wolinet AI in one sentence.', [
            'system' => 'Be concise.',
            'temperature' => 0.2,
            'max_tokens' => 128,
        ]);

        $this->assertSame('Wolinet AI delivers fast reasoning and multimodal capabilities.', $result['content']);
        $this->assertSame('chatcmpl-123', $result['raw']['id']);
        $this->assertSame(22, $result['usage']['total_tokens']);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://lango.wolinet.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-wolinet-secret-key')
                && $request['model'] === 'Wolinet Max'
                && $request['stream'] === false
                && $request['temperature'] === 0.2
                && $request['max_tokens'] === 128
                && $request['messages'][0]['role'] === 'system'
                && $request['messages'][1]['role'] === 'user';
        });
    }

    public function test_stream_parses_sse_chunks_and_stops_at_done(): void
    {
        $sseBody = implode("\n", [
            'data: {"choices":[{"delta":{"content":"Hello "}}]}',
            '',
            'data: {"choices":[{"delta":{"content":"Wolinet"}}]}',
            'data: {"choices":[{"delta":{"content":"!"}}]}',
            'data: [DONE]',
            'data: {"choices":[{"delta":{"content":"should-not-be-read"}}]}',
        ]);

        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response(
                $sseBody,
                200,
                ['Content-Type' => 'text/event-stream']
            ),
        ]);

        $chunks = [];
        $service = new WolinetService();
        $service->stream('Say hello', function (string $delta) use (&$chunks): void {
            $chunks[] = $delta;
        });

        $this->assertSame(['Hello ', 'Wolinet', '!'], $chunks);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://lango.wolinet.com/v1/chat/completions'
                && $request['stream'] === true
                && $request->hasHeader('Authorization', 'Bearer test-wolinet-secret-key');
        });
    }

    public function test_models_and_ping_hit_expected_wolinet_endpoints(): void
    {
        Http::fake([
            'https://lango.wolinet.com/v1/models' => Http::response([
                'object' => 'list',
                'data' => [
                    ['id' => 'Wolinet Max', 'object' => 'model'],
                    ['id' => 'Wolinet Embeddings', 'object' => 'model'],
                ],
            ], 200),
            'https://lango.wolinet.com/health/liveliness' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = new WolinetService();

        $models = $service->models();
        $this->assertCount(2, $models);
        $this->assertSame('Wolinet Max', $models[0]['id']);
        $this->assertTrue($service->ping());
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: string}>
     */
    public static function errorStatusCodeProvider(): array
    {
        return [
            '400 validation' => [400, 'validation', 'Invalid request payload'],
            '401 auth' => [401, 'auth', 'Invalid API key'],
            '403 forbidden' => [403, 'forbidden', 'Access denied'],
            '429 rate_limit' => [429, 'rate_limit', 'Rate limit exceeded'],
            '502 retry' => [502, 'retry', 'Bad gateway'],
            '503 retry' => [503, 'retry', 'Service unavailable'],
        ];
    }

    #[DataProvider('errorStatusCodeProvider')]
    public function test_error_status_codes_map_to_wolinet_exception_categories_without_retrying_4xx(
        int $status,
        string $expectedCategory,
        string $errorMessage
    ): void {
        Http::fake([
            'https://lango.wolinet.com/v1/chat/completions' => Http::response([
                'error' => ['message' => $errorMessage],
            ], $status),
        ]);

        $service = new WolinetService();

        try {
            $service->chat('Test failure');
            $this->fail("Expected WolinetException for HTTP {$status}.");
        } catch (WolinetException $e) {
            $this->assertSame($status, $e->statusCode);
            $this->assertSame($expectedCategory, $e->errorCategory);
            $this->assertStringContainsString($errorMessage, $e->getMessage());
            $this->assertStringNotContainsString('test-wolinet-secret-key', $e->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_optional_wolinet_endpoints_embeddings_search_fetch_and_images(): void
    {
        Http::fake([
            'https://lango.wolinet.com/v1/embeddings' => Http::response([
                'data' => [['embedding' => [0.11, 0.22, 0.33], 'index' => 0]],
            ], 200),
            'https://lango.wolinet.com/v1/browser/search' => Http::response([
                'results' => [['title' => 'Wolinet Docs', 'url' => 'https://docs.wolinet.com']],
            ], 200),
            'https://lango.wolinet.com/v1/browser/fetch' => Http::response([
                'url' => 'https://docs.wolinet.com',
                'content' => '# Wolinet AI Docs',
            ], 200),
            'https://lango.wolinet.com/v1/images/generations' => Http::response([
                'data' => [['url' => 'https://cdn.wolinet.com/img-1.png']],
            ], 200),
        ]);

        $service = new WolinetService();

        $embed = $service->embed('Semantic search text');
        $this->assertSame([0.11, 0.22, 0.33], $embed['data'][0]['embedding']);

        $search = $service->webSearch('Wolinet AI', 3);
        $this->assertSame('Wolinet Docs', $search['results'][0]['title']);

        $page = $service->fetchPage('https://docs.wolinet.com', 'markdown');
        $this->assertSame('# Wolinet AI Docs', $page['content']);

        $image = $service->generateImage('Modern classroom illustration');
        $this->assertSame('https://cdn.wolinet.com/img-1.png', $image['data'][0]['url']);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://lango.wolinet.com/v1/embeddings' && $r['model'] === 'Wolinet Embeddings');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://lango.wolinet.com/v1/browser/search' && $r['limit'] === 3);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://lango.wolinet.com/v1/browser/fetch' && $r['format'] === 'markdown');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://lango.wolinet.com/v1/images/generations' && $r['model'] === 'Wolinet Max Image');
    }

    public function test_unconfigured_service_handles_generate_content_and_generate_json_gracefully(): void
    {
        config(['wolinet.api_key' => null]);

        $service = new WolinetService();

        $this->assertFalse($service->isConfigured());
        $this->assertSame(
            'AI configuration is missing. Please contact the administrator.',
            $service->generateContent('Hello')
        );

        $fallback = $service->generateJson('Build JSON', fn () => ['fallback' => true]);
        $this->assertSame('template', $fallback['source']);
        $this->assertTrue($fallback['data']['fallback']);
    }
}
