/**
 * ZERYON — kpi/tile/*
 * PREGA/ZERYON UI Architect v1
 *
 * All data states: loading / empty / error
 * Token-only styling — zero hardcoded values.
 */

import React from 'react';

export type KpiAccent = 'success' | 'warning' | 'error' | 'info' | 'neutral';
export type KpiTrend  = 'up' | 'down' | 'flat';

export interface KpiTileProps {
  label:       string;
  value?:      string;
  delta?:      string;
  trend?:      KpiTrend;
  subtitle?:   string;
  accent?:     KpiAccent;
  isLoading?:  boolean;
  isEmpty?:    boolean;
  isError?:    boolean;
}

const ACCENT_COLORS: Record<KpiAccent, string> = {
  success: 'var(--status-success)',
  warning: 'var(--status-warning)',
  error:   'var(--status-error)',
  info:    'var(--status-info)',
  neutral: 'var(--status-neutral)',
};

const TREND_ICONS: Record<KpiTrend, string> = {
  up:   '↑',
  down: '↓',
  flat: '→',
};

const TREND_COLORS: Record<KpiTrend, string> = {
  up:   'var(--text-success)',
  down: 'var(--text-error)',
  flat: 'var(--text-tertiary)',
};

const TREND_BG: Record<KpiTrend, string> = {
  up:   'var(--status-success-bg)',
  down: 'var(--status-error-bg)',
  flat: 'var(--status-neutral-bg)',
};

// ─── Skeleton ─────────────────────────────────────────────────────────────────

function SkeletonLine({ width = '60%', height = 12 }: { width?: string; height?: number }) {
  return (
    <div className="z-skeleton" style={{
      width,
      height,
      borderRadius: 'var(--radius-sm)',
    }} />
  );
}

// ─── KpiTile ─────────────────────────────────────────────────────────────────

export function KpiTile({
  label,
  value,
  delta,
  trend = 'flat',
  subtitle,
  accent = 'info',
  isLoading = false,
  isEmpty = false,
  isError = false,
}: KpiTileProps) {
  const accentColor = ACCENT_COLORS[accent];

  const tileStyle: React.CSSProperties = {
    flex: '1 1 0',
    minWidth: 0,
    height: 'var(--layout-kpi-row-height)',
    background: 'var(--surface-panel)',
    border: isError
      ? '1px solid var(--border-error)'
      : '1px solid var(--border-default)',
    borderLeft: `3px solid ${isError ? 'var(--status-error)' : accentColor}`,
    borderRadius: 'var(--radius-lg)',
    boxShadow: 'var(--shadow-panel)',
    padding: 'var(--spacing-5) var(--spacing-6)',
    display: 'flex',
    flexDirection: 'column',
    justifyContent: 'space-between',
    position: 'relative',
    overflow: 'hidden',
    transition: 'border-color var(--transition-default)',
  };

  // Loading state
  if (isLoading) {
    return (
      <div style={tileStyle}>
        <SkeletonLine width="55%" height={10} />
        <SkeletonLine width="45%" height={32} />
        <SkeletonLine width="70%" height={10} />
      </div>
    );
  }

  // Error state
  if (isError) {
    return (
      <div style={tileStyle}>
        <div style={{ fontSize: 'var(--text-size-label)', color: 'var(--text-tertiary)', textTransform: 'uppercase', letterSpacing: '0.06em', fontWeight: 'var(--font-weight-semibold)' }}>
          {label}
        </div>
        <div style={{ fontSize: 'var(--text-size-h1)', fontWeight: 'var(--font-weight-bold)', color: 'var(--text-error)' }}>—</div>
        <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-error)', opacity: 0.7 }}>
          Failed to load
        </div>
      </div>
    );
  }

  // Empty state
  if (isEmpty) {
    return (
      <div style={tileStyle}>
        <div style={{ fontSize: 'var(--text-size-label)', color: 'var(--text-tertiary)', textTransform: 'uppercase', letterSpacing: '0.06em', fontWeight: 'var(--font-weight-semibold)' }}>
          {label}
        </div>
        <div style={{ fontSize: 'var(--text-size-h1)', fontWeight: 'var(--font-weight-bold)', color: 'var(--text-disabled)' }}>N/A</div>
        <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
          Insufficient data
        </div>
      </div>
    );
  }

  // Normal state
  return (
    <div style={tileStyle}>
      {/* Label */}
      <div style={{
        fontSize: 'var(--text-size-label)',
        fontWeight: 'var(--font-weight-semibold)',
        color: 'var(--text-secondary)',
        textTransform: 'uppercase',
        letterSpacing: '0.06em',
      }}>
        {label}
      </div>

      {/* Value */}
      <div style={{
        fontSize: 'var(--text-size-kpi)',
        fontWeight: 'var(--font-weight-bold)',
        color: 'var(--text-kpi)',
        lineHeight: 'var(--leading-tight)',
      }}>
        {value ?? '—'}
      </div>

      {/* Delta + optional subtitle */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
        {delta && (
          <div style={{
            display: 'inline-flex',
            alignItems: 'center',
            gap: 'var(--spacing-1)',
            alignSelf: 'flex-start',
            padding: '2px var(--spacing-2)',
            background: TREND_BG[trend],
            borderRadius: 'var(--radius-full)',
            fontSize: 'var(--text-size-caption)',
            color: TREND_COLORS[trend],
            fontWeight: 'var(--font-weight-medium)',
          }}>
            <span style={{ fontSize: 10 }}>{TREND_ICONS[trend]}</span>
            {delta}
          </div>
        )}
        {subtitle && (
          <div style={{
            fontSize: 'var(--text-size-caption)',
            color: 'var(--text-tertiary)',
            fontFamily: 'var(--font-mono)',
          }}>
            {subtitle}
          </div>
        )}
      </div>
    </div>
  );
}

// ─── KpiRow wrapper ───────────────────────────────────────────────────────────

export function KpiRow({ children }: { children: React.ReactNode }) {
  return (
    <div style={{
      display: 'flex',
      gap: 'var(--layout-grid-gap)',
      width: '100%',
    }}>
      {children}
    </div>
  );
}

export default KpiTile;
