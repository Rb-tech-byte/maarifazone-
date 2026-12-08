<?php

namespace App\Services;

use App\Exceptions\WolinetException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Wolinet AI service — OpenAI-compatible client for chat completions, SSE streaming,
 * embeddings, browser search/fetch, image generation, and Maarifazone AI course tools.
 */
class WolinetService
{
    protected ?string $apiKey;

    protected string $baseUrl;

    protected string $model;

    protected int $timeout;

    protected ?SettingsRepository $settings;

    public function __construct(?SettingsRepository $settings = null)
    {
        $this->settings = $settings;

        $dbConfig = [];
        if ($settings !== null) {
            try {
                $loaded = $settings->get('ai.config', []);
                if (is_array($loaded)) {
                    $dbConfig = $loaded;
                }
            } catch (\Throwable) {
                $dbConfig = [];
            }
        }

        $envKey = config('wolinet.api_key');
        $dbKey = $dbConfig['wolinet_api_key'] ?? null;

        $resolvedKey = filled($dbKey) ? trim((string) $dbKey) : (filled($envKey) ? trim((string) $envKey) : null);
        $this->apiKey = $resolvedKey !== '' ? $resolvedKey : null;

        $resolvedBaseUrl = filled($dbConfig['wolinet_base_url'] ?? null)
            ? (string) $dbConfig['wolinet_base_url']
            : (string) config('wolinet.base_url', 'https://lango.wolinet.com/v1');
        $this->baseUrl = rtrim(trim($resolvedBaseUrl), '/');

        $this->model = filled($dbConfig['wolinet_model'] ?? null)
            ? trim((string) $dbConfig['wolinet_model'])
            : (string) config('wolinet.model', 'Wolinet Max');

        $this->timeout = max(5, (int) config('wolinet.timeout', 60));
    }

