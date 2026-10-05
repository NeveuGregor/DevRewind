/**
 * API Service for DevRewind
 * Handles all HTTP requests to the backend
 */

import type { Entry, EntryFilters, ApiResponse, Statistics, EntryPage, TagCount } from '../types';

const API_BASE = import.meta.env.VITE_API_BASE as string;

/**
 * Build query string from filters
 */
function buildQueryString(params: Record<string, any>): string {
  const filtered = Object.entries(params)
    .filter(([_, value]) => value !== undefined && value !== null && value !== '')
    .map(([key, value]) => `${encodeURIComponent(key)}=${encodeURIComponent(value)}`);

  return filtered.length > 0 ? '?' + filtered.join('&') : '';
}

/**
 * Handle API errors
 */
async function handleResponse<T>(response: Response): Promise<ApiResponse<T>> {
  if (!response.ok) {
    const error = await response.json().catch(() => ({ error: 'Request failed' }));
    throw new Error(error.error || `HTTP ${response.status}`);
  }
  return response.json();
}

/**
 * Get all entries with optional filters
 */
export async function getEntries(filters?: EntryFilters, limit = 100, offset = 0): Promise<Entry[]> {
  const params = { ...filters, limit, offset };
  const query = buildQueryString(params);

  const response = await fetch(API_BASE + query);
  const data = await handleResponse<Entry>(response);

  return data.entries || [];
}

/**
 * Get a page of entries with optional filters, along with the total count matching
 * those filters (ignoring limit/offset) — used to drive pagination controls.
 */
export async function getEntriesPage(filters: EntryFilters | undefined, limit: number, offset: number): Promise<EntryPage> {
  const params = { ...filters, limit, offset };
  const query = buildQueryString(params);

  const response = await fetch(API_BASE + query);
  const data = await handleResponse<Entry>(response);

  return { entries: data.entries || [], total: data.total ?? (data.entries || []).length };
}

/**
 * Get single entry by ID
 */
export async function getEntry(id: number): Promise<Entry> {
  const response = await fetch(`${API_BASE}?id=${id}`);
  const data = await handleResponse<Entry>(response);

  if (!data.entry) {
    throw new Error('Entry not found');
  }

  return data.entry;
}

/**
 * Create new entry
 */
export async function createEntry(entry: Omit<Entry, 'id' | 'created_at' | 'updated_at'>): Promise<Entry> {
  const response = await fetch(API_BASE, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(entry),
  });

  const data = await handleResponse<Entry>(response);

  if (!data.entry) {
    throw new Error('Failed to create entry');
  }

  return data.entry;
}

/**
 * Update existing entry
 */
export async function updateEntry(id: number, entry: Partial<Entry>): Promise<Entry> {
  const response = await fetch(`${API_BASE}?id=${id}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(entry),
  });

  const data = await handleResponse<Entry>(response);

  if (!data.entry) {
    throw new Error('Failed to update entry');
  }

  return data.entry;
}

/**
 * Delete entry
 */
export async function deleteEntry(id: number): Promise<void> {
  const response = await fetch(`${API_BASE}?id=${id}`, {
    method: 'DELETE',
  });

  await handleResponse<never>(response);
}

/**
 * Get statistics
 */
export async function getStatistics(dateFrom?: string, dateTo?: string): Promise<Statistics> {
  const params = buildQueryString({ summary: 1, dateFrom, dateTo });
  const response = await fetch(API_BASE + params);
  const data = await handleResponse<never>(response);

  if (!data.statistics) {
    throw new Error('Failed to get statistics');
  }

  return data.statistics;
}

/**
 * Get all tags with their usage count, most used first
 */
export async function getTagCounts(): Promise<TagCount[]> {
  const response = await fetch(`${API_BASE}?getTags=1`);
  const data = await handleResponse<never>(response);

  return data.tagCounts || [];
}

const TYPE_LABELS: Record<string, string> = {
  development: 'Développement',
  satisfaction: 'Satisfaction',
  insatisfaction: 'Insatisfaction',
  interest: "Point d'intérêt",
};

function csvField(value: string | number | undefined | null): string {
  if (value === undefined || value === null) return '';
  const s = String(value);
  if (/[";\n\r]/.test(s)) {
    return '"' + s.replace(/"/g, '""') + '"';
  }
  return s;
}

/**
 * Export entries matching filters as a CSV file (semicolon-separated, UTF-8 BOM).
 * Triggers a browser download.
 */
export async function exportEntriesCsv(filters: EntryFilters): Promise<void> {
  if (!filters.dateFrom || !filters.dateTo) {
    throw new Error('Période requise pour exporter');
  }

  const entries = await getEntries(filters, 10000, 0);

  const headers = ['Date', 'Type', 'Description', 'Tags'];
  const lines = [headers.join(';')];

  for (const e of entries) {
    lines.push([
      csvField(e.date),
      csvField(TYPE_LABELS[e.type] ?? e.type),
      csvField(e.description),
      csvField(e.tags),
    ].join(';'));
  }

  const BOM = '﻿';
  const csv = BOM + lines.join('\r\n');
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  a.download = `devrewind-${filters.dateFrom}_${filters.dateTo}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}
