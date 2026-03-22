/**
 * ZERYON — roi/detail
 * PREGA/ZERYON UI Architect v1
 * Role: Management, Analyst
 */

import React, { useState, useEffect, useCallback } from 'react';
import {
  LineChart, Line, BarChart, Bar,
  XAxis, YAxis, CartesianGrid, Tooltip, Legend,
  ResponsiveContainer, ReferenceLine, Area, AreaChart,
} from 'recharts';
import { tokens } from '../tokens/tokens';
import { KpiTile, KpiRow }    from './KpiTile';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Divider } from './Card';
import { Topbar, FilterState } from './Topbar';

// ─── Types ────────────────────────────────────────────────────────────────────

interface RoiSummary {
  training_id:      string;
  training_name:    string;
  roi_percentage:   number;
  roi_delta:        number;
  total_benefit:    number;
  total_cost:       number;
  correlation_r:    number | null;
  sample_size:      number;
}

interface KpiTrendPoint {
  date:                  string;
  kpi_delta_normalized:  number;
  kpi_baseline:          number;
}

interface AttributionItem {
  kpi_name:            string;
  weight_percent:      number;
  monetization_factor: number;
  benefit_eur:         number;
  delta_raw:           number;
}

interface CohortData {
  metric:         string;
  trained:        number;
  control:        number;
}

interface KpiBreakdownRow {
  kpi_name:        string;
  baseline_value:  number;
  post_lag_value:  number;
  delta_raw:       number;
  normalized:      number;
  monetization:    number;
  benefit_eur:     number;
}

// ─── Mock data ────────────────────────────────────────────────────────────────

const MOCK_SUMMARY: RoiSummary = {
  training_id:    '1',
  training_name:  'Advanced Sales Techniques',
  roi_percentage: 142,
  roi_delta:      18.4,
  total_benefit:  84200,
  total_cost:     34400,
  correlation_r:  0.78,
  sample_size:    48,
};

const MOCK_TREND: KpiTrendPoint[] = [
  { date: 'Wk -4', kpi_delta_normalized: 0,    kpi_baseline: 0 },
  { date: 'Wk -3', kpi_delta_normalized: 1.2,  kpi_baseline: 0 },
  { date: 'Wk -2', kpi_delta_normalized: -0.8, kpi_baseline: 0 },
  { date: 'Training', kpi_delta_normalized: 0,  kpi_baseline: 0 },
  { date: 'Wk +1', kpi_delta_normalized: 4.1,  kpi_baseline: 0 },
  { date: 'Wk +2', kpi_delta_normalized: 8.7,  kpi_baseline: 0 },
  { date: 'Wk +3', kpi_delta_normalized: 12.4, kpi_baseline: 0 },
  { date: 'Wk +4', kpi_delta_normalized: 16.2, kpi_baseline: 0 },
  { date: 'Wk +5', kpi_delta_normalized: 18.9, kpi_baseline: 0 },
  { date: 'Wk +6', kpi_delta_normalized: 22.4, kpi_baseline: 0 },
];

const MOCK_ATTRIBUTION: AttributionItem[] = [
  { kpi_name: 'Revenue per Rep',   weight_percent: 40, monetization_factor: 1200, delta_raw: 28.4, benefit_eur: 42300 },
  { kpi_name: 'Deal Close Rate',   weight_percent: 30, monetization_factor: 950,  delta_raw: 18.2, benefit_eur: 24800 },
  { kpi_name: 'Avg Deal Size',     weight_percent: 20, monetization_factor: 680,  delta_raw: 12.1, benefit_eur: 12400 },
  { kpi_name: 'Customer Ret. Rate',weight_percent: 10, monetization_factor: 480,  delta_raw: 10.7, benefit_eur: 4700  },
];

const MOCK_COHORT: CohortData[] = [
  { metric: 'Avg KPI Delta',    trained: 22.4, control: 3.1 },
  { metric: 'Completion Rate',  trained: 94,   control: 62  },
  { metric: 'Performance Score',trained: 81,   control: 58  },
];

