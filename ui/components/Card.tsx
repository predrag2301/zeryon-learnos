/**
 * ZERYON — card/* base components
 * PREGA/ZERYON UI Architect v1
 *
 * Card, CardHeader, DataStates (loading/empty/error)
 * Token-only styling.
 */

import React from 'react';

// ─── Card ─────────────────────────────────────────────────────────────────────

interface CardProps {
  children: React.ReactNode;
  style?: React.CSSProperties;
  noPadding?: boolean;
}

export function Card({ children, style, noPadding }: CardProps) {
  return (
    <div style={{
      background: 'var(--surface-panel)',
      border: '1px solid var(--border-default)',
      borderRadius: 'var(--radius-lg)',
      boxShadow: 'var(--shadow-panel)',
      padding: noPadding ? 0 : 'var(--spacing-6)',
      overflow: 'hidden',
      ...style,
    }}>
      {children}
    </div>
  );
}

// ─── CardHeader ───────────────────────────────────────────────────────────────

interface CardHeaderProps {
  title: string;
  subtitle?: string;
  badge?: React.ReactNode;
  action?: React.ReactNode;
}

export function CardHeader({ title, subtitle, badge, action }: CardHeaderProps) {
  return (
    <div style={{
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'flex-start',
      marginBottom: 'var(--spacing-5)',
    }}>
      <div>
        <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)' }}>
          <h3 style={{
            margin: 0,
            fontSize: 'var(--text-size-h3)',
            fontWeight: 'var(--font-weight-semibold)',
            color: 'var(--text-primary)',
            lineHeight: 'var(--leading-tight)',
          }}>
            {title}
          </h3>
          {badge}
        </div>
        {subtitle && (
          <p style={{
            margin: '4px 0 0',
            fontSize: 'var(--text-size-caption)',
            color: 'var(--text-tertiary)',
          }}>
            {subtitle}
          </p>
        )}
      </div>
      {action && <div>{action}</div>}
    </div>
  );
}

// ─── Skeleton ─────────────────────────────────────────────────────────────────

interface SkeletonProps {
  rows?: number;
  height?: number;
  gap?: number;
}

export function SkeletonRows({ rows = 3, height = 40, gap = 12 }: SkeletonProps) {
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap }}>
      {Array.from({ length: rows }).map((_, i) => (
        <div
          key={i}
          className="z-skeleton"
          style={{
            height,
            borderRadius: 'var(--radius-md)',
            opacity: 1 - (i * 0.15),
          }}
        />
      ))}
    </div>
  );
}

export function SkeletonChart({ height = 200 }: { height?: number }) {
  return (
    <div
      className="z-skeleton"
      style={{
        width: '100%',
        height,
        borderRadius: 'var(--radius-md)',
      }}
    />
  );
}

// ─── Empty State ──────────────────────────────────────────────────────────────

interface EmptyStateProps {
  message?: string;
  icon?: 'check' | 'search' | 'data';
}

const EMPTY_ICONS: Record<string, string> = {
  check:  'M22 11.08V12a10 10 0 11-5.93-9.14 M22 4L12 14.01l-3-3',
  search: 'M11 19a8 8 0 100-16 8 8 0 000 16z M21 21l-4.35-4.35',
  data:   'M3 3h18v18H3z M3 9h18 M3 15h18 M9 3v18',
};

export function EmptyState({ message = 'No data available', icon = 'data' }: EmptyStateProps) {
  return (
    <div className="z-empty-state">
      <svg width={32} height={32} viewBox="0 0 24 24" fill="none" stroke="var(--text-tertiary)" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
        <path d={EMPTY_ICONS[icon]} />
      </svg>
      <span>{message}</span>
    </div>
  );
}

// ─── Error State ──────────────────────────────────────────────────────────────

interface ErrorStateProps {
  message?: string;
  onRetry?: () => void;
}

export function ErrorState({ message = 'Failed to load data. Try again.', onRetry }: ErrorStateProps) {
  return (
    <div className="z-error-state" style={{ flexDirection: 'column' }}>
      <svg width={24} height={24} viewBox="0 0 24 24" fill="none" stroke="var(--status-error)" strokeWidth="1.75" strokeLinecap="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z M12 9v4 M12 17h.01" />
      </svg>
      <span style={{ color: 'var(--text-error)', fontSize: 'var(--text-size-body-sm)' }}>{message}</span>
      {onRetry && (
        <button
          onClick={onRetry}
          style={{
            marginTop: 'var(--spacing-2)',
            padding: 'var(--spacing-2) var(--spacing-4)',
            background: 'var(--status-error-bg)',
            border: '1px solid var(--border-error)',
            borderRadius: 'var(--radius-md)',
            color: 'var(--text-error)',
            cursor: 'pointer',
            fontSize: 'var(--text-size-body-sm)',
            fontFamily: 'var(--font-sans)',
          }}
        >
          Retry
        </button>
      )}
    </div>
  );
}

// ─── Status Chip ──────────────────────────────────────────────────────────────

export type ChipVariant = 'success' | 'warning' | 'error' | 'info' | 'neutral';

export function Chip({ label, variant = 'neutral' }: { label: string; variant?: ChipVariant }) {
  return <span className={`z-chip-${variant}`}>{label}</span>;
}

// ─── Badge (count) ────────────────────────────────────────────────────────────

export function CountBadge({ count, variant = 'warning' }: { count: number; variant?: ChipVariant }) {
  return (
    <span style={{
      display: 'inline-flex',
      alignItems: 'center',
      justifyContent: 'center',
      minWidth: 20,
      height: 20,
      padding: '0 var(--spacing-2)',
      background: variant === 'warning' ? 'var(--status-warning-bg)' : 'var(--status-info-bg)',
      color: variant === 'warning' ? 'var(--status-warning)' : 'var(--status-info)',
      borderRadius: 'var(--radius-full)',
      fontSize: 'var(--text-size-caption)',
      fontWeight: 'var(--font-weight-bold)',
    }}>
      {count}
    </span>
  );
}

// ─── Divider ─────────────────────────────────────────────────────────────────

export function Divider() {
  return (
    <div style={{
      height: 1,
      background: 'var(--border-subtle)',
      margin: '0 calc(-1 * var(--spacing-6))',
    }} />
  );
}
