#!/usr/bin/env node
/**
 * Maarifazone AI Security & Bug Auto-Fix Engine
 *
 * Parses SARIF reports (CodeQL JS/Actions + Semgrep PHP/Laravel) and PHP lint logs,
 * uses Google Gemini (GEMINI_API_KEY) or OpenAI (OPENAI_API_KEY) to generate minimal,
 * surgical fixes for first-party files, validates every modified PHP file via `php -l`,
 * automatically reverts any broken edit, and writes a PR body + GitHub Step Summary.
 */

import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const SARIF_DIR = process.env.SARIF_DIR || 'sarif-reports';
const PHP_LINT_LOG = process.env.PHP_LINT_LOG || 'php-lint.log';
const PR_BODY_FILE = process.env.PR_BODY_FILE || 'ai-autofix-pr-body.md';
const SUMMARY_FILE = process.env.GITHUB_STEP_SUMMARY || '';
const MAX_FILES_PER_RUN = Math.max(1, Number(process.env.AI_MAX_FILES || 10));

const GEMINI_API_KEY = (process.env.GEMINI_API_KEY || '').trim();
const GEMINI_MODEL = (process.env.AI_AUTOFIX_MODEL || 'gemini-2.5-flash').trim();
const OPENAI_API_KEY = (process.env.OPENAI_API_KEY || '').trim();
const OPENAI_MODEL = (process.env.OPENAI_MODEL || 'gpt-4o-mini').trim();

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

