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
  search?: string;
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
  tags?: string[];
  count?: number;
  message?: string;
  error?: string;
}