const MOCK_KPI_BREAKDOWN: KpiBreakdownRow[] = [
  { kpi_name: 'Revenue per Rep',    baseline_value: 18400, post_lag_value: 23600, delta_raw: 5200, normalized: 82.4, monetization: 1200, benefit_eur: 42300 },
  { kpi_name: 'Deal Close Rate',    baseline_value: 0.31,  post_lag_value: 0.44,  delta_raw: 0.13, normalized: 74.1, monetization: 950,  benefit_eur: 24800 },
  { kpi_name: 'Avg Deal Size',      baseline_value: 4200,  post_lag_value: 5100,  delta_raw: 900,  normalized: 61.8, monetization: 680,  benefit_eur: 12400 },
  { kpi_name: 'Customer Ret. Rate', baseline_value: 0.74,  post_lag_value: 0.81,  delta_raw: 0.07, normalized: 58.2, monetization: 480,  benefit_eur: 4700  },
];

const formatEur = (v: number) =>
  v >= 1000 ? `€ ${(v / 1000).toFixed(0)}K` : `€ ${v}`;

// ─── Custom tooltip ───────────────────────────────────────────────────────────

function CustomTooltip({ active, payload, label }: any) {
  if (!active || !payload?.length) return null;
  return (
    <div style={{ background: tokens.chart.tooltipBg, border: `1px solid ${tokens.border.default}`, borderRadius: tokens.radius.md, padding: `${tokens.spacing[3]}px ${tokens.spacing[4]}px`, fontSize: tokens.typography.size.bodySm }}>
      <div style={{ color: tokens.text.secondary, marginBottom: 4, fontSize: tokens.typography.size.label }}>{label}</div>
      {payload.map((e: any) => (
        <div key={e.dataKey} style={{ color: e.color, fontWeight: tokens.typography.weight.medium }}>
          {e.name}: {typeof e.value === 'number' ? e.value.toFixed(1) : e.value}
        </div>
      ))}
    </div>
  );
}

// ─── KPI Trend Chart ──────────────────────────────────────────────────────────

function KpiTrendChart({ data, trainingEndIndex, isLoading, isError }: {
  data: KpiTrendPoint[];
  trainingEndIndex?: number;
  isLoading: boolean;
  isError: boolean;
}) {
  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="KPI Delta — Post-Training vs Baseline" subtitle="30-day lag period applied · Wk +1 = first post-lag week" />
      {isLoading ? (
        <SkeletonChart height={230} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No KPI trend data" />
      ) : (
        <ResponsiveContainer width="100%" height={230}>
          <AreaChart data={data} margin={{ top: 8, right: 16, bottom: 0, left: 0 }}>
            <defs>
              <linearGradient id="kpiGradient" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%"  stopColor={tokens.chart.primary} stopOpacity={0.18} />
                <stop offset="95%" stopColor={tokens.chart.primary} stopOpacity={0} />
              </linearGradient>
            </defs>
            <CartesianGrid stroke={tokens.chart.grid} strokeDasharray="3 3" vertical={false} />
            <XAxis dataKey="date" tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={{ stroke: tokens.chart.grid }} tickLine={false} />
            <YAxis tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={false} tickLine={false} tickFormatter={(v) => v.toFixed(0)} />
            <Tooltip content={<CustomTooltip />} />
            <ReferenceLine x="Training" stroke={tokens.status.warning.base} strokeDasharray="4 4" label={{ value: 'Training End', fill: tokens.status.warning.base, fontSize: 10 }} />
            <ReferenceLine y={0} stroke={tokens.border.strong} strokeDasharray="2 2" />
            <Area type="monotone" dataKey="kpi_delta_normalized" name="KPI Delta (norm.)" stroke={tokens.chart.primary} strokeWidth={2} fill="url(#kpiGradient)" dot={false} activeDot={{ r: 4, fill: tokens.chart.primary }} />
            <Line type="monotone" dataKey="kpi_baseline" name="Baseline" stroke={tokens.chart.secondary} strokeWidth={1.5} strokeDasharray="4 4" dot={false} />
            <Legend wrapperStyle={{ fontSize: tokens.typography.size.caption, paddingTop: 8 }} />
          </AreaChart>
        </ResponsiveContainer>
      )}
    </Card>
  );
}