async function requestAiPatch(filePath, content, fileFindings) {
  const findingsSummary = fileFindings
    .map((f, i) => `${i + 1}. [${f.level.toUpperCase()}] (${f.source} / ${f.ruleId}) Line ${f.startLine}-${f.endLine}: ${f.message}`)
    .join('\n');

  const systemPrompt = [
    'You are a senior Laravel 13 / PHP 8.3 and JavaScript security engineer.',
    'You are given one source file and static-analysis findings (CodeQL / Semgrep / PHP lint).',
    'Fix ONLY the reported security vulnerabilities or bugs with minimal, safe, idiomatic changes.',
    'Do NOT refactor unrelated code, do NOT delete features, and preserve existing formatting and comments.',
    'If a finding is a false positive or unsafe to auto-fix without broader architectural changes, skip it and explain why.',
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

  let rawText = '';

  if (GEMINI_API_KEY) {
    const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/${encodeURIComponent(GEMINI_MODEL)}:generateContent?key=${encodeURIComponent(GEMINI_API_KEY)}`;
    const res = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        systemInstruction: { parts: [{ text: systemPrompt }] },
        contents: [{ role: 'user', parts: [{ text: userPrompt }] }],
        generationConfig: {
          temperature: 0.1,
          responseMimeType: 'application/json',
        },
      }),
    });

    if (!res.ok) {
      throw new Error(`Gemini API HTTP ${res.status}: ${(await res.text()).slice(0, 300)}`);
    }

    const data = await res.json();
    rawText = data?.candidates?.[0]?.content?.parts?.[0]?.text || '';
  } else if (OPENAI_API_KEY) {
    const res = await fetch('https://api.openai.com/v1/chat/completions', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Authorization: `Bearer ${OPENAI_API_KEY}`,
      },
      body: JSON.stringify({
        model: OPENAI_MODEL,
        temperature: 0.1,
        response_format: { type: 'json_object' },
        messages: [
          { role: 'system', content: systemPrompt },
          { role: 'user', content: userPrompt },
        ],
      }),
    });

    if (!res.ok) {
      throw new Error(`OpenAI API HTTP ${res.status}: ${(await res.text()).slice(0, 300)}`);
    }

    const data = await res.json();
    rawText = data?.choices?.[0]?.message?.content || '';
  } else {
    return null;
  }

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

function appendSummary(markdown) {
  if (SUMMARY_FILE) {
    fs.appendFileSync(SUMMARY_FILE, `${markdown}\n`);
  }
  console.log(markdown);
}

async function main() {
  const sarifFiles = walkSarifFiles(SARIF_DIR);
  const findings = [
    ...parsePhpLintFindings(PHP_LINT_LOG),
    ...parseSarifFindings(sarifFiles),
  ];

  // Prioritize errors before warnings/notes
  const severityRank = { error: 0, warning: 1, note: 2 };
  findings.sort((a, b) => (severityRank[a.level] ?? 3) - (severityRank[b.level] ?? 3));

  if (findings.length === 0) {
    appendSummary([
      '## AI Security & Bug Auto-Fix Report',
      '',
      'No actionable first-party findings were reported by CodeQL, Semgrep, or PHP Lint. Repository is clean!',
    ].join('\n'));
    return;
  }

  // Group findings by file
  const byFile = new Map();
  for (const f of findings) {
    if (!byFile.has(f.file)) byFile.set(f.file, []);
    byFile.get(f.file).push(f);
  }

  const hasAiKey = Boolean(GEMINI_API_KEY || OPENAI_API_KEY);
  const providerName = GEMINI_API_KEY ? `Google Gemini (${GEMINI_MODEL})` : (OPENAI_API_KEY ? `OpenAI (${OPENAI_MODEL})` : 'None configured');

  if (!hasAiKey) {
    const tableRows = findings.slice(0, 25).map(
      (f) => `| \`${f.file}:${f.startLine}\` | \`${f.level}\` | \`${f.ruleId}\` | ${f.message.replace(/\|/g, '\\|')} |`
    );
    appendSummary([
      '## AI Security & Bug Scan Summary',
      '',
      `Detected **${findings.length}** finding(s) across **${byFile.size}** first-party file(s).`,
      '',
      '> **Auto-Fix Paused:** Add `GEMINI_API_KEY` (recommended) or `OPENAI_API_KEY` under **Settings → Secrets and variables → Actions** to enable automatic AI fix Pull Requests.',
      '',
      '| Location | Severity | Rule | Message |',
      '| :--- | :--- | :--- | :--- |',
      ...tableRows,
    ].join('\n'));
    return;
  }

  const appliedFixes = [];
  const skippedNotes = [];
  const filesToProcess = Array.from(byFile.entries()).slice(0, MAX_FILES_PER_RUN);

  for (const [filePath, fileFindings] of filesToProcess) {
    const originalContent = fs.readFileSync(filePath, 'utf8');
    if (originalContent.length > 65000) {
      skippedNotes.push(`\`${filePath}\`: skipped auto-fix (file exceeds 65 KB safety limit; review manually).`);
      continue;
    }

    try {
      console.log(`Analyzing ${filePath} (${fileFindings.length} finding(s)) via ${providerName}...`);
      const result = await requestAiPatch(filePath, originalContent, fileFindings);

      if (result?.skipped_notes?.length) {
        for (const note of result.skipped_notes) {
          skippedNotes.push(`\`${filePath}\`: ${note}`);
        }
      }

      if (!result?.fixed || !result?.updated_content || result.updated_content === originalContent) {
        continue;
      }

      fs.writeFileSync(filePath, result.updated_content, 'utf8');
      const check = validateFileSyntax(filePath);
      if (!check.ok) {
        fs.writeFileSync(filePath, originalContent, 'utf8');
        skippedNotes.push(`\`${filePath}\`: reverted AI edit because syntax check failed (${check.error}).`);
        continue;
      }

      appliedFixes.push({
        file: filePath,
        count: fileFindings.length,
        rules: [...new Set(fileFindings.map((f) => f.ruleId))],
        summary: result.summary || 'Applied automated security/bug fix.',
      });
    } catch (err) {
      fs.writeFileSync(filePath, originalContent, 'utf8');
      skippedNotes.push(`\`${filePath}\`: AI fix request failed (${err.message}).`);
    }
  }

  const lines = [
    '## AI Security & Bug Auto-Fix Report',
    '',
    `- **AI Engine**: ${providerName}`,
    `- **Total Scanned Findings**: ${findings.length} across ${byFile.size} first-party file(s)`,
    `- **Auto-Fixed Files**: ${appliedFixes.length}`,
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

  lines.push('> Please review the diff and ensure the CI workflow passes before merging.');

  const report = lines.join('\n');
  fs.writeFileSync(PR_BODY_FILE, report, 'utf8');
  appendSummary(report);
}

main().catch((err) => {
  console.error('AI auto-fix runner encountered an error:', err);
  process.exit(0); // Never fail the security scan workflow because of optional AI API issues
});
