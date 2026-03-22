/**
 * ZERYON — layout/topbar
 * PREGA/ZERYON UI Architect v1
 */

import React from 'react';
import type { Screen } from './AppShell';

export interface FilterState {
  period: '30d' | '90d' | '6m' | '12m';
  departmentId: string;
  trainingId: string;
}

interface TopbarProps {
  screenTitle: string;
  breadcrumb?: string[];
  filters?: Partial<FilterState>;
  onFilterChange?: (filters: Partial<FilterState>) => void;
  onExport?: () => void;
  onRefresh?: () => void;
  teamBadge?: string;
  isRefreshing?: boolean;
}

const PERIOD_OPTIONS = [
  { value: '30d',  label: 'Last 30 days' },
  { value: '90d',  label: 'Last 90 days' },
  { value: '6m',   label: 'Last 6 months' },
  { value: '12m',  label: 'Last 12 months' },
];

// Inline icon paths
const DownloadIcon = () => (
  <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4 M7 10l5 5 5-5 M12 15V3" />
  </svg>
);

const RefreshIcon = ({ spinning }: { spinning?: boolean }) => (
  <svg
    width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"
    style={{ animation: spinning ? 'z-spin 0.8s linear infinite' : 'none' }}
  >
    <path d="M23 4v6h-6 M1 20v-6h6 M3.51 9a9 9 0 0114.85-3.36L23 10 M1 14l4.64 4.36A9 9 0 0020.49 15" />
  </svg>
);

const UsersIcon = () => (
  <svg width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2 M23 21v-2a4 4 0 00-3-3.87 M16 3.13a4 4 0 010 7.75" />
  </svg>
);

export function Topbar({
  screenTitle,
  breadcrumb,
  filters,
  onFilterChange,
  onExport,
  onRefresh,
  teamBadge,
  isRefreshing,
}: TopbarProps) {
  const selectStyle: React.CSSProperties = {
    background: 'var(--surface-input)',
    border: '1px solid var(--border-default)',
    borderRadius: 'var(--radius-md)',
    color: 'var(--text-primary)',
    fontSize: 'var(--text-size-body)',
    padding: '0 var(--spacing-3)',
    height: 36,
    cursor: 'pointer',
    outline: 'none',
    fontFamily: 'var(--font-sans)',
    appearance: 'none' as const,
    paddingRight: 28,
    backgroundImage: `url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E")`,
    backgroundRepeat: 'no-repeat',
    backgroundPosition: 'right 8px center',
  };

  const ghostBtnStyle: React.CSSProperties = {
    display: 'flex',
    alignItems: 'center',
    gap: 'var(--spacing-2)',
    padding: '0 var(--spacing-3)',
    height: 36,
    background: 'transparent',
    border: '1px solid var(--border-default)',
    borderRadius: 'var(--radius-md)',
    color: 'var(--text-secondary)',
    fontSize: 'var(--text-size-body-sm)',
    cursor: 'pointer',
    fontFamily: 'var(--font-sans)',
    transition: 'var(--transition-fast)',
  };

  return (
    <header style={{
      height: 'var(--layout-topbar-height)',
      minHeight: 'var(--layout-topbar-height)',
      background: 'var(--surface-topbar)',
      borderBottom: '1px solid var(--border-subtle)',
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      padding: '0 var(--spacing-8)',
      position: 'sticky',
      top: 0,
      zIndex: 40,
      gap: 'var(--spacing-4)',
    }}>

      {/* Left: breadcrumb + optional team badge */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-4)', flexShrink: 0 }}>
        <div style={{
          fontSize: 'var(--text-size-h3)',
          fontWeight: 'var(--font-weight-semibold)',
          color: 'var(--text-primary)',
        }}>
          {screenTitle}
        </div>

        {teamBadge && (
          <div style={{
            display: 'flex',
            alignItems: 'center',
            gap: 'var(--spacing-2)',
            padding: 'var(--spacing-1) var(--spacing-3)',
            background: 'var(--surface-elevated)',
            border: '1px solid var(--border-accent)',
            borderRadius: 'var(--radius-full)',
            color: 'var(--text-accent)',
            fontSize: 'var(--text-size-body-sm)',
            fontWeight: 'var(--font-weight-semibold)',
          }}>
            <UsersIcon />
            {teamBadge}
          </div>
        )}
      </div>

      {/* Center: filters */}
      {onFilterChange && (
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-3)', flex: 1, justifyContent: 'center' }}>
          <select
            style={{ ...selectStyle, width: 150 }}
            value={filters?.period || '30d'}
            onChange={(e) => onFilterChange({ period: e.target.value as FilterState['period'] })}
          >
            {PERIOD_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>{o.label}</option>
            ))}
          </select>

          <select
            style={{ ...selectStyle, width: 170 }}
            value={filters?.departmentId || ''}
            onChange={(e) => onFilterChange({ departmentId: e.target.value })}
          >
            <option value="">All Departments</option>
            {/* Departments injected from API */}
          </select>

          <select
            style={{ ...selectStyle, width: 190 }}
            value={filters?.trainingId || ''}
            onChange={(e) => onFilterChange({ trainingId: e.target.value })}
          >
            <option value="">All Trainings</option>
            {/* Trainings injected from API */}
          </select>
        </div>
      )}

      {/* Right: actions */}
      <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)', flexShrink: 0 }}>
        {onExport && (
          <button
            style={ghostBtnStyle}
            onClick={onExport}
            onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
            onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
          >
            <DownloadIcon />
            Export
          </button>
        )}
        {onRefresh && (
          <button
            style={ghostBtnStyle}
            onClick={onRefresh}
            onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
            onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
          >
            <RefreshIcon spinning={isRefreshing} />
            Refresh
          </button>
        )}
      </div>
    </header>
  );
}

export default Topbar;