// ─── Attribution Breakdown ────────────────────────────────────────────────────

function AttributionCard({ data, totalBenefit, isLoading, isError }: {
  data: AttributionItem[];
  totalBenefit: number;
  isLoading: boolean;
  isError: boolean;
}) {
  return (
    <Card style={{ height: 340 }}>
      <CardHeader title="Attribution Breakdown" subtitle="Benefit per KPI mapping · Weighted linear attribution" />
      {isLoading ? (
        <SkeletonRows rows={4} height={44} gap={0} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="No KPI mappings configured for this training" />
      ) : (
        <div>
          {data.map((item, index) => (
            <div key={item.kpi_name} style={{
              display: 'flex',
              alignItems: 'center',
              gap: 'var(--spacing-3)',
              padding: 'var(--spacing-3) 0',
              borderBottom: index < data.length - 1 ? '1px solid var(--border-subtle)' : 'none',
            }}>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ fontSize: 'var(--text-size-body-sm)', fontWeight: 'var(--font-weight-medium)', color: 'var(--text-primary)', marginBottom: 3 }}>
                  {item.kpi_name}
                </div>
                <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)', fontFamily: 'var(--font-mono)' }}>
                  Δ{item.delta_raw.toFixed(1)} × €{item.monetization_factor}/unit × {item.weight_percent}%
                </div>
              </div>
              <div style={{
                padding: '2px 8px',
                background: 'var(--status-info-bg)',
                borderRadius: 'var(--radius-full)',
                fontSize: 'var(--text-size-caption)',
                color: 'var(--text-link)',
                fontWeight: 'var(--font-weight-medium)',
                flexShrink: 0,
              }}>
                {item.weight_percent}%
              </div>
              <div style={{ fontSize: 'var(--text-size-body-sm)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-success)', minWidth: 60, textAlign: 'right', flexShrink: 0 }}>
                {formatEur(item.benefit_eur)}
              </div>
            </div>
          ))}

          {/* Total row */}
          <div style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            padding: 'var(--spacing-3) var(--spacing-4)',
            marginTop: 'var(--spacing-2)',
            background: 'var(--surface-elevated)',
            borderRadius: 'var(--radius-md)',
            border: '1px solid var(--border-strong)',
          }}>
            <span style={{ fontSize: 'var(--text-size-body-sm)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>Total Benefit</span>
            <span style={{ fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-bold)', color: 'var(--text-success)' }}>
              {formatEur(totalBenefit)}
            </span>
          </div>
        </div>
      )}
    </Card>
  );
}

// ─── Cohort Comparison ────────────────────────────────────────────────────────

