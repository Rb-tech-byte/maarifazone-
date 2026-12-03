import http from 'node:http';
import { spawn } from 'node:child_process';

const PORT = Number(process.env.MCP_PORT || 9002);
const MCP_BIN = process.env.MCP_BIN || '/app/rustfs-mcp';

let mcpChild = null;
let pendingQueue = [];
let stdoutBuffer = '';
let initialized = false;

function startMcpProcess() {
  if (mcpChild) return;
  mcpChild = spawn(MCP_BIN, [], {
    env: process.env,
    stdio: ['pipe', 'pipe', 'pipe'],
  });

  mcpChild.stderr.on('data', (chunk) => {
    process.stderr.write(`[maarifazone-mcp] ${chunk}`);
  });

  mcpChild.stdout.on('data', (chunk) => {
    stdoutBuffer += chunk.toString('utf8');
    let nlIndex;
    while ((nlIndex = stdoutBuffer.indexOf('\n')) !== -1) {
      const line = stdoutBuffer.slice(0, nlIndex).trim();
      stdoutBuffer = stdoutBuffer.slice(nlIndex + 1);
      if (!line) continue;
      const waiter = pendingQueue.shift();
      if (waiter) {
        clearTimeout(waiter.timer);
        waiter.resolve(line);
      }
    }
  });

  mcpChild.on('exit', (code) => {
    console.error(`[maarifazone-mcp] child exited with code ${code}; restarting on next request`);
    mcpChild = null;
    initialized = false;
    while (pendingQueue.length > 0) {
      const w = pendingQueue.shift();
      clearTimeout(w.timer);
      w.reject(new Error('MCP process restarted'));
    }
  });
}

function sendRpc(payloadObj, timeoutMs = 15000) {
  startMcpProcess();
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => {
      pendingQueue = pendingQueue.filter((w) => w.resolve !== resolve);
      reject(new Error('MCP RPC timeout'));
    }, timeoutMs);
    pendingQueue.push({ resolve, reject, timer });
    mcpChild.stdin.write(`${JSON.stringify(payloadObj)}\n`);
  });
}

async function ensureInitialized() {
  if (initialized && mcpChild) return;
  await sendRpc({
    jsonrpc: '2.0',
    id: 'init-mz',
    method: 'initialize',
    params: {
      protocolVersion: '2024-11-05',
      capabilities: {},
      clientInfo: { name: 'maarifazone-mcp-gateway', version: '1.0.0' },
    },
  });
  mcpChild.stdin.write(`${JSON.stringify({ jsonrpc: '2.0', method: 'notifications/initialized' })}\n`);
  initialized = true;
}

const server = http.createServer(async (req, res) => {
  const sendJson = (status, data) => {
    const body = JSON.stringify(data);
    res.writeHead(status, { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(body) });
    res.end(body);
  };

  try {
    if (req.method === 'GET' && (req.url === '/' || req.url === '/health')) {
      return sendJson(200, {
        ok: true,
        service: 'maarifazone-rustfs-mcp',
        brand: 'Maarifazone Sovereign Media Vault (WOLINET TECHNOLOGY)',
        transport: ['http-jsonrpc', 'stdio'],
        endpoint: process.env.AWS_ENDPOINT_URL || 'http://rustfs:9000',
        mcp_ready: Boolean(mcpChild),
      });
    }

    if (req.method === 'GET' && req.url === '/tools') {
      await ensureInitialized();
      const raw = await sendRpc({ jsonrpc: '2.0', id: Date.now(), method: 'tools/list', params: {} });
      res.writeHead(200, { 'Content-Type': 'application/json' });
      return res.end(raw);
    }

    if (req.method === 'POST' && req.url === '/mcp') {
      const chunks = [];
      for await (const c of req) chunks.push(c);
      const parsed = JSON.parse(Buffer.concat(chunks).toString('utf8') || '{}');
      if (parsed.method !== 'initialize') {
        await ensureInitialized();
      }
      const raw = await sendRpc(parsed);
      res.writeHead(200, { 'Content-Type': 'application/json' });
      return res.end(raw);
    }

    return sendJson(404, { error: 'Not found. Use GET /health, GET /tools, or POST /mcp.' });
  } catch (err) {
    return sendJson(500, { ok: false, error: err.message });
  }
});

startMcpProcess();
server.listen(PORT, '0.0.0.0', () => {
  console.log(`[maarifazone-mcp] Listening on :${PORT} (backing binary: ${MCP_BIN})`);
});

