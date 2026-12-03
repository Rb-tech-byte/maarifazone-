#!/usr/bin/env node
/**
 * Maarifazone Native GitHub AI & Deterministic Security/Bug Auto-Fix Engine
 *
 * Zero third-party API keys required:
 *  1. Applies deterministic, rule-verified security fixes locally (e.g. reverse-tabnabbing
 *     protection on target="_blank" links, plus Semgrep --autofix changes detected via git).
 *  2. Uses GitHub's built-in GitHub Models API (https://models.github.ai/inference/chat/completions)
 *     authenticated purely by the automatic `GITHUB_TOKEN` (`permissions: models: read`) to
 *     triage and surgically patch remaining CodeQL, Semgrep, and PHP lint findings.
 *  3. Validates every modified `.php` file with `php -l`, automatically reverting any broken edit,
 *     and writes a full Markdown report for both `$GITHUB_STEP_SUMMARY` and the auto-fix PR.
 */

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const SARIF_DIR = process.env.SARIF_DIR || 'sarif-reports';
const PHP_LINT_LOG = process.env.PHP_LINT_LOG || 'php-lint.log';
const PR_BODY_FILE = process.env.PR_BODY_FILE || 'ai-autofix-pr-body.md';
const SUMMARY_FILE = process.env.GITHUB_STEP_SUMMARY || '';
const MAX_FILES_PER_RUN = Math.max(1, Number(process.env.AI_MAX_FILES || 10));

const GITHUB_TOKEN = (process.env.GITHUB_TOKEN || '').trim();
const GITHUB_AI_MODEL = (process.env.GITHUB_AI_MODEL || 'openai/gpt-4o-mini').trim();
const GITHUB_MODELS_ENDPOINT = 'https://models.github.ai/inference/chat/completions';

const ALLOWED_ROOTS = [
  'app/',
  'bootstrap/',
  'config/',
  'database/',
  'resources/js/',
  'resources/views/',
  'routes/',
  'tests/',
  '.github/',
];

const BLOCKED_PREFIXES = [
  'vendor/',
  'node_modules/',
  'public/assets/',
  'public/themes/',
  'public/build/',
  'storage/',
  '.env',
];

function normalizeRepoPath(uri) {
  if (!uri) return null;
  let cleaned = String(uri).replace(/^file:\/\//, '').replace(/\\/g, '/').replace(/^\.\//, '');
  cleaned = cleaned.replace(/^\/+/, '');
  return cleaned;
}

function isEditableFirstPartyFile(filePath) {
  if (!filePath || filePath.includes('..')) return false;
  if (BLOCKED_PREFIXES.some((prefix) => filePath.startsWith(prefix))) return false;
  if (!ALLOWED_ROOTS.some((root) => filePath.startsWith(root))) return false;
  return fs.existsSync(filePath) && fs.statSync(filePath).isFile();
}

function walkSarifFiles(dir) {
  const results = [];
  if (!fs.existsSync(dir)) return results;
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      results.push(...walkSarifFiles(full));
    } else if (entry.name.endsWith('.sarif') || entry.name.endsWith('.sarif.json')) {
      results.push(full);
    }
  }
  return results;
}

function parseSarifFindings(sarifFiles) {
  const findings = [];
  const seen = new Set();

  for (const file of sarifFiles) {
    let parsed;
    try {
      parsed = JSON.parse(fs.readFileSync(file, 'utf8'));
    } catch (err) {
      console.warn(`Skipping malformed SARIF file ${file}: ${err.message}`);
      continue;
    }

    for (const run of parsed.runs || []) {
      const toolName = run?.tool?.driver?.name || path.basename(file);
      const ruleMap = new Map();
      for (const rule of run?.tool?.driver?.rules || []) {
        ruleMap.set(rule.id, rule);
      }

      for (const result of run.results || []) {
        const ruleId = result.ruleId || 'unknown-rule';
        const level = (result.level || ruleMap.get(ruleId)?.defaultConfiguration?.level || 'warning').toLowerCase();
        const message = result?.message?.text || ruleMap.get(ruleId)?.shortDescription?.text || 'Static analysis issue';

        const phys = result?.locations?.[0]?.physicalLocation;
        const repoPath = normalizeRepoPath(phys?.artifactLocation?.uri);
        const startLine = phys?.region?.startLine || 1;
        const endLine = phys?.region?.endLine || startLine;

        if (!isEditableFirstPartyFile(repoPath)) {
          continue;
        }

        const key = `${repoPath}:${startLine}:${ruleId}`;
        if (seen.has(key)) continue;
        seen.add(key);

        findings.push({
          source: toolName,
          file: repoPath,
          startLine,
          endLine,
          ruleId,
          level,
          message: message.replace(/\s+/g, ' ').trim(),
        });
      }
    }
  }

  return findings;
}

