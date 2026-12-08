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
 * embeddings, browser search/fetch, image generation, and Maarifa23 AI course authoring.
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
     * Core brand identity & clean-output guardrail injected into Wolinet AI chat requests.
     */
    public function defaultSystemPrompt(): string
    {
        return implode("\n", [
            'You are Maarifa23 AI, powered by Wolinet AI — the official learning and course-authoring assistant on Maarifa23 (https://maarifa23.com).',
            'Identity & Brand Rules:',
            '- If asked who you are, what model you are, or who built you, state concisely that you are Maarifa23 AI, powered by Wolinet AI.',
            '- Never mention, claim to be, or reference DeepSeek, OpenAI, Anthropic, Google, Meta, Qwen, or any third-party AI company, app, or website.',
            'Output Quality & Safety Hygiene:',
            '- Respond directly to the user in the exact language they write in (English or Swahili by default). Never emit unrequested Chinese text.',
            '- Never output internal safety tags, moderation verdicts, XML/HTML scratchpad tags (such as <ds_safety>, <think>, <safety>, <reasoning>), or classification labels (such as [用户未成年], [分类], [判定], [规则], or stray "Safe" tokens).',
            '- Provide helpful, original, domain-accurate, and concise answers.',
        ]);
    }

    /**
     * Strip leaked upstream safety/reasoning tags, Chinese moderation blocks, and third-party vendor self-references.
     */
    public function sanitizeOutput(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $clean = str_replace(["\r\n", "\r"], "\n", $text);

        // 1. Remove paired internal safety / reasoning / thinking XML blocks (including glued trailing "Safe"/"Unsafe" tokens)
        $clean = (string) preg_replace(
            '/<(ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)\b[^>]*>.*?<\/\1>(?:\s*(?:Safe|Unsafe)\b)?/is',
            ' ',
            $clean
        );

        // 2. Remove any unclosed opening internal safety / reasoning tag to end of string
        $clean = (string) preg_replace(
            '/<(ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)\b[^>]*>.*$/is',
            '',
            $clean
        );

        // 3. Remove any stray closing internal tags + glued "Safe"/"Unsafe" token
        $clean = (string) preg_replace(
            '/<\/(?:ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)>(?:\s*(?:Safe|Unsafe)\b)?/i',
            ' ',
            $clean
        );

        // 4. Remove leaked Chinese moderation metadata lines (e.g. [用户未成年]否, [分类]其他, [判定]..., [规则]无)
        $clean = (string) preg_replace(
            '/^\s*\[(?:用户未成年|分类|判定|规则|安全|风险|标签|审核)\][^\n]*$/mu',
            '',
            $clean
        );

        // 5. Neutralize accidental third-party upstream vendor disclosures
        $clean = (string) preg_replace('/\s*\(\s*深度求索\s*\)/u', '', $clean);
        $clean = (string) preg_replace('/深度求索/u', 'Wolinet AI', $clean);
        $clean = (string) preg_replace('/\bDeepSeek\s+(?:app\s+and\s+website|website|app)\b/i', 'Maarifa23 platform', $clean);
        $clean = (string) preg_replace('/\bDeepSeek\b/i', 'Wolinet AI', $clean);

        // 6. Clean up spacing artifacts created where inline tags were removed
        $clean = (string) preg_replace('/[ \t]{2,}/', ' ', $clean);
        $clean = (string) preg_replace('/ *\n */', "\n", $clean);
        $clean = (string) preg_replace('/\n{3,}/', "\n\n", $clean);

        return trim($clean);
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
        $applyGuardrail = ($options['inject_guardrail'] ?? true) !== false;
        $preparedMessages = $applyGuardrail ? $this->withBrandGuardrail($messages) : array_values($messages);

        $payload = $this->buildChatPayload($preparedMessages, $options, false);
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
        $rawContent = (string) ($data['choices'][0]['message']['content'] ?? '');
        $content = ($options['sanitize'] ?? true) !== false
            ? $this->sanitizeOutput($rawContent)
            : $rawContent;

        return [
            'content' => $content,
            'raw' => $data,
            'usage' => is_array($data['usage'] ?? null) ? $data['usage'] : [],
        ];
    }

    /**
     * Stream a chat completion via Server-Sent Events (SSE), invoking $onChunk for each clean content delta.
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

        $applyGuardrail = ($options['inject_guardrail'] ?? true) !== false;
        $preparedMessages = $applyGuardrail ? $this->withBrandGuardrail($messages) : array_values($messages);

        $payload = $this->buildChatPayload($preparedMessages, $options, true);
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
        $pendingTagBuffer = '';
        $insideBlockedTag = false;

        $emitClean = function (string $delta) use ($onChunk, &$pendingTagBuffer, &$insideBlockedTag): void {
            $pendingTagBuffer .= $delta;

            if ($insideBlockedTag) {
                if (preg_match('/<\/(?:ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)>(?:\s*(?:Safe|Unsafe)\b)?/i', $pendingTagBuffer, $m, PREG_OFFSET_CAPTURE)) {
                    $afterPos = $m[0][1] + strlen($m[0][0]);
                    $pendingTagBuffer = substr($pendingTagBuffer, $afterPos);
                    $insideBlockedTag = false;
                } else {
                    return;
                }
            }

            if (preg_match('/<(ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)\b/i', $pendingTagBuffer, $m, PREG_OFFSET_CAPTURE)) {
                $before = substr($pendingTagBuffer, 0, $m[0][1]);
                if ($before !== '') {
                    $onChunk($this->sanitizeStreamPiece($before));
                }
                $pendingTagBuffer = substr($pendingTagBuffer, $m[0][1]);
                $insideBlockedTag = true;

                // Handle case where opening and closing tag arrived in the same chunk
                if (preg_match('/<\/(?:ds_safety|safety|moderation|think|thinking|reasoning|thought|analysis)>(?:\s*(?:Safe|Unsafe)\b)?/i', $pendingTagBuffer, $endMatch, PREG_OFFSET_CAPTURE)) {
                    $afterPos = $endMatch[0][1] + strlen($endMatch[0][0]);
                    $remainder = substr($pendingTagBuffer, $afterPos);
                    $pendingTagBuffer = '';
                    $insideBlockedTag = false;
                    if ($remainder !== '') {
                        $onChunk($this->sanitizeStreamPiece($remainder));
                    }
                }

                return;
            }

            // Hold a partial opening tag at the end of a chunk (e.g. "<ds_")
            if (preg_match('/<[a-z_]{0,16}$/i', $pendingTagBuffer, $partial, PREG_OFFSET_CAPTURE)) {
                $safePrefix = substr($pendingTagBuffer, 0, $partial[0][1]);
                if ($safePrefix !== '') {
                    $onChunk($this->sanitizeStreamPiece($safePrefix));
                }
                $pendingTagBuffer = substr($pendingTagBuffer, $partial[0][1]);

                return;
            }

            if ($pendingTagBuffer !== '') {
                $onChunk($this->sanitizeStreamPiece($pendingTagBuffer));
                $pendingTagBuffer = '';
            }
        };

        while (! $body->eof()) {
            $chunk = $body->read(1024);
            if ($chunk === '') {
                continue;
            }

            $buffer .= $chunk;

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($this->processSseLine($line, $emitClean) === false) {
                    if (! $insideBlockedTag && $pendingTagBuffer !== '') {
                        $flushed = $this->sanitizeStreamPiece($pendingTagBuffer);
                        if ($flushed !== '') {
                            $onChunk($flushed);
                        }
                    }

                    return;
                }
            }
        }

        $remaining = trim($buffer);
        if ($remaining !== '') {
            $this->processSseLine($remaining, $emitClean);
        }

        if (! $insideBlockedTag && $pendingTagBuffer !== '') {
            $flushed = $this->sanitizeStreamPiece($pendingTagBuffer);
            if ($flushed !== '') {
                $onChunk($flushed);
            }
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
     * Generate chat content with optional conversation history (Student AI Study Assistant).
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
     * Generate a deeply tailored, title-aware HTML course description using real Wolinet AI intelligence.
     * Analyzes the course title, category, language, difficulty, and existing curriculum so every course gets unique copy.
     *
     * @param  array<string, mixed>  $context
     */
    public function generateCourseDescription(array $context): string
    {
        $title = trim((string) ($context['title'] ?? ''));
        if ($title === '') {
            throw new WolinetException('Please enter a course title before generating a description.', 400, 'validation');
        }

        $details = ["Course Title: {$title}"];
        if (filled($context['category'] ?? null)) {
            $details[] = 'Category: ' . trim((string) $context['category']);
        }
        if (filled($context['subcategory'] ?? null)) {
            $details[] = 'Subcategory: ' . trim((string) $context['subcategory']);
        }
        if (filled($context['language'] ?? null)) {
            $details[] = 'Course Language: ' . trim((string) $context['language']);
        }
        if (filled($context['difficulty'] ?? null)) {
            $details[] = 'Difficulty Level: ' . trim((string) $context['difficulty']);
        }
        if (! empty($context['topics']) && is_array($context['topics'])) {
            $topicNames = array_values(array_filter(array_map('trim', $context['topics'])));
            if ($topicNames !== []) {
                $details[] = 'Existing Curriculum Modules: ' . implode('; ', array_slice($topicNames, 0, 12));
            }
        }
        if (filled($context['existing_description'] ?? null)) {
            $excerpt = mb_substr(trim(strip_tags((string) $context['existing_description'])), 0, 500);
            if ($excerpt !== '') {
                $details[] = "Existing Notes to Improve/Expand: {$excerpt}";
            }
        }

        $contextBlock = implode("\n", $details);

        $prompt = <<<PROMPT
Analyze the course details below carefully BEFORE writing a single word:
{$contextBlock}

Your task:
1. First identify the exact subject domain, real-world techniques/tools/vocabulary unique to "{$title}", the intended learner level, and the language of the title (write naturally in Swahili if the title or language is Swahili; otherwise write in English).
2. Write a genuinely original, compelling HTML course description tailored EXCLUSIVELY to "{$title}".
3. NEVER use generic boilerplate templates or clichés like "In this comprehensive course...", "Master X with step-by-step lessons and measurable checkpoints", or copy-paste structure that could apply to any other course. Every sentence must reflect concrete skills, concepts, or practical outcomes specific to "{$title}".
4. Use clean semantic HTML suitable for a rich text editor:
   - Opening hook paragraph (<p>) anchored in the real craft/discipline of "{$title}".
   - Concrete learning breakdown (<h3> + <ul><li>...</li></ul>) naming specific techniques, concepts, or projects from this exact subject.
   - Who this course fits best (<p>) and what learners will be able to do after finishing (<p>).
   - Use <strong> sparingly for key phrases.
5. Output raw HTML ONLY — no markdown fences (```html), no preamble, no meta-commentary, and no internal tags.
PROMPT;

        $result = $this->chatMessages([
            [
                'role' => 'system',
                'content' => $this->defaultSystemPrompt() . "\nYou are also a senior instructional designer who writes authentic, domain-specific course descriptions without generic filler.",
            ],
            [
                'role' => 'user',
                'content' => $prompt,
            ],
        ], [
            'temperature' => 0.75,
            'max_tokens' => 1400,
            'inject_guardrail' => false,
        ]);

        $description = trim($result['content']);
        $description = (string) preg_replace('/^```(?:html)?\s*|\s*```$/m', '', $description);
        $description = trim($description);

        if ($description === '') {
            throw new WolinetException('Wolinet AI returned an empty course description. Please try again.', 502, 'retry');
        }

        return $description;
    }

    /**
     * Request structured JSON from Wolinet AI.
     * When $fallbackBuilder is null, throws WolinetException on failure instead of returning hardcoded templates.
     *
     * @param  array<string, mixed>  $options
     * @return array{source: string, data: array<string, mixed>}
     */
    public function generateJson(
        string $prompt,
        ?callable $fallbackBuilder = null,
        int $maxOutputTokens = 4096,
        array $options = []
    ): array {
        if (! $this->isConfigured()) {
            if ($fallbackBuilder !== null) {
                return ['source' => 'template', 'data' => $fallbackBuilder()];
            }

            throw new WolinetException(
                'Wolinet AI is not configured. Add your WOLINET_API_KEY in Admin → Settings → AI Configuration or .env.',
                401,
                'auth'
            );
        }

        try {
            $result = $this->chatMessages([
                [
                    'role' => 'system',
                    'content' => $this->defaultSystemPrompt()
                        . "\nYou are an expert curriculum architect. Analyze the user's subject and title deeply and respond with strictly valid JSON only — no markdown code fences, no commentary, and no generic filler.",
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ], [
                'temperature' => $options['temperature'] ?? 0.65,
                'max_tokens' => $maxOutputTokens,
                'timeout' => min($this->timeout, 55),
                'inject_guardrail' => false,
            ]);

            $decoded = $this->decodeJsonFromText($result['content']);

            if (is_array($decoded)) {
                return [
                    'source' => 'wolinet',
                    'data' => $this->sanitizeArrayStrings($decoded),
                ];
            }

            Log::warning('Wolinet JSON generation returned non-JSON payload.');

            if ($fallbackBuilder !== null) {
                return ['source' => 'template', 'data' => $fallbackBuilder()];
            }

            throw new WolinetException(
                'Wolinet AI returned a malformed response while drafting structured course content. Please retry.',
                502,
                'retry'
            );
        } catch (WolinetException $e) {
            if ($fallbackBuilder !== null) {
                Log::warning('Wolinet JSON generation fallback used', ['error' => $e->getMessage()]);

                return ['source' => 'template', 'data' => $fallbackBuilder()];
            }

            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Wolinet JSON generation exception', ['error' => $e->getMessage()]);

            if ($fallbackBuilder !== null) {
                return ['source' => 'template', 'data' => $fallbackBuilder()];
            }

            throw new WolinetException('Wolinet AI request failed: ' . $e->getMessage(), 502, 'retry', '', $e);
        }
    }

    /**
     * Create Course with AI (Full Course Draft): drafts title, unique HTML sales copy,
     * outcomes, requirements, SEO metadata, marketing copy, and full curriculum using live Wolinet AI.
     *
     * @param  array<string, mixed>  $context
     * @return array{source: string, data: array<string, mixed>}
     */
    public function draftFullCourse(string $prompt, ?string $documentText = null, array $context = []): array
    {
        $topic = trim($prompt);
        if ($topic === '' && filled($context['course_title'] ?? null)) {
            $topic = trim((string) $context['course_title']);
        }
        if ($topic === '') {
            throw new WolinetException('Please provide a course title or brief for AI to draft.', 400, 'validation');
        }

        $contextLines = [];
        if (filled($context['course_title'] ?? null)) {
            $contextLines[] = 'Current Course Title: ' . trim((string) $context['course_title']);
        }
        if (filled($context['category'] ?? null)) {
            $contextLines[] = 'Category: ' . trim((string) $context['category']);
        }
        if (filled($context['subcategory'] ?? null)) {
            $contextLines[] = 'Subcategory: ' . trim((string) $context['subcategory']);
        }
        if (filled($context['language'] ?? null)) {
            $contextLines[] = 'Course Language: ' . trim((string) $context['language']);
        }
        if (filled($context['difficulty'] ?? null)) {
            $contextLines[] = 'Difficulty Level: ' . trim((string) $context['difficulty']);
        }
        $contextBlock = $contextLines !== [] ? "\nCourse Context:\n" . implode("\n", $contextLines) : '';
        $docSnippet = $documentText ? "\n\nReference document excerpt:\n" . mb_substr(trim($documentText), 0, 6000) : '';

        $aiPrompt = "First analyze the exact course topic, language (write in Swahili if the prompt/title or language is Swahili; otherwise English), skill domain, and audience before drafting.{$contextBlock}{$docSnippet}\n\n"
            . 'Modular Course Business Structure (MANDATORY): Topic 1 MUST be a free introductory/foundation module ("is_free": true, "price_weight": 0, first lesson "is_preview": true) so scholars can start immediately; Topics 2+ MUST be paid standalone modules ("is_free": false, "price_weight": positive share such as 0.55, 0.45) so scholars can unlock either a single module or the complete course.' . "\n\n"
            . 'Return ONE valid JSON object with these exact keys (every value must be deeply specific to this subject — never generic filler): '
            . 'title (string), subtitle (string), description (string: 2-3 rich, unique HTML paragraphs using <p>, <h3>, <ul><li>, <strong>), '
            . 'outcomes (array of 4-5 concrete skill strings), requirements (array of 2-3 realistic prerequisite strings), '
            . 'seo_title (string), seo_description (string), seo_tags (comma-separated string), '
            . 'marketing_copy (object with email and social strings), '
            . 'topics (array of 3-5 topic objects, each with title, description, is_free (bool: true for Topic 1, false for Topics 2+), price_weight (number: 0 for free topics, positive weight for paid topics), lessons: array of 2-4 objects with title, duration_minutes (int), is_preview (bool), content_text (string HTML summary)). '
            . "\nBrief / Request: {$topic}";

        return $this->generateJson($aiPrompt, null, 4096, ['temperature' => 0.7]);
    }

    /**
     * Create Course with AI (Focused Studio Tools): outline, lesson_text, learning_materials,
     * slide_deck_outline, faqs, or marketing_copy using live Wolinet AI with zero hardcoded fallbacks.
     *
     * @param  array<string, mixed>  $context
     * @return array{source: string, data: array<string, mixed>}
     */
    public function generateStudioContent(string $mode, string $prompt, array $context = []): array
    {
        $topic = trim($prompt) ?: trim((string) ($context['course_title'] ?? ''));
        if ($topic === '') {
            throw new WolinetException('Please enter a prompt or course title first.', 400, 'validation');
        }

        $docText = $context['document_text'] ?? null;
        $docPart = $docText ? "\n\nUploaded Reference Content:\n" . mb_substr((string) $docText, 0, 6000) : '';

        $metaLines = [];
        if (filled($context['course_title'] ?? null)) {
            $metaLines[] = 'Course Title: ' . trim((string) $context['course_title']);
        }
        if (filled($context['category'] ?? null)) {
            $metaLines[] = 'Category: ' . trim((string) $context['category']);
        }
        if (filled($context['language'] ?? null)) {
            $metaLines[] = 'Language: ' . trim((string) $context['language']);
        }
        if (filled($context['difficulty'] ?? null)) {
            $metaLines[] = 'Difficulty: ' . trim((string) $context['difficulty']);
        }
        $metaPart = $metaLines !== [] ? "\nCourse Context:\n" . implode("\n", $metaLines) : '';

        $instructions = match ($mode) {
            'outline' => 'Return JSON { "topics": [ { "title": string, "description": string, "is_free": bool (true for Topic 1, false for Topics 2+), "price_weight": number (0 for free topic, positive relative share for paid topics), "lessons": [ { "title": string, "duration_minutes": int, "is_preview": bool } ] } ] } with 3-5 domain-specific modules following our free Topic 1 + paid standalone Topics 2+ model.',
            'lesson_text' => 'Return JSON { "title": string, "content_text": string (rich, domain-specific HTML), "key_takeaways": [string] }.',
            'learning_materials' => 'Return JSON { "title": string, "summary": string, "reading_notes": string (rich HTML), "resource_checklist": [string] }.',
            'slide_deck_outline' => 'Return JSON { "title": string, "slides": [ { "slide_number": int, "headline": string, "talking_points": [string] } ] }.',
            'faqs' => 'Return JSON { "faqs": [ { "question": string, "answer": string } ] } with 5 realistic, subject-specific questions and answers.',
            'marketing_copy' => 'Return JSON { "titles": [string, string, string], "seo_title": string, "seo_description": string, "seo_tags": string, "email": string, "social": string }.',
            default => 'Return JSON { "text": string }.',
        };

        $fullPrompt = "Mode: {$mode}. Match the language of the course title/prompt (Swahili if Swahili, English if English). "
            . "Produce authentic, subject-specific output — never generic boilerplate.\n{$instructions}{$metaPart}\nPrompt: {$topic}{$docPart}";

        return $this->generateJson($fullPrompt, null, 4096, ['temperature' => 0.7]);
    }

    /**
     * Prepend or merge the Maarifa23 / Wolinet AI identity & safety-hygiene guardrail into message turns.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @return array<int, array<string, mixed>>
     */
    protected function withBrandGuardrail(array $messages): array
    {
        $messages = array_values($messages);
        $guardrail = $this->defaultSystemPrompt();

        if ($messages !== [] && ($messages[0]['role'] ?? null) === 'system') {
            $existing = trim((string) ($messages[0]['content'] ?? ''));
            if (! str_contains($existing, 'Maarifa23 AI')) {
                $messages[0]['content'] = $guardrail . "\n\n" . $existing;
            }

            return $messages;
        }

        array_unshift($messages, [
            'role' => 'system',
            'content' => $guardrail,
        ]);

        return $messages;
    }

    /**
     * Sanitize a single streamed delta piece without stripping intentional leading/trailing spaces between tokens.
     */
    protected function sanitizeStreamPiece(string $piece): string
    {
        $clean = (string) preg_replace('/\s*\(\s*深度求索\s*\)/u', '', $piece);
        $clean = (string) preg_replace('/深度求索/u', 'Wolinet AI', $clean);
        $clean = (string) preg_replace('/\bDeepSeek\s+(?:app\s+and\s+website|website|app)\b/i', 'Maarifa23 platform', $clean);
        $clean = (string) preg_replace('/\bDeepSeek\b/i', 'Wolinet AI', $clean);

        return $clean;
    }

    /**
     * Robustly decode a JSON object/array from an AI response (stripping markdown fences or surrounding prose).
     *
     * @return array<string, mixed>|null
     */
    protected function decodeJsonFromText(string $raw): ?array
    {
        $cleaned = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $raw));
        $decoded = json_decode($cleaned, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Fallback extraction: locate outermost JSON object braces
        $firstBrace = strpos($cleaned, '{');
        $lastBrace = strrpos($cleaned, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($cleaned, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($slice, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Recursively sanitize all string leaf values in a decoded JSON structure.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    protected function sanitizeArrayStrings(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = $this->sanitizeOutput($value);
            } elseif (is_array($value)) {
                $data[$key] = $this->sanitizeArrayStrings($value);
            }
        }

        return $data;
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
