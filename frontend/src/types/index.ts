/**
 * TypeScript type definitions for DevRewind
 */

export type EntryType = 'development' | 'satisfaction' | 'insatisfaction' | 'interest';

export interface Entry {
  id?: number;
  date: string;
  type: EntryType;
  description: string;
  tags: string;
  created_at?: string;
  updated_at?: string;
}

export interface EntryFilters {
  type?: EntryType;
  dateFrom?: string;
  dateTo?: string;
  tags?: string;
  tagExact?: string;
  search?: string;
}

export interface TagCount {
  tag: string;
  count: number;
}

export interface Statistics {
  development: number;
  satisfaction: number;
  insatisfaction: number;
  interest: number;
}

export interface ApiResponse<T> {
  entries?: T[];
  entry?: T;
  statistics?: Statistics;
  tagCounts?: TagCount[];
  count?: number;
  total?: number;
  message?: string;
  error?: string;
}

export interface EntryPage {
  entries: Entry[];
  total: number;
}
