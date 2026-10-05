import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { z } from 'zod';

const API_URL = process.env.DEVREWIND_API_URL ?? 'http://localhost/DevRewind/backend/api/entries.php';
const VALID_TYPES = ['development', 'satisfaction', 'insatisfaction', 'interest'];

const textResult = (data) => ({ content: [{ type: 'text', text: JSON.stringify(data) }] });
const errorResult = (message) => ({ content: [{ type: 'text', text: message }], isError: true });

const server = new McpServer({ name: 'devrewind', version: '1.0.0' });

server.registerTool(
  'get_last_entry',
  {
    description: "Retourne la dernière entrée du journal DevRewind (point de départ, anti-doublon). Renvoie null si le journal est vide.",
    inputSchema: {},
  },
  async () => {
    try {
      const res = await fetch(`${API_URL}?limit=1`);
      if (!res.ok) return errorResult(`API DevRewind : HTTP ${res.status}`);
      const data = await res.json();
      return textResult(data.entries?.[0] ?? null);
    } catch (err) {
      return errorResult(`API DevRewind injoignable : ${err.message}`);
    }
  },
);

server.registerTool(
  'list_entries',
  {
    description: 'Liste les entrées du journal DevRewind depuis une date, pour vérifier ce qui est déjà loggé avant de proposer un brouillon.',
    inputSchema: {
      dateFrom: z.string().describe('Date de début au format YYYY-MM-DD'),
      type: z.enum(VALID_TYPES).optional(),
    },
  },
  async ({ dateFrom, type }) => {
    try {
      const params = new URLSearchParams({ dateFrom });
      if (type) params.set('type', type);
      const res = await fetch(`${API_URL}?${params}`);
      if (!res.ok) return errorResult(`API DevRewind : HTTP ${res.status}`);
      const data = await res.json();
      return textResult(data.entries ?? []);
    } catch (err) {
      return errorResult(`API DevRewind injoignable : ${err.message}`);
    }
  },
);

server.registerTool(
  'create_entries',
  {
    description: 'Crée une ou plusieurs entrées dans le journal DevRewind. Chaque entrée est envoyée séparément : un échec sur une entrée ne bloque pas les autres.',
    inputSchema: {
      entries: z.array(z.object({
        date: z.string().describe('Date au format YYYY-MM-DD'),
        type: z.enum(VALID_TYPES),
        description: z.string(),
        tags: z.string().optional(),
      })).min(1),
    },
  },
  async ({ entries }) => {
    const results = [];

    for (const input of entries) {
      try {
        const res = await fetch(API_URL, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(input),
        });
        const data = await res.json();
        if (res.ok) {
          results.push({ ok: true, entry: data.entry });
        } else {
          results.push({ ok: false, input, error: data.error ?? 'création échouée' });
        }
      } catch (err) {
        results.push({ ok: false, input, error: err.message });
      }
    }

    return textResult(results);
  },
);

const transport = new StdioServerTransport();
await server.connect(transport);
