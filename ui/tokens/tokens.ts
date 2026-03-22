/**
 * ZERYON Design Token Constants — TypeScript
 * Version: 1.0.0
 * Source of truth: zeryon-design-tokens.json
 *
 * Usage in React components:
 *   import { tokens } from '@/tokens'
 *   style={{ color: tokens.text.primary }}
 *
 * Or via CSS variables (preferred for Tailwind/inline):
 *   style={{ color: 'var(--text-primary)' }}
 */

export const tokens = {
  surface: {
    page:     '#0f172a',
    panel:    '#1e293b',
    elevated: '#293548',
    overlay:  '#334155',
    hover:    '#243044',
    active:   '#2d3f58',
    sidebar:  '#0f172a',
    topbar:   '#1e293b',
    input:    '#1a2744',
    accent:   'rgba(96, 165, 250, 0.08)',
  },

  text: {
    primary:   '#f1f5f9',
    secondary: '#94a3b8',
    tertiary:  '#64748b',
    disabled:  '#475569',
    inverse:   '#0f172a',
    link:      '#60a5fa',
    accent:    '#a78bfa',
    success:   '#4ade80',
    warning:   '#fbbf24',
    error:     '#f87171',
    kpi:       '#ffffff',
  },

  border: {
    default:  '#334155',
    subtle:   '#1e293b',
    strong:   '#475569',
    focus:    '#60a5fa',
    accent:   '#a78bfa',
    success:  'rgba(74, 222, 128, 0.3)',
    warning:  'rgba(251, 191, 36, 0.3)',
    error:    'rgba(248, 113, 113, 0.3)',
  },

  status: {
    success: {
      base:   '#22c55e',
      bg:     'rgba(34, 197, 94, 0.12)',
      strong: '#16a34a',
    },
    warning: {
      base:   '#f59e0b',
      bg:     'rgba(245, 158, 11, 0.12)',
      strong: '#d97706',
    },
    error: {
      base:   '#ef4444',
      bg:     'rgba(239, 68, 68, 0.12)',
      strong: '#dc2626',
    },
    info: {
      base:   '#60a5fa',
      bg:     'rgba(96, 165, 250, 0.12)',
      strong: '#3b82f6',
    },
    neutral: {
      base:   '#94a3b8',
      bg:     'rgba(148, 163, 184, 0.12)',
    },
  },

  chart: {
    primary:     '#60a5fa',
    secondary:   '#a78bfa',
    tertiary:    '#34d399',
    quaternary:  '#fb923c',
    quinary:     '#f472b6',
    grid:        '#1e293b',
    axis:        '#475569',
    tooltipBg:   '#293548',
    areaPrimary: 'rgba(96, 165, 250, 0.12)',
    series:      ['#60a5fa', '#a78bfa', '#34d399', '#fb923c', '#f472b6'],
  },

  spacing: {
    1:  4,
    2:  8,
    3:  12,
    4:  16,
    5:  20,
    6:  24,
    8:  32,
    10: 40,
    12: 48,
    16: 64,
  },

  radius: {
    sm:   4,
    md:   8,
    lg:   12,
    xl:   16,
    '2xl': 24,
    full: 9999,
  },

  shadow: {
    sm:    '0 1px 3px rgba(0,0,0,0.4)',
    md:    '0 4px 8px rgba(0,0,0,0.5)',
    lg:    '0 8px 24px rgba(0,0,0,0.6)',
    glow:  '0 0 20px rgba(96, 165, 250, 0.2)',
    panel: '0 1px 0 rgba(255,255,255,0.04) inset, 0 2px 8px rgba(0,0,0,0.4)',
  },

  typography: {
    font: {
      sans: "'Inter', system-ui, -apple-system, sans-serif",
      mono: "'JetBrains Mono', 'Fira Code', monospace",
    },
    size: {
      display: 32,
      h1:      24,
      h2:      20,
      h3:      16,
      bodyLg:  16,
      body:    14,
      bodySm:  13,
      label:   12,
      caption: 11,
      kpi:     36,
    },
    weight: {
      regular:  400,
      medium:   500,
      semibold: 600,
      bold:     700,
    },
    leading: {
      tight:  1.2,
      normal: 1.5,
      loose:  1.75,
    },
  },

  layout: {
    viewport:      1440,
    sidebarWidth:  240,
    topbarHeight:  72,
    contentPaddingX: 32,
    contentPaddingY: 24,
    gridGap:       16,
    kpiRowHeight:  120,
  },

  transition: {
    fast:    '120ms ease',
    default: '200ms ease',
    slow:    '350ms ease',
    spring:  '300ms cubic-bezier(0.34, 1.56, 0.64, 1)',
  },
} as const;

/* ─────────────────────────────────────────────────
   TYPE HELPERS
───────────────────────────────────────────────── */

export type SurfaceToken  = keyof typeof tokens.surface;
export type TextToken     = keyof typeof tokens.text;
export type BorderToken   = keyof typeof tokens.border;
export type StatusVariant = keyof typeof tokens.status;
export type ChartColor    = keyof typeof tokens.chart;

/** Returns the CSS variable reference string for a surface token */
export const surfaceVar  = (key: SurfaceToken)  => `var(--surface-${key})`;
export const textVar     = (key: TextToken)     => `var(--text-${key})`;
export const borderVar   = (key: BorderToken)   => `var(--border-${key})`;
export const chartVar    = (key: ChartColor)    =>
  key === 'series' ? tokens.chart.series : `var(--chart-${key.replace(/([A-Z])/g, '-$1').toLowerCase()})`;

/** Recharts-compatible palette — ordered by visual priority */
export const CHART_PALETTE = tokens.chart.series;

/** KPI trend direction helper */
export const trendColor = (delta: number): string => {
  if (delta > 0)  return tokens.text.success;
  if (delta < 0)  return tokens.text.error;
  return tokens.text.tertiary;
};

export const trendBg = (delta: number): string => {
  if (delta > 0)  return tokens.status.success.bg;
  if (delta < 0)  return tokens.status.error.bg;
  return tokens.status.neutral.bg;
};

export default tokens;