    public function isConfigured(): bool
    {
        return filled($this->apiKey);
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * Send a single-turn chat completion request to Wolinet AI.
     *
     * @param  array<string, mixed>  $options
     * @return array{content: string, raw: array<string, mixed>, usage: array<string, mixed>}
     */
    public function chat(string $prompt, array $options = []): array
    {
        $messages = [];

        if (filled($options['system'] ?? null)) {
            $messages[] = [
                'role' => 'system',
                'content' => (string) $options['system'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        return $this->chatMessages($messages, $options);
    }

    /**
     * Send a multi-turn OpenAI-compatible chat completion request to Wolinet AI.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $options
     * @return array{content: string, raw: array<string, mixed>, usage: array<string, mixed>}
     */
    public function chatMessages(array $messages, array $options = []): array
    {
        $payload = $this->buildChatPayload($messages, $options, false);
        $timeout = isset($options['timeout']) ? (int) $options['timeout'] : null;

        try {
            $response = $this->client($timeout, true)->post('/chat/completions', $payload);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI connection failed', [
                'endpoint' => '/chat/completions',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        $data = $this->ensureSuccessful($response, '/chat/completions');
        $content = (string) ($data['choices'][0]['message']['content'] ?? '');

        return [
            'content' => $content,
            'raw' => $data,
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }

    /**
     * Stream a chat completion via Server-Sent Events (SSE), invoking $onChunk for each content delta.
     *
     * @param  callable(string): void  $onChunk
     * @param  array<string, mixed>  $options
     */
    public function stream(string $prompt, callable $onChunk, array $options = []): void
    {
        $messages = is_array($options['messages'] ?? null) ? $options['messages'] : [];
        if ($messages === []) {
            if (filled($options['system'] ?? null)) {
                $messages[] = ['role' => 'system', 'content' => (string) $options['system']];
            }
            $messages[] = ['role' => 'user', 'content' => $prompt];
        }

        $payload = $this->buildChatPayload($messages, $options, true);
        $timeout = isset($options['timeout']) ? (int) $options['timeout'] : null;

        try {
            $response = $this->client($timeout, false)
                ->withHeaders(['Accept' => 'text/event-stream'])
                ->withOptions(['stream' => true])
                ->post('/chat/completions', $payload);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI stream connection failed', [
                'endpoint' => '/chat/completions',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI stream: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        if (! $response->successful()) {
            $this->ensureSuccessful($response, '/chat/completions');
        }

        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $chunk = $body->read(1024);
            if ($chunk === '') {
                continue;
            }

            $buffer .= $chunk;

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($this->processSseLine($line, $onChunk) === false) {
                    return;
                }
            }
        }

        $remaining = trim($buffer);
        if ($remaining !== '') {
            $this->processSseLine($remaining, $onChunk);
        }
    }

    /**
     * List available Wolinet AI models via GET /v1/models.
     *
     * @return array<int, mixed>
     */
    public function models(): array
    {
        try {
            $response = $this->client(null, true)->get('/models');
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI models lookup failed', [
                'endpoint' => '/models',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to fetch Wolinet AI models: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        $data = $this->ensureSuccessful($response, '/models');

        return is_array($data['data'] ?? null) ? $data['data'] : $data;
    }

    /**
     * Health check against GET https://lango.wolinet.com/health/liveliness.
     */
    public function ping(): bool
    {
        $healthUrl = $this->resolveHealthUrl();

        try {
            $response = Http::timeout(min(10, $this->timeout))->get($healthUrl);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Wolinet AI health probe failed', [
                'endpoint' => $healthUrl,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Generate dense vector embeddings via POST /v1/embeddings.
     *
     * @param  string|array<int, string>  $input
     * @return array<string, mixed>
     */
    public function embed(string|array $input, ?string $model = null): array
    {
        try {
            $response = $this->client(null, true)->post('/embeddings', [
                'model' => $model ?? 'Wolinet Embeddings',
                'input' => $input,
            ]);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI embeddings connection failed', [
                'endpoint' => '/embeddings',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI embeddings: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        return $this->ensureSuccessful($response, '/embeddings');
    }

    /**
     * Execute a web search via POST /v1/browser/search.
     *
     * @return array<string, mixed>
     */
    public function webSearch(string $query, int $limit = 5): array
    {
        try {
            $response = $this->client(null, true)->post('/browser/search', [
                'query' => $query,
                'limit' => $limit,
            ]);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI browser search connection failed', [
                'endpoint' => '/browser/search',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI web search: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        return $this->ensureSuccessful($response, '/browser/search');
    }

    /**
     * Fetch a web page via POST /v1/browser/fetch.
     *
     * @return array<string, mixed>
     */
    public function fetchPage(string $url, string $format = 'markdown'): array
    {
        try {
            $response = $this->client(null, true)->post('/browser/fetch', [
                'url' => $url,
                'format' => $format,
            ]);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI browser fetch connection failed', [
                'endpoint' => '/browser/fetch',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI page fetch: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        return $this->ensureSuccessful($response, '/browser/fetch');
    }

    /**
     * Generate an image via POST /v1/images/generations.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function generateImage(string $prompt, array $options = []): array
    {
        $payload = array_merge([
            'model' => 'Wolinet Max Image',
            'prompt' => $prompt,
        ], $options);

        try {
            $response = $this->client(null, true)->post('/images/generations', $payload);
        } catch (ConnectionException $e) {
            Log::error('Wolinet AI image generation connection failed', [
                'endpoint' => '/images/generations',
                'error' => $e->getMessage(),
            ]);

            throw new WolinetException('Unable to connect to Wolinet AI image generation: ' . $e->getMessage(), 0, 'network', '', $e);
        }

        return $this->ensureSuccessful($response, '/images/generations');
    }

    /**
     * Generate chat content with optional conversation history (Student AI Chat & Course description generator).
     *
     * @param  array<int, object>  $history
     */
    public function generateContent(string $prompt, array $history = []): string
    {
        if (! $this->isConfigured()) {
            Log::error('Wolinet API key is not configured.');

            return 'AI configuration is missing. Please contact the administrator.';
        }

        $messages = [];

        foreach ($history as $message) {
            $messages[] = [
                'role' => ! empty($message->is_ai) ? 'assistant' : 'user',
                'content' => (string) ($message->message ?? ''),
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
        ];

        try {
            $result = $this->chatMessages($messages, [
                'temperature' => 0.7,
                'max_tokens' => 1024,
            ]);

            return trim($result['content']) !== ''
                ? $result['content']
                : 'No response generated.';
        } catch (WolinetException) {
            return 'Sorry, I encountered an error providing a response. Please try again later.';
        } catch (\Throwable $e) {
            Log::error('Wolinet Service Exception', ['error' => $e->getMessage()]);

            return 'An error occurred while connecting to the AI service.';
        }
    }

    /**
     * Request structured JSON from Wolinet AI, falling back to a deterministic draft when unconfigured or offline.
     *
     * @return array{source: string, data: array<string, mixed>}
     */
    public function generateJson(string $prompt, callable $fallbackBuilder, int $maxOutputTokens = 4096): array
    {
        if (! $this->isConfigured()) {
            return ['source' => 'template', 'data' => $fallbackBuilder()];
        }

        try {
            $result = $this->chatMessages([
                [
                    'role' => 'system',
                    'content' => 'You are an expert educational content architect. Respond with strictly valid JSON only — no markdown code fences or extra prose.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ], [
                'temperature' => 0.5,
                'max_tokens' => $maxOutputTokens,
                'timeout' => min($this->timeout, 45),
            ]);

            $raw = $result['content'];
            $cleaned = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw));
            $decoded = json_decode($cleaned, true);

            if (is_array($decoded)) {
                return ['source' => 'wolinet', 'data' => $decoded];
            }

            Log::warning('Wolinet JSON generation returned non-JSON payload; using template fallback.');
        } catch (\Throwable $e) {
            Log::warning('Wolinet JSON generation exception', ['error' => $e->getMessage()]);
        }

        return ['source' => 'template', 'data' => $fallbackBuilder()];
    }

    /**
     * AI Course Builder: one prompt drafts title, sales copy, outcomes, requirements, SEO tags, and full curriculum.
     *
     * @return array{source: string, data: array<string, mixed>}
     */
    public function draftFullCourse(string $prompt, ?string $documentText = null): array
    {
        $topic = trim($prompt) ?: 'Modern Practical Mastery';
        $docSnippet = $documentText ? "\n\nReference document excerpt:\n" . mb_substr(trim($documentText), 0, 6000) : '';

        $aiPrompt = "You are an expert curriculum architect. Based on the following request{$docSnippet}, return a JSON object with keys: "
            . 'title (string), subtitle (string), description (string, 2-3 paragraphs HTML-safe sales copy), '
            . 'outcomes (array of 5 strings), requirements (array of 3 strings), '
            . 'seo_title (string), seo_description (string), seo_tags (comma-separated string), '
            . 'marketing_copy (object with email and social strings), '
            . 'topics (array of 3-4 objects, each with title, description, lessons: array of objects with title, duration_minutes, is_preview (bool), content_text (string)). '
            . "Request: {$topic}";

        return $this->generateJson($aiPrompt, function () use ($topic, $documentText) {
            $cleanTitle = ucwords(mb_substr($topic, 0, 72));
            $excerpt = $documentText ? ' Built from your uploaded reference material.' : '';

            return [
                'title' => $cleanTitle,
                'subtitle' => "A structured, hands-on program on {$cleanTitle} from fundamentals to real-world execution.",
                'description' => "<p>Master <strong>{$cleanTitle}</strong> with step-by-step lessons, guided practice, and measurable checkpoints.{$excerpt}</p><p>Designed for learners who want clear frameworks, practical templates, and immediate application.</p>",
                'outcomes' => [
                    "Explain core principles and architecture behind {$cleanTitle}",
                    'Apply structured workflows to solve real-world scenarios',
                    'Evaluate trade-offs, troubleshoot bottlenecks, and verify quality',
                    'Build and present a complete capstone deliverable',
                ],
                'requirements' => [
                    'Basic computer literacy and willingness to practice',
                    'No prior advanced experience required; fundamentals are covered in Module 1',
                ],
                'seo_title' => "{$cleanTitle} — Complete Course & Practical Guide",
                'seo_description' => "Learn {$cleanTitle} with structured video lessons, reading notes, and practical materials.",
                'seo_tags' => strtolower(implode(', ', array_slice(preg_split('/\s+/', preg_replace('/[^a-zA-Z0-9\s]/', '', $cleanTitle)), 0, 6))) . ', online course, maarifazone',
                'marketing_copy' => [
                    'email' => "Subject: New Course Open — {$cleanTitle}\n\nReady to master {$cleanTitle}? Enroll today for step-by-step video lectures, reading notes, and downloadable templates.",
                    'social' => "Launch alert: {$cleanTitle} is now live with interactive video lessons, articles, and downloadable resources. Start Module 1 free preview today!",
                ],
                'topics' => [
                    [
                        'title' => 'Module 1: Foundations & Core Mental Models',
                        'description' => 'Establish terminology, setup, and core principles.',
                        'lessons' => [
                            ['title' => "Welcome & Roadmap for {$cleanTitle}", 'duration_minutes' => 8, 'is_preview' => true, 'content_text' => '<p>Course overview, learning milestones, and how to get the most from each module.</p>'],
                            ['title' => 'Core Concepts & Key Terminology', 'duration_minutes' => 14, 'is_preview' => false, 'content_text' => '<p>Essential definitions and foundational patterns.</p>'],
                        ],
                    ],
                    [
                        'title' => 'Module 2: Practical Implementation',
                        'description' => 'Step-by-step workflows and guided exercises.',
                        'lessons' => [
                            ['title' => 'Guided Walkthrough & Setup', 'duration_minutes' => 18, 'is_preview' => false, 'content_text' => '<p>Hands-on implementation steps with checkpoints.</p>'],
                            ['title' => 'Common Pitfalls & Best Practices', 'duration_minutes' => 15, 'is_preview' => false, 'content_text' => '<p>How to avoid frequent mistakes and validate results.</p>'],
                        ],
                    ],
                    [
                        'title' => 'Module 3: Mastery & Capstone Review',
                        'description' => 'Apply everything in a realistic scenario.',
                        'lessons' => [
                            ['title' => 'Capstone Brief & Evaluation Rubric', 'duration_minutes' => 12, 'is_preview' => false, 'content_text' => '<p>Capstone instructions and grading criteria.</p>'],
                        ],
                    ],
                ],
            ];
        });
    }

    /**
     * AI Studio: generate reviewable artifacts for curriculum, lessons, reading notes, slides, FAQs, or marketing copy.
     *
     * @param  array<string, mixed>  $context
     * @return array{source: string, data: array<string, mixed>}
     */
    public function generateStudioContent(string $mode, string $prompt, array $context = []): array
    {
        $topic = trim($prompt) ?: ($context['course_title'] ?? 'Course Topic');
        $docText = $context['document_text'] ?? null;
        $docPart = $docText ? "\n\nUploaded Document Content:\n" . mb_substr((string) $docText, 0, 6000) : '';

        $instructions = match ($mode) {
            'outline' => 'Return JSON { "topics": [ { "title": string, "description": string, "lessons": [ { "title": string, "duration_minutes": int, "is_preview": bool } ] } ] }.',
            'lesson_text' => 'Return JSON { "title": string, "content_text": string (rich HTML), "key_takeaways": [string] }.',
            'learning_materials' => 'Return JSON { "title": string, "summary": string, "reading_notes": string (rich HTML), "resource_checklist": [string] }.',
            'slide_deck_outline' => 'Return JSON { "title": string, "slides": [ { "slide_number": int, "headline": string, "talking_points": [string] } ] }.',
            'faqs' => 'Return JSON { "faqs": [ { "question": string, "answer": string } ] } with 5 items.',
            'marketing_copy' => 'Return JSON { "titles": [string, string, string], "seo_title": string, "seo_description": string, "seo_tags": string, "email": string, "social": string }.',
            default => 'Return JSON { "text": string }.',
        };

        $fullPrompt = "AI Studio Mode: {$mode}. {$instructions}\nTopic/Prompt: {$topic}{$docPart}";

        return $this->generateJson($fullPrompt, function () use ($mode, $topic) {
            return match ($mode) {
                'outline' => [
                    'topics' => [
                        ['title' => "Section 1: Introduction to {$topic}", 'description' => 'Core foundations', 'lessons' => [
                            ['title' => "Overview of {$topic}", 'duration_minutes' => 10, 'is_preview' => true],
                            ['title' => 'Key Principles & Setup', 'duration_minutes' => 15, 'is_preview' => false],
                        ]],
                        ['title' => "Section 2: Applied {$topic}", 'description' => 'Hands-on execution', 'lessons' => [
                            ['title' => 'Practical Case Study', 'duration_minutes' => 20, 'is_preview' => false],
                            ['title' => 'Review & Next Steps', 'duration_minutes' => 12, 'is_preview' => false],
                        ]],
                    ],
                ],
                'lesson_text' => [
                    'title' => $topic,
                    'content_text' => "<h3>{$topic}</h3><p>In this lesson, we break down the essential concepts behind <strong>{$topic}</strong> and walk through practical steps you can apply immediately.</p><ul><li>Understand the primary objective and constraints.</li><li>Follow the repeatable workflow checklist.</li><li>Verify your output against quality benchmarks.</li></ul>",
                    'key_takeaways' => [
                        "Core mechanism of {$topic}",
                        'Step-by-step execution checklist',
                        'Verification and troubleshooting tips',
                    ],
                ],
                'learning_materials' => [
                    'title' => "Reference Guide & Notes: {$topic}",
                    'summary' => "Key theoretical principles, frameworks, and reference architecture for {$topic}.",
                    'reading_notes' => "<p>This reference guide synthesizes core principles and architectural patterns for <strong>{$topic}</strong>.</p>",
                    'resource_checklist' => [
                        "Core architecture documentation for {$topic}",
                        'Step-by-step implementation notes',
                        'Best practices and troubleshooting checklist',
                    ],
                ],
                'slide_deck_outline' => [
                    'title' => "Slide Deck: Master {$topic}",
                    'slides' => [
                        ['slide_number' => 1, 'headline' => "Introduction to {$topic}", 'talking_points' => ['Welcome and objectives', 'Foundational terminology', 'Roadmap overview']],
                        ['slide_number' => 2, 'headline' => 'Core Concepts & Mechanisms', 'talking_points' => ['How the workflow operates', 'Key inputs and outputs', 'Common misconceptions']],
                        ['slide_number' => 3, 'headline' => 'Real-World Application & Review', 'talking_points' => ['Live scenario walkthrough', 'Measuring success', 'Recommended next modules']],
                    ],
                ],
                'faqs' => [
                    'faqs' => [
                        ['question' => "Who is this {$topic} course designed for?", 'answer' => 'Learners seeking practical, step-by-step mastery from foundational concepts to real-world execution.'],
                        ['question' => 'Do I get lifetime access and updates?', 'answer' => 'Yes, once enrolled you retain full access to all video lessons, notes, and downloadable materials.'],
                        ['question' => 'What learning materials are provided?', 'answer' => 'Every topic includes video lectures, readable lecture notes, and downloadable PDF/PPT presentation materials.'],
                    ],
                ],
                'marketing_copy' => [
                    'titles' => [
                        "{$topic}: Complete Practical Bootcamp",
                        "Mastering {$topic} From First Principles",
                        "Applied {$topic} for Real-World Results",
                    ],
                    'seo_title' => "{$topic} | Online Course & Maarifa",
                    'seo_description' => "Build real-world skills in {$topic} with structured video lessons, reading notes, and downloadable materials.",
                    'seo_tags' => strtolower($topic) . ', online learning, practical course, maarifazone',
                    'email' => "Hi there,\n\nEnrollment is open for {$topic}. Inside you will find structured modules, video lectures, and downloadable templates.\n\nSee you inside!",
                    'social' => "Level up your skills with {$topic} — hands-on video lessons, reading notes, and real-world materials. Enroll now!",
                ],
                default => ['text' => "Generated content for {$topic}."],
            };
        });
    }

    /**
     * Build a configured HTTP client for Wolinet AI (never logs credentials, retries only ConnectionException).
     */
    protected function client(?int $timeout = null, bool $withRetry = true): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new WolinetException('Wolinet API key is not configured.', 401, 'auth');
        }

        $request = Http::baseUrl($this->baseUrl)
            ->timeout($timeout ?? $this->timeout)
            ->withToken((string) $this->apiKey)
            ->acceptJson()
            ->asJson();

        if ($withRetry) {
            $request = $request->retry(
                2,
                500,
                fn (\Throwable $exception) => $exception instanceof ConnectionException,
                throw: false
            );
        }

        return $request;
    }

    /**
     * Build an OpenAI-compatible chat completions request body.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    protected function buildChatPayload(array $messages, array $options, bool $stream): array
    {
        $payload = [
            'model' => (string) ($options['model'] ?? $this->model),
            'messages' => array_values($messages),
            'stream' => $stream,
        ];

        foreach (['temperature', 'max_tokens', 'top_p', 'tools', 'tool_choice', 'response_format', 'stop'] as $key) {
            if (array_key_exists($key, $options) && $options[$key] !== null) {
                $payload[$key] = $options[$key];
            }
        }

        return $payload;
    }

    /**
     * Validate an HTTP response or log safely and throw a mapped WolinetException.
     *
     * @return array<string, mixed>
     */
    protected function ensureSuccessful(Response $response, string $endpoint): array
    {
        if (! $response->successful()) {
            $exception = WolinetException::fromResponse($response, "Wolinet AI {$endpoint} failed");

            Log::error('Wolinet AI request failed', [
                'endpoint' => $endpoint,
                'status' => $exception->statusCode,
                'category' => $exception->errorCategory,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    /**
     * Parse a single SSE line. Returns false when stream termination ([DONE]) is encountered.
     *
     * @param  callable(string): void  $onChunk
     */
    protected function processSseLine(string $line, callable $onChunk): bool
    {
        if ($line === '' || str_starts_with($line, ':')) {
            return true;
        }

        if (! str_starts_with($line, 'data:')) {
            return true;
        }

        $payload = trim(substr($line, 5));
        if ($payload === '') {
            return true;
        }

        if ($payload === '[DONE]') {
            return false;
        }

        $decoded = json_decode($payload, true);
        if (! is_array($decoded)) {
            return true;
        }

        $delta = $decoded['choices'][0]['delta']['content'] ?? null;
        if (is_string($delta) && $delta !== '') {
            $onChunk($delta);
        }

        return true;
    }

    /**
     * Resolve the Wolinet liveness health probe URL from base_url.
     */
    protected function resolveHealthUrl(): string
    {
        $parts = parse_url($this->baseUrl);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return 'https://lango.wolinet.com/health/liveliness';
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return "{$parts['scheme']}://{$parts['host']}{$port}/health/liveliness";
    }
}