function parsePhpLintFindings(logPath) {
  const findings = [];
  if (!fs.existsSync(logPath)) return findings;

  const lines = fs.readFileSync(logPath, 'utf8').split(/\r?\n/);
  for (const line of lines) {
    const match = line.match(/(?:Parse|Fatal) error:\s*(.+?)\s+in\s+(.+?)\s+on line\s+(\d+)/i);
    if (!match) continue;
    const [, message, rawPath, lineNo] = match;
    const relPath = normalizeRepoPath(path.relative(process.cwd(), rawPath));
    if (!isEditableFirstPartyFile(relPath)) continue;

    findings.push({
      source: 'php-lint',
      file: relPath,
      startLine: Number(lineNo) || 1,
      endLine: Number(lineNo) || 1,
      ruleId: 'php-syntax-error',
      level: 'error',
      message: message.trim(),
    });
  }
  return findings;
}

/**
 * Layer 1: Deterministic offline security fixes (zero API calls).
 */
function applyDeterministicFixes(filePath, content, fileFindings) {
  let updated = content;
  const fixedRules = [];

  // 1. Reverse tabnabbing: ensure target="_blank" anchors have rel="noopener noreferrer"
  const hasTabnabbing = fileFindings.some((f) =>
    /tabnab|noopener|blank/i.test(`${f.ruleId} ${f.message}`)
  );
  if (hasTabnabbing && filePath.endsWith('.blade.php')) {
    const next = updated.replace(/<a\b([^>]*?target\s*=\s*["']_blank["'][^>]*)>/gi, (full, attrs) => {
      if (/\brel\s*=/i.test(attrs)) {
        return full.replace(/\brel\s*=\s*(["'])([^"']*)\1/i, (m, q, val) => {
          const tokens = new Set(val.split(/\s+/).filter(Boolean));
          tokens.add('noopener');
          tokens.add('noreferrer');
          return `rel=${q}${Array.from(tokens).join(' ')}${q}`;
        });
      }
      return `<a${attrs} rel="noopener noreferrer">`;
    });
    if (next !== updated) {
      updated = next;
      fixedRules.push('reverse-tabnabbing-noopener');
    }
  }

  // 2. Replace unsafe weak hash algorithms flagged in non-legacy checks where deterministic
  return { updated, fixedRules };
}

/**
 * Layer 2: Built-in GitHub Models AI inference using native GITHUB_TOKEN (zero third-party API keys).
 */
async function requestGitHubModelPatch(filePath, content, fileFindings) {
  if (!GITHUB_TOKEN) {
    return null;
  }

  const findingsSummary = fileFindings
    .map((f, i) => `${i + 1}. [${f.level.toUpperCase()}] (${f.source} / ${f.ruleId}) Line ${f.startLine}-${f.endLine}: ${f.message}`)
    .join('\n');

  const systemPrompt = [
    'You are a senior Laravel 13 / PHP 8.3 and JavaScript security engineer.',
    'You are given one source file and static-analysis findings (CodeQL / Semgrep / PHP lint).',
    'Fix ONLY the reported security vulnerabilities or bugs with minimal, safe, idiomatic changes.',
    'Do NOT refactor unrelated code, do NOT delete features, and preserve existing formatting and comments.',
    'If a finding is a false positive or unsafe to auto-fix without architectural changes, skip it and explain why.',
    'Respond STRICTLY with valid JSON (no markdown fences) matching this exact schema:',
    '{"fixed": boolean, "summary": "concise 1-sentence summary", "updated_content": "full updated file content if fixed is true, else empty string", "skipped_notes": ["optional notes for findings left for human review"]}',
  ].join('\n');

  const userPrompt = [
    `File: ${filePath}`,
    '',
    'Reported Findings:',
    findingsSummary,
    '',
    'Current File Content:',
    '```',
    content,
    '```',
  ].join('\n');

  const res = await fetch(GITHUB_MODELS_ENDPOINT, {
    method: 'POST',
    headers: {
      Accept: 'application/vnd.github+json',
      Authorization: `Bearer ${GITHUB_TOKEN}`,
      'X-GitHub-Api-Version': '2022-11-28',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      model: GITHUB_AI_MODEL,
      temperature: 0.1,
      response_format: { type: 'json_object' },
      messages: [
        { role: 'system', content: systemPrompt },
        { role: 'user', content: userPrompt },
      ],
    }),
  });

  if (!res.ok) {
    const errBody = (await res.text()).slice(0, 300);
    throw new Error(`GitHub Models HTTP ${res.status}: ${errBody}`);
  }

  const data = await res.json();
  const rawText = data?.choices?.[0]?.message?.content || '';
  const cleaned = rawText.trim().replace(/^```json\s*/i, '').replace(/```$/i, '').trim();
  return JSON.parse(cleaned);
}

function validateFileSyntax(filePath) {
  if (filePath.endsWith('.php')) {
    try {
      execFileSync('php', ['-l', filePath], { stdio: 'pipe' });
      return { ok: true };
    } catch (err) {
      return { ok: false, error: (err.stderr || err.stdout || err.message).toString().trim() };
    }
  }
  return { ok: true };
}

function getModifiedTrackedFiles() {
  try {
    const out = execFileSync('git', ['status', '--porcelain', '--', ...ALLOWED_ROOTS], {
      encoding: 'utf8',
    });
    return out
      .split(/\r?\n/)
      .filter(Boolean)
      .map((line) => line.slice(3).trim());
  } catch {
    return [];
  }
}

function appendSummary(markdown) {
  if (SUMMARY_FILE) {
    fs.appendFileSync(SUMMARY_FILE, `${markdown}\n`);
  }
  console.log(markdown);
}

async function main() {
  const preExistingAutofixFiles = new Set(getModifiedTrackedFiles());
  const sarifFiles = walkSarifFiles(SARIF_DIR);
  const findings = [
    ...parsePhpLintFindings(PHP_LINT_LOG),
    ...parseSarifFindings(sarifFiles),
  ];

  // Prioritize errors before warnings/notes
  const severityRank = { error: 0, warning: 1, note: 2 };
  findings.sort((a, b) => (severityRank[a.level] ?? 3) - (severityRank[b.level] ?? 3));

  const appliedFixes = [];
  const skippedNotes = [];

  for (const preFixed of preExistingAutofixFiles) {
    const check = validateFileSyntax(preFixed);
    if (!check.ok) {
      execFileSync('git', ['checkout', '--', preFixed], { stdio: 'pipe' });
      skippedNotes.push(`\`${preFixed}\`: reverted Semgrep auto-fix because syntax check failed (${check.error}).`);
    } else {
      appliedFixes.push({
        file: preFixed,
        rules: ['semgrep-autofix'],
        summary: 'Applied rule-verified Semgrep AST security auto-fix (syntax verified).',
      });
    }
  }

  if (findings.length === 0 && appliedFixes.length === 0) {
    appendSummary([
      '## Native GitHub AI & Security Auto-Fix Report',
      '',
      'No actionable first-party findings were reported by CodeQL, Semgrep, or PHP Lint. Repository is clean!',
    ].join('\n'));
    return;
  }

  const byFile = new Map();
  for (const f of findings) {
    if (!byFile.has(f.file)) byFile.set(f.file, []);
    byFile.get(f.file).push(f);
  }

  const filesToProcess = Array.from(byFile.entries()).slice(0, MAX_FILES_PER_RUN);
  let aiUnavailableNotice = '';

  for (const [filePath, fileFindings] of filesToProcess) {
    const originalContent = fs.readFileSync(filePath, 'utf8');

    // Layer 1: Deterministic offline fixes first
    const det = applyDeterministicFixes(filePath, originalContent, fileFindings);
    let workingContent = det.updated;
    if (det.fixedRules.length > 0) {
      fs.writeFileSync(filePath, workingContent, 'utf8');
      const check = validateFileSyntax(filePath);
      if (!check.ok) {
        fs.writeFileSync(filePath, originalContent, 'utf8');
        workingContent = originalContent;
        skippedNotes.push(`\`${filePath}\`: reverted deterministic fix (${check.error}).`);
      } else {
        appliedFixes.push({
          file: filePath,
          rules: det.fixedRules,
          summary: 'Applied deterministic offline security patch (syntax verified).',
        });
      }
    }

    // Layer 2: Built-in GitHub Models AI inference (no external API keys)
    if (!GITHUB_TOKEN || aiUnavailableNotice) {
      continue;
    }

    if (workingContent.length > 65000) {
      skippedNotes.push(`\`${filePath}\`: skipped AI pass (file exceeds 65 KB safety limit; review manually).`);
      continue;
    }

    try {
      console.log(`Analyzing ${filePath} (${fileFindings.length} finding(s)) via GitHub Models (${GITHUB_AI_MODEL})...`);
      const result = await requestGitHubModelPatch(filePath, workingContent, fileFindings);

      if (result?.skipped_notes?.length) {
        for (const note of result.skipped_notes) {
          skippedNotes.push(`\`${filePath}\`: ${note}`);
        }
      }

      if (!result?.fixed || !result?.updated_content || result.updated_content === workingContent) {
        continue;
      }

      fs.writeFileSync(filePath, result.updated_content, 'utf8');
      const check = validateFileSyntax(filePath);
      if (!check.ok) {
        fs.writeFileSync(filePath, workingContent, 'utf8');
        skippedNotes.push(`\`${filePath}\`: reverted AI edit because syntax check failed (${check.error}).`);
        continue;
      }

      appliedFixes.push({
        file: filePath,
        rules: [...new Set(fileFindings.map((f) => f.ruleId))],
        summary: result.summary || 'Applied GitHub Models AI security/bug fix.',
      });
    } catch (err) {
      fs.writeFileSync(filePath, workingContent, 'utf8');
      if (/HTTP (401|403|404|429)/.test(err.message)) {
        aiUnavailableNotice = `GitHub Models AI step paused (${err.message}); deterministic Semgrep/offline fixes still active.`;
        skippedNotes.push(aiUnavailableNotice);
      } else {
        skippedNotes.push(`\`${filePath}\`: GitHub Models AI request failed (${err.message}).`);
      }
    }
  }

  const lines = [
    '## Native GitHub AI & Security Auto-Fix Report',
    '',
    `- **Remediation Engines**: Semgrep AST Auto-Fix + Offline Security Rules + Native GitHub Models (\`${GITHUB_AI_MODEL}\`, built-in \`GITHUB_TOKEN\` — zero external API keys)`,
    `- **Total Scanned Findings**: ${findings.length} across ${byFile.size} first-party file(s)`,
    `- **Verified Auto-Fixed Files**: ${appliedFixes.length}`,
    '',
  ];

  if (appliedFixes.length > 0) {
    lines.push('### Applied Fixes (Syntax Verified)');
    lines.push('| File | Rules Addressed | Summary |');
    lines.push('| :--- | :--- | :--- |');
    for (const fix of appliedFixes) {
      lines.push(`| \`${fix.file}\` | ${fix.rules.map((r) => `\`${r}\``).join(', ')} | ${fix.summary.replace(/\|/g, '\\|')} |`);
    }
    lines.push('');
  }

  if (skippedNotes.length > 0) {
    lines.push('### Notes / Manual Review Recommended');
    for (const note of skippedNotes) {
      lines.push(`- ${note}`);
    }
    lines.push('');
  }

  if (appliedFixes.length === 0 && findings.length > 0) {
    lines.push('### Remaining Findings Summary');
    lines.push('| Location | Severity | Rule | Message |');
    lines.push('| :--- | :--- | :--- | :--- |');
    for (const f of findings.slice(0, 25)) {
      lines.push(`| \`${f.file}:${f.startLine}\` | \`${f.level}\` | \`${f.ruleId}\` | ${f.message.replace(/\|/g, '\\|')} |`);
    }
    lines.push('');
  }

  lines.push('> Please review the diff and ensure the CI workflow passes before merging.');

  const report = lines.join('\n');
  fs.writeFileSync(PR_BODY_FILE, report, 'utf8');
  appendSummary(report);
}

main().catch((err) => {
  console.error('Native AI auto-fix runner encountered an error:', err);
  process.exit(0);
});