function CohortCard({ data, isLoading, isError }: { data: CohortData[]; isLoading: boolean; isError: boolean }) {
  return (
    <Card>
      <CardHeader title="Cohort Comparison" subtitle="Trained group vs control (same dept + salary band, ≥5 members)" />
      {isLoading ? (
        <SkeletonChart height={200} />
      ) : isError ? (
        <ErrorState />
      ) : data.length === 0 ? (
        <EmptyState message="Minimum 5 members required for cohort analysis" />
      ) : (
        <>
          <ResponsiveContainer width="100%" height={180}>
            <BarChart data={data} margin={{ top: 4, right: 8, bottom: 0, left: 8 }}>
              <CartesianGrid stroke={tokens.chart.grid} strokeDasharray="3 3" vertical={false} />
              <XAxis dataKey="metric" tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={false} tickLine={false} />
              <YAxis tick={{ fill: tokens.chart.axis, fontSize: 11 }} axisLine={false} tickLine={false} />
              <Tooltip content={<CustomTooltip />} />
              <Legend wrapperStyle={{ fontSize: tokens.typography.size.caption }} />
              <Bar dataKey="trained" name="Trained"      fill={tokens.chart.primary}    radius={[tokens.radius.sm, tokens.radius.sm, 0, 0]} maxBarSize={28} />
              <Bar dataKey="control" name="Control"      fill={tokens.chart.secondary}  radius={[tokens.radius.sm, tokens.radius.sm, 0, 0]} maxBarSize={28} opacity={0.6} />
            </BarChart>
          </ResponsiveContainer>

          {/* Cohort stats strip */}
          <div style={{ display: 'flex', gap: 'var(--spacing-4)', marginTop: 'var(--spacing-4)', paddingTop: 'var(--spacing-3)', borderTop: '1px solid var(--border-subtle)' }}>
            {[
              { label: 'Trained group', value: 'n=48', color: tokens.status.info.bg, textColor: tokens.status.info.base },
              { label: 'Control group', value: 'n=41', color: tokens.status.neutral.bg, textColor: tokens.status.neutral.base },
              { label: 'Period',        value: 'Q1 2026', color: 'transparent', textColor: tokens.text.tertiary },
            ].map((stat) => (
              <div key={stat.label} style={{
                display: 'flex',
                alignItems: 'center',
                gap: 'var(--spacing-2)',
                padding: '3px 10px 3px 6px',
                background: stat.color,
                borderRadius: 'var(--radius-full)',
                border: `1px solid ${stat.color === 'transparent' ? 'transparent' : tokens.border.default}`,
              }}>
                <span style={{ fontSize: 'var(--text-size-caption)', color: tokens.text.tertiary }}>{stat.label}:</span>
                <span style={{ fontSize: 'var(--text-size-caption)', fontWeight: 'var(--font-weight-semibold)', color: stat.textColor }}>{stat.value}</span>
              </div>
            ))}
          </div>
        </>
      )}
    </Card>
  );
}

// ─── KPI Breakdown Table ──────────────────────────────────────────────────────

function KpiBreakdownTable({ data, isLoading, isError }: { data: KpiBreakdownRow[]; isLoading: boolean; isError: boolean }) {
  const totalBenefit = data.reduce((sum, r) => sum + r.benefit_eur, 0);

  const thStyle: React.CSSProperties = {
    padding: 'var(--spacing-3) var(--spacing-4)',
    fontSize: 'var(--text-size-label)',
    fontWeight: 'var(--font-weight-semibold)',
    color: 'var(--text-tertiary)',
    textAlign: 'left',
    textTransform: 'uppercase',
    letterSpacing: '0.06em',
    borderBottom: '1px solid var(--border-default)',
    background: 'var(--surface-panel)',
    whiteSpace: 'nowrap',
  };
  const tdStyle: React.CSSProperties = {
    padding: 'var(--spacing-3) var(--spacing-4)',
    fontSize: 'var(--text-size-body-sm)',
    color: 'var(--text-primary)',
    borderBottom: '1px solid var(--border-subtle)',
    verticalAlign: 'middle',
  };

  return (
    <Card noPadding>
      <div style={{ padding: 'var(--spacing-4) var(--spacing-6)', borderBottom: '1px solid var(--border-subtle)' }}>
        <h3 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
          KPI Breakdown
        </h3>
      </div>
      {isLoading ? (
        <div style={{ padding: 'var(--spacing-6)' }}><SkeletonRows rows={4} height={48} gap={1} /></div>
      ) : isError ? (
        <div style={{ padding: 'var(--spacing-6)' }}><ErrorState /></div>
      ) : (
        <div style={{ overflowX: 'auto' }}>
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <thead>
              <tr>
                <th style={{ ...thStyle, paddingLeft: 'var(--spacing-6)', width: '22%' }}>KPI</th>
                <th style={{ ...thStyle, width: '13%' }}>Baseline</th>
                <th style={{ ...thStyle, width: '13%' }}>Post-Lag</th>
                <th style={{ ...thStyle, width: '10%' }}>Δ Raw</th>
                <th style={{ ...thStyle, width: '14%' }}>Normalized</th>
                <th style={{ ...thStyle, width: '12%', fontFamily: 'var(--font-mono)' }}>Factor</th>
                <th style={{ ...thStyle, width: '14%', paddingRight: 'var(--spacing-6)', textAlign: 'right' }}>Benefit</th>
              </tr>
            </thead>
            <tbody>
              {data.map((row) => (
                <tr key={row.kpi_name}
                  onMouseEnter={(e) => (e.currentTarget.style.background = 'var(--surface-hover)')}
                  onMouseLeave={(e) => (e.currentTarget.style.background = 'transparent')}
                >
                  <td style={{ ...tdStyle, paddingLeft: 'var(--spacing-6)', fontWeight: 'var(--font-weight-medium)' }}>{row.kpi_name}</td>
                  <td style={{ ...tdStyle, color: 'var(--text-secondary)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>{row.baseline_value.toLocaleString()}</td>
                  <td style={{ ...tdStyle, color: 'var(--text-primary)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>{row.post_lag_value.toLocaleString()}</td>
                  <td style={{ ...tdStyle }}>
                    <span style={{ color: row.delta_raw > 0 ? 'var(--text-success)' : 'var(--text-error)', fontWeight: 'var(--font-weight-medium)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>
                      {row.delta_raw > 0 ? '+' : ''}{row.delta_raw}
                    </span>
                  </td>
                  <td style={tdStyle}>
                    <div style={{ marginBottom: 3, fontSize: 'var(--text-size-caption)', color: 'var(--text-secondary)' }}>{row.normalized.toFixed(1)}</div>
                    <div style={{ height: 4, borderRadius: 'var(--radius-full)', background: 'var(--surface-elevated)' }}>
                      <div style={{ height: '100%', width: `${row.normalized}%`, background: tokens.chart.primary, borderRadius: 'var(--radius-full)' }} />
                    </div>
                  </td>
                  <td style={{ ...tdStyle, color: 'var(--text-secondary)', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)' }}>€{row.monetization}/unit</td>
                  <td style={{ ...tdStyle, paddingRight: 'var(--spacing-6)', textAlign: 'right', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-success)' }}>
                    {formatEur(row.benefit_eur)}
                  </td>
                </tr>
              ))}
            </tbody>
            <tfoot>
              <tr style={{ background: 'var(--surface-elevated)' }}>
                <td colSpan={6} style={{ ...tdStyle, paddingLeft: 'var(--spacing-6)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)', borderTop: '1px solid var(--border-strong)', borderBottom: 'none' }}>
                  Total Benefit
                </td>
                <td style={{ ...tdStyle, paddingRight: 'var(--spacing-6)', textAlign: 'right', fontWeight: 'var(--font-weight-bold)', color: 'var(--text-success)', fontSize: 'var(--text-size-h3)', borderTop: '1px solid var(--border-strong)', borderBottom: 'none' }}>
                  {formatEur(totalBenefit)}
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      )}
    </Card>
  );
}

// ─── ROI Detail View ──────────────────────────────────────────────────────────

export interface RoiDetailProps {
  trainingId?: string;
  apiBase?:    string;
  onBack?:     () => void;
}

export function RoiDetail({ trainingId = '1', apiBase = '/wp-json/zeryon/v1', onBack }: RoiDetailProps) {
  const [filters, setFilters]     = useState<Partial<FilterState>>({ period: '30d' });
  const [summary,   setSummary]   = useState<RoiSummary | null>(null);
  const [trend,     setTrend]     = useState<KpiTrendPoint[]>([]);
  const [attribution, setAttrib]  = useState<AttributionItem[]>([]);
  const [cohort,    setCohort]    = useState<CohortData[]>([]);
  const [breakdown, setBreakdown] = useState<KpiBreakdownRow[]>([]);
  const [loading, setLoading]     = useState({ kpi: true, trend: true, attrib: true, cohort: true, breakdown: true });
  const [error,   setError]       = useState({ kpi: false, trend: false, attrib: false, cohort: false, breakdown: false });

  const loadData = useCallback(() => {
    setLoading({ kpi: true, trend: true, attrib: true, cohort: true, breakdown: true });
    setTimeout(() => {
      setSummary(MOCK_SUMMARY);
      setTrend(MOCK_TREND);
      setAttrib(MOCK_ATTRIBUTION);
      setCohort(MOCK_COHORT);
      setBreakdown(MOCK_KPI_BREAKDOWN);
      setLoading({ kpi: false, trend: false, attrib: false, cohort: false, breakdown: false });
    }, 700);
  }, [trainingId, filters]);

  useEffect(() => { loadData(); }, [loadData]);

  const corrColor = summary?.correlation_r !== null && summary?.correlation_r !== undefined
    ? (summary.correlation_r >= 0.7 ? 'success' : summary.correlation_r >= 0.4 ? 'warning' : 'error')
    : 'neutral';

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      <Topbar
        screenTitle={summary ? `ROI — ${summary.training_name}` : 'ROI Analysis'}
        filters={filters}
        onFilterChange={(f) => setFilters(prev => ({ ...prev, ...f }))}
        onExport={() => {}}
        onRefresh={loadData}
      />

      <main style={{ flex: 1, padding: 'var(--layout-content-y) var(--layout-content-x)', display: 'flex', flexDirection: 'column', gap: 'var(--layout-grid-gap)', overflowY: 'auto' }}>

        {/* ROW 1 — KPI tiles */}
        <KpiRow>
          <KpiTile
            label="ROI Score"
            value={summary ? `${summary.roi_percentage}%` : undefined}
            delta={summary ? `+${summary.roi_delta}% vs prev period` : undefined}
            trend="up"
            subtitle="((Benefit − Cost) / Cost) × 100"
            accent={summary ? (summary.roi_percentage > 0 ? 'success' : 'error') : 'neutral'}
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Total Benefit"
            value={summary ? formatEur(summary.total_benefit) : undefined}
            delta="Weighted KPI attribution"
            trend="up"
            accent="success"
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Training Cost"
            value={summary ? formatEur(summary.total_cost) : undefined}
            delta="Direct + indirect"
            trend="flat"
            accent="neutral"
            isLoading={loading.kpi}
          />
          <KpiTile
            label="Correlation (r)"
            value={summary?.correlation_r !== null && summary?.correlation_r !== undefined ? summary.correlation_r.toFixed(2) : undefined}
            delta={summary ? (summary.sample_size >= 5 ? `n=${summary.sample_size} samples · Pearson` : 'Insufficient data (n<5)') : undefined}
            trend={corrColor === 'success' ? 'up' : 'flat'}
            accent={corrColor as any}
            isLoading={loading.kpi}
            isEmpty={summary?.sample_size < 5}
          />
        </KpiRow>

        {/* ROW 2 — Trend chart + Attribution */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <KpiTrendChart data={trend} isLoading={loading.trend} isError={error.trend} />
          </div>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <AttributionCard data={attribution} totalBenefit={summary?.total_benefit ?? 0} isLoading={loading.attrib} isError={error.attrib} />
          </div>
        </div>

        {/* ROW 3 — Cohort + KPI breakdown */}
        <div style={{ display: 'flex', gap: 'var(--layout-grid-gap)' }}>
          <div style={{ flex: '1 1 0', minWidth: 0 }}>
            <CohortCard data={cohort} isLoading={loading.cohort} isError={error.cohort} />
          </div>
          <div style={{ flex: '2 1 0', minWidth: 0 }}>
            <KpiBreakdownTable data={breakdown} isLoading={loading.breakdown} isError={error.breakdown} />
          </div>
        </div>
      </main>
    </div>
  );
}

export default RoiDetail;
