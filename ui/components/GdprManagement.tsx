/**
 * ZERYON — GDPR Management Screen
 * PREGA/ZERYON UI Architect v1 | spec: gdpr-spec.md
 *
 * Roles: management (full), hr_ld (full), analyst (read-only)
 * Displays: data subject KPIs, retention policy chart, consent donut,
 *            deletion request queue, audit log
 */

import React, { useState, useEffect } from 'react';
import {
  BarChart, Bar, PieChart, Pie, Cell,
  XAxis, YAxis, Tooltip, ResponsiveContainer, ReferenceLine,
} from 'recharts';
import { Card, CardHeader, SkeletonRows, SkeletonChart, EmptyState, ErrorState, Chip } from './Card';
import { KpiTile, KpiRow } from './KpiTile';

// ─── Types ────────────────────────────────────────────────────────────────────

interface RetentionPolicy { category: string; days: number; maxDays: number }
interface ConsentSegment  { name: string; value: number; color: string }

interface DeletionRequest {
  id:        string;
  subject:   string;
  requested: string;
  category:  string;
  status:    'Pending' | 'Processing' | 'Completed';
  slaDue:    string;
  overdue:   boolean;
}

interface AuditEntry {
  timestamp: string;
  actor:     string;
  actorRole: string;
  action:    'VIEW' | 'EXPORT' | 'DELETE' | 'ANONYMIZE';
  category:  string;
  subject:   string;
  source:    string;
}

// ─── Mock Data ────────────────────────────────────────────────────────────────

const MOCK_RETENTION: RetentionPolicy[] = [
  { category: 'Training Records',    days: 730, maxDays: 730 },
  { category: 'LMS Activity Logs',   days: 365, maxDays: 730 },
  { category: 'Performance KPIs',    days: 365, maxDays: 730 },
  { category: 'Personal Data',       days: 180, maxDays: 730 },
  { category: 'Anonymized Data',     days: 730, maxDays: 730 },
];

const MOCK_CONSENT: ConsentSegment[] = [
  { name: 'Active',           value: 1174, color: 'var(--status-success-text)' },
  { name: 'Withdrawn',        value:   52, color: 'var(--status-error-text)' },
  { name: 'Pending Review',   value:   21, color: 'var(--status-warning-text)' },
];

const MOCK_DELETIONS: DeletionRequest[] = [
  { id: 'DEL-2024-0041', subject: 'SUB-****-7741', requested: '2026-03-01', category: 'Personal Data',     status: 'Pending',    slaDue: '2026-03-31', overdue: false },
  { id: 'DEL-2024-0040', subject: 'SUB-****-3318', requested: '2026-02-20', category: 'All Data',          status: 'Processing', slaDue: '2026-03-22', overdue: true  },
  { id: 'DEL-2024-0039', subject: 'SUB-****-9901', requested: '2026-02-15', category: 'LMS Logs',          status: 'Pending',    slaDue: '2026-03-17', overdue: true  },
  { id: 'DEL-2024-0038', subject: 'SUB-****-4455', requested: '2026-01-30', category: 'Personal Data',     status: 'Completed',  slaDue: '2026-02-28', overdue: false },
  { id: 'DEL-2024-0037', subject: 'SUB-****-2200', requested: '2026-01-12', category: 'Training Records',  status: 'Completed',  slaDue: '2026-02-11', overdue: false },
];

const MOCK_AUDIT: AuditEntry[] = [
  { timestamp: '2026-03-22 14:31:07', actor: 'admin',    actorRole: 'Management', action: 'EXPORT',    category: 'All Data',     subject: 'Bulk',           source: '10.0.0.12'  },
  { timestamp: '2026-03-22 11:05:44', actor: 'l.weber',  actorRole: 'HR/L&D',    action: 'VIEW',      category: 'Personal Data', subject: 'SUB-****-9901', source: '10.0.0.31'  },
  { timestamp: '2026-03-21 16:20:11', actor: 'system',   actorRole: 'System',    action: 'ANONYMIZE', category: 'LMS Logs',      subject: 'SUB-****-1122', source: 'cron'       },
  { timestamp: '2026-03-21 09:44:55', actor: 'admin',    actorRole: 'Management', action: 'DELETE',    category: 'Personal Data', subject: 'SUB-****-4455', source: '10.0.0.12'  },
  { timestamp: '2026-03-20 15:00:03', actor: 'k.bauer',  actorRole: 'Analyst',   action: 'VIEW',      category: 'KPI Trends',    subject: 'Bulk',           source: '10.0.0.88'  },
  { timestamp: '2026-03-20 08:11:29', actor: 'system',   actorRole: 'System',    action: 'ANONYMIZE', category: 'Training Logs', subject: 'SUB-****-5577', source: 'cron'       },
];

// ─── Helpers ──────────────────────────────────────────────────────────────────

const ACTION_COLORS: Record<AuditEntry['action'], string> = {
  VIEW:      'var(--status-info-bg)',
  EXPORT:    'var(--status-warning-bg)',
  DELETE:    'var(--status-error-bg)',
  ANONYMIZE: 'var(--status-success-bg)',
};
const ACTION_TEXT: Record<AuditEntry['action'], string> = {
  VIEW:      'var(--text-link)',
  EXPORT:    'var(--status-warning-text)',
  DELETE:    'var(--status-error-text)',
  ANONYMIZE: 'var(--status-success-text)',
};

const STATUS_CHIP_MAP: Record<DeletionRequest['status'], 'warning' | 'info' | 'success'> = {
  Pending:    'warning',
  Processing: 'info',
  Completed:  'success',
};

// ─── Custom Tooltip ───────────────────────────────────────────────────────────

function RetentionTooltip({ active, payload }: any) {
  if (!active || !payload?.length) return null;
  const d = payload[0]?.payload as RetentionPolicy;
  return (
    <div style={{
      background: 'var(--surface-elevated)',
      border: '1px solid var(--border-default)',
      borderRadius: 'var(--radius-md)',
      padding: 'var(--spacing-3)',
      fontSize: 'var(--text-size-body-sm)',
    }}>
      <div style={{ color: 'var(--text-primary)', fontWeight: 'var(--font-weight-medium)', marginBottom: 4 }}>{d?.category}</div>
      <div style={{ color: 'var(--text-secondary)' }}>{d?.days} days configured</div>
      <div style={{ color: 'var(--text-tertiary)' }}>Max: {d?.maxDays} days</div>
    </div>
  );
}

// ─── Consent Donut ────────────────────────────────────────────────────────────

function ConsentDonut({ data, isLoading, isError }: {
  data: ConsentSegment[];
  isLoading: boolean;
  isError: boolean;
}) {
  const total = data.reduce((s, d) => s + d.value, 0);

  if (isLoading) return <SkeletonChart height={220} />;
  if (isError)   return <ErrorState message="Failed to load consent data" />;
  if (!data.length) return <EmptyState message="No consent data available" icon="data" />;

  return (
    <div>
      <div style={{ height: 200, position: 'relative' }}>
        <ResponsiveContainer width="100%" height="100%">
          <PieChart>
            <Pie data={data} cx="50%" cy="50%" innerRadius={64} outerRadius={88} dataKey="value" strokeWidth={0}>
              {data.map((entry, i) => (
                <Cell key={i} fill={entry.color} opacity={0.85} />
              ))}
            </Pie>
          </PieChart>
        </ResponsiveContainer>
        {/* Center label */}
        <div style={{
          position: 'absolute', top: '50%', left: '50%',
          transform: 'translate(-50%, -50%)',
          textAlign: 'center', pointerEvents: 'none',
        }}>
          <div style={{ fontSize: 'var(--text-size-kpi)', fontWeight: 'var(--font-weight-bold)', color: 'var(--text-primary)', lineHeight: 1 }}>
            {total.toLocaleString()}
          </div>
          <div style={{ fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)', marginTop: 2 }}>subjects</div>
        </div>
      </div>
      {/* Legend */}
      <div style={{ display: 'flex', flexDirection: 'column', gap: 'var(--spacing-2)', marginTop: 'var(--spacing-4)' }}>
        {data.map((entry, i) => (
          <div key={i} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 'var(--spacing-3)' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)' }}>
              <div style={{ width: 8, height: 8, borderRadius: '50%', background: entry.color, flexShrink: 0 }} />
              <span style={{ fontSize: 'var(--text-size-body-sm)', color: 'var(--text-secondary)' }}>{entry.name}</span>
            </div>
            <span style={{ fontSize: 'var(--text-size-body-sm)', fontWeight: 'var(--font-weight-medium)', color: 'var(--text-primary)', fontFamily: 'var(--font-mono)' }}>
              {entry.value.toLocaleString()}
            </span>
          </div>
        ))}
      </div>
    </div>
  );
}

// ─── Deletion Queue ───────────────────────────────────────────────────────────

function DeletionQueue({ items, isLoading, isError, role }: {
  items: DeletionRequest[];
  isLoading: boolean;
  isError: boolean;
  role?: string;
}) {
  const [filter, setFilter] = useState<'All' | DeletionRequest['status']>('All');
  const [page, setPage] = useState(0);
  const PER_PAGE = 8;

  const filtered = filter === 'All' ? items : items.filter(r => r.status === filter);
  const pageItems = filtered.slice(page * PER_PAGE, (page + 1) * PER_PAGE);
  const pageCount = Math.ceil(filtered.length / PER_PAGE);

  const canProcess = role === 'management' || role === 'hr_ld';

  const FILTER_OPTIONS: Array<'All' | DeletionRequest['status']> = ['All', 'Pending', 'Processing', 'Completed'];

  return (
    <div>
      {/* Filter chips */}
      <div style={{ display: 'flex', gap: 'var(--spacing-2)', marginBottom: 'var(--spacing-4)' }}>
        {FILTER_OPTIONS.map(f => (
          <button
            key={f}
            onClick={() => { setFilter(f); setPage(0); }}
            style={{
              padding: '4px 12px',
              borderRadius: 'var(--radius-full)',
              border: '1px solid',
              borderColor: filter === f ? 'var(--border-accent)' : 'var(--border-default)',
              background: filter === f ? 'var(--surface-accent)' : 'transparent',
              color: filter === f ? 'var(--text-link)' : 'var(--text-secondary)',
              fontSize: 'var(--text-size-body-sm)',
              cursor: 'pointer',
              fontFamily: 'var(--font-sans)',
            }}
          >
            {f}
          </button>
        ))}
      </div>

      {isLoading ? (
        <SkeletonRows rows={5} />
      ) : isError ? (
        <ErrorState message="Failed to load deletion queue" />
      ) : filtered.length === 0 ? (
        <EmptyState message="No deletion requests" icon="check" />
      ) : (
        <>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 'var(--text-size-body-sm)' }}>
            <thead>
              <tr style={{ borderBottom: '1px solid var(--border-subtle)' }}>
                {['Request ID', 'Subject', 'Requested', 'Category', 'Status', 'SLA Due', 'Actions'].map(h => (
                  <th key={h} style={{ padding: '8px 12px', textAlign: 'left', color: 'var(--text-tertiary)', fontWeight: 'var(--font-weight-medium)', fontSize: 'var(--text-size-caption)', whiteSpace: 'nowrap' }}>
                    {h}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {pageItems.map(row => (
                <tr
                  key={row.id}
                  style={{
                    borderBottom: '1px solid var(--border-subtle)',
                    background: row.overdue ? 'var(--status-error-bg)' : 'transparent',
                    transition: 'background var(--transition-fast)',
                  }}
                  onMouseEnter={e => { if (!row.overdue) (e.currentTarget as HTMLElement).style.background = 'var(--surface-elevated)'; }}
                  onMouseLeave={e => { (e.currentTarget as HTMLElement).style.background = row.overdue ? 'var(--status-error-bg)' : 'transparent'; }}
                >
                  <td style={{ padding: '10px 12px', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
                    {row.id}
                  </td>
                  <td style={{ padding: '10px 12px', fontFamily: 'var(--font-mono)', color: 'var(--text-secondary)' }}>
                    {row.subject}
                  </td>
                  <td style={{ padding: '10px 12px', color: 'var(--text-secondary)' }}>{row.requested}</td>
                  <td style={{ padding: '10px 12px', color: 'var(--text-secondary)' }}>{row.category}</td>
                  <td style={{ padding: '10px 12px' }}>
                    <Chip variant={STATUS_CHIP_MAP[row.status]}>{row.status}</Chip>
                  </td>
                  <td style={{ padding: '10px 12px', color: row.overdue ? 'var(--status-error-text)' : 'var(--text-secondary)', fontWeight: row.overdue ? 'var(--font-weight-medium)' : 'var(--font-weight-normal)' }}>
                    {row.slaDue}
                    {row.overdue && <span style={{ marginLeft: 6, fontSize: 'var(--text-size-caption)' }}>⚠</span>}
                  </td>
                  <td style={{ padding: '10px 12px' }}>
                    <div style={{ display: 'flex', gap: 'var(--spacing-2)' }}>
                      {canProcess && row.status !== 'Completed' && (
                        <button style={{
                          padding: '3px 10px',
                          borderRadius: 'var(--radius-sm)',
                          border: '1px solid var(--border-accent)',
                          background: 'transparent',
                          color: 'var(--text-link)',
                          fontSize: 'var(--text-size-caption)',
                          cursor: 'pointer',
                          fontFamily: 'var(--font-sans)',
                        }}>
                          Process
                        </button>
                      )}
                      <button style={{
                        padding: '3px 10px',
                        borderRadius: 'var(--radius-sm)',
                        border: '1px solid var(--border-default)',
                        background: 'transparent',
                        color: 'var(--text-secondary)',
                        fontSize: 'var(--text-size-caption)',
                        cursor: 'pointer',
                        fontFamily: 'var(--font-sans)',
                      }}>
                        View
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          {/* Pagination */}
          {pageCount > 1 && (
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: 'var(--spacing-4)', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-body-sm)' }}>
              <span>{filtered.length} requests</span>
              <div style={{ display: 'flex', gap: 'var(--spacing-2)' }}>
                {Array.from({ length: pageCount }, (_, i) => (
                  <button
                    key={i}
                    onClick={() => setPage(i)}
                    style={{
                      width: 28, height: 28,
                      borderRadius: 'var(--radius-sm)',
                      border: '1px solid',
                      borderColor: page === i ? 'var(--border-accent)' : 'var(--border-default)',
                      background: page === i ? 'var(--surface-accent)' : 'transparent',
                      color: page === i ? 'var(--text-link)' : 'var(--text-secondary)',
                      cursor: 'pointer',
                      fontSize: 'var(--text-size-body-sm)',
                    }}
                  >
                    {i + 1}
                  </button>
                ))}
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}

// ─── Audit Log ────────────────────────────────────────────────────────────────

function AuditLog({ items, isLoading, isError }: {
  items: AuditEntry[];
  isLoading: boolean;
  isError: boolean;
}) {
  const [page, setPage] = useState(0);
  const PER_PAGE = 10;
  const pageItems = items.slice(page * PER_PAGE, (page + 1) * PER_PAGE);
  const pageCount = Math.ceil(items.length / PER_PAGE);

  if (isLoading) return <SkeletonRows rows={5} />;
  if (isError)   return <ErrorState message="Failed to load audit log" />;
  if (!items.length) return <EmptyState message="No audit events recorded" icon="data" />;

  return (
    <div>
      <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: 'var(--text-size-body-sm)' }}>
        <thead>
          <tr style={{ borderBottom: '1px solid var(--border-subtle)' }}>
            {['Timestamp', 'Actor', 'Action', 'Data Category', 'Subject', 'Source'].map(h => (
              <th key={h} style={{ padding: '8px 12px', textAlign: 'left', color: 'var(--text-tertiary)', fontWeight: 'var(--font-weight-medium)', fontSize: 'var(--text-size-caption)', whiteSpace: 'nowrap' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {pageItems.map((entry, i) => (
            <tr
              key={i}
              style={{ borderBottom: '1px solid var(--border-subtle)', transition: 'background var(--transition-fast)' }}
              onMouseEnter={e => { (e.currentTarget as HTMLElement).style.background = 'var(--surface-elevated)'; }}
              onMouseLeave={e => { (e.currentTarget as HTMLElement).style.background = 'transparent'; }}
            >
              <td style={{ padding: '10px 12px', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)', whiteSpace: 'nowrap' }}>
                {entry.timestamp}
              </td>
              <td style={{ padding: '10px 12px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)' }}>
                  <span style={{ color: 'var(--text-primary)', fontWeight: 'var(--font-weight-medium)' }}>{entry.actor}</span>
                  <span style={{
                    padding: '1px 6px',
                    borderRadius: 'var(--radius-full)',
                    background: 'var(--surface-elevated)',
                    color: 'var(--text-tertiary)',
                    fontSize: 'var(--text-size-caption)',
                    border: '1px solid var(--border-subtle)',
                  }}>{entry.actorRole}</span>
                </div>
              </td>
              <td style={{ padding: '10px 12px' }}>
                <span style={{
                  padding: '2px 8px',
                  borderRadius: 'var(--radius-sm)',
                  background: ACTION_COLORS[entry.action],
                  color: ACTION_TEXT[entry.action],
                  fontSize: 'var(--text-size-caption)',
                  fontWeight: 'var(--font-weight-medium)',
                  fontFamily: 'var(--font-mono)',
                }}>
                  {entry.action}
                </span>
              </td>
              <td style={{ padding: '10px 12px', color: 'var(--text-secondary)' }}>{entry.category}</td>
              <td style={{ padding: '10px 12px', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
                {entry.subject}
              </td>
              <td style={{ padding: '10px 12px', fontFamily: 'var(--font-mono)', fontSize: 'var(--text-size-caption)', color: 'var(--text-tertiary)' }}>
                {entry.source}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      {pageCount > 1 && (
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginTop: 'var(--spacing-4)', color: 'var(--text-tertiary)', fontSize: 'var(--text-size-body-sm)' }}>
          <span>{items.length} events</span>
          <div style={{ display: 'flex', gap: 'var(--spacing-2)' }}>
            {Array.from({ length: pageCount }, (_, i) => (
              <button
                key={i}
                onClick={() => setPage(i)}
                style={{
                  width: 28, height: 28,
                  borderRadius: 'var(--radius-sm)',
                  border: '1px solid',
                  borderColor: page === i ? 'var(--border-accent)' : 'var(--border-default)',
                  background: page === i ? 'var(--surface-accent)' : 'transparent',
                  color: page === i ? 'var(--text-link)' : 'var(--text-secondary)',
                  cursor: 'pointer',
                  fontSize: 'var(--text-size-body-sm)',
                }}
              >
                {i + 1}
              </button>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}

// ─── Main Component ───────────────────────────────────────────────────────────

export interface GdprManagementProps {
  apiBase?: string;
  role?:    string;
}

export function GdprManagement({ apiBase: _apiBase, role = 'management' }: GdprManagementProps) {
  const [isLoading, setIsLoading] = useState(true);
  const [retentionData, setRetentionData] = useState<RetentionPolicy[]>([]);
  const [consentData,   setConsentData]   = useState<ConsentSegment[]>([]);
  const [deletionItems, setDeletionItems] = useState<DeletionRequest[]>([]);
  const [auditItems,    setAuditItems]    = useState<AuditEntry[]>([]);

  useEffect(() => {
    const t = setTimeout(() => {
      setRetentionData(MOCK_RETENTION);
      setConsentData(MOCK_CONSENT);
      setDeletionItems(MOCK_DELETIONS);
      setAuditItems(MOCK_AUDIT);
      setIsLoading(false);
    }, 800);
    return () => clearTimeout(t);
  }, []);

  const totalSubjects   = consentData.reduce((s, d) => s + d.value, 0);
  const pendingCount    = deletionItems.filter(d => d.status === 'Pending').length;
  const activeConsents  = consentData.find(d => d.name === 'Active')?.value ?? 0;
  const activeConsentPc = totalSubjects > 0 ? ((activeConsents / totalSubjects) * 100).toFixed(1) : '—';

  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      {/* Topbar */}
      <div style={{
        height:       'var(--layout-topbar-height)',
        background:   'var(--surface-topbar)',
        borderBottom: '1px solid var(--border-subtle)',
        display:      'flex',
        alignItems:   'center',
        justifyContent: 'space-between',
        padding:      '0 var(--spacing-8)',
        flexShrink:   0,
      }}>
        <div>
          <h2 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
            GDPR Management
          </h2>
          <p style={{ margin: 0, fontSize: 'var(--text-size-body-sm)', color: 'var(--text-tertiary)', marginTop: 2 }}>
            Data protection compliance & audit trail
          </p>
        </div>
        <button style={{
          display: 'flex', alignItems: 'center', gap: 'var(--spacing-2)',
          padding: '8px 16px',
          borderRadius: 'var(--radius-md)',
          border: '1px solid var(--border-default)',
          background: 'transparent',
          color: 'var(--text-secondary)',
          fontSize: 'var(--text-size-body-sm)',
          cursor: 'pointer',
          fontFamily: 'var(--font-sans)',
        }}>
          <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>
          </svg>
          Export Report
        </button>
      </div>

      {/* Content */}
      <div style={{ flex: 1, overflowY: 'auto', padding: 'var(--spacing-8)' }}>

        {/* KPI Row */}
        <KpiRow>
          <KpiTile
            label="Data Subjects"
            value={isLoading ? '—' : totalSubjects.toLocaleString()}
            delta="+12 this month"
            trend="up"
            accent="blue"
            isLoading={isLoading}
          />
          <KpiTile
            label="Pending Deletions"
            value={isLoading ? '—' : String(pendingCount)}
            delta="−5 vs last month"
            trend="down"
            accent="amber"
            isLoading={isLoading}
            subtitle="SLA: 30 days"
          />
          <KpiTile
            label="Consents Active"
            value={isLoading ? '—' : `${activeConsentPc}%`}
            delta="+1.1pp"
            trend="up"
            accent="green"
            isLoading={isLoading}
          />
          <KpiTile
            label="Avg. Retention"
            value={isLoading ? '—' : '365 d'}
            delta="—"
            trend="neutral"
            accent="neutral"
            isLoading={isLoading}
            subtitle="Configured per category"
          />
        </KpiRow>

        {/* Primary / Secondary Row */}
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr minmax(0, 340px)',
          gap: 'var(--spacing-6)',
          marginBottom: 'var(--spacing-6)',
        }}>
          {/* Retention Policy Bar */}
          <Card>
            <CardHeader
              title="Data Retention by Category"
              subtitle="Configured retention periods in days"
            />
            {isLoading ? (
              <SkeletonChart height={220} />
            ) : (
              <ResponsiveContainer width="100%" height={220}>
                <BarChart data={retentionData} layout="vertical" margin={{ top: 0, right: 24, bottom: 0, left: 0 }}>
                  <XAxis type="number" domain={[0, 730]} tick={{ fill: 'var(--text-tertiary)', fontSize: 11 }} tickLine={false} axisLine={false} />
                  <YAxis dataKey="category" type="category" tick={{ fill: 'var(--text-secondary)', fontSize: 11 }} tickLine={false} axisLine={false} width={140} />
                  <Tooltip content={<RetentionTooltip />} />
                  <ReferenceLine x={90} stroke="var(--status-warning-text)" strokeDasharray="4 3" label={{ value: 'Min.', fill: 'var(--status-warning-text)', fontSize: 10, position: 'insideTopLeft' }} />
                  <Bar dataKey="days" fill="var(--chart-primary)" opacity={0.8} radius={[0, 4, 4, 0]} />
                </BarChart>
              </ResponsiveContainer>
            )}
          </Card>

          {/* Consent Donut */}
          <Card>
            <CardHeader title="Consent Status" subtitle="Distribution across all subjects" />
            <ConsentDonut data={consentData} isLoading={isLoading} isError={false} />
          </Card>
        </div>

        {/* Deletion Queue */}
        <Card style={{ marginBottom: 'var(--spacing-6)' }}>
          <CardHeader
            title="Deletion Request Queue"
            subtitle="GDPR Art. 17 — Right to Erasure"
            badge={pendingCount > 0 ? String(pendingCount + ' pending') : undefined}
          />
          <DeletionQueue items={deletionItems} isLoading={isLoading} isError={false} role={role} />
        </Card>

        {/* Audit Log */}
        <Card>
          <CardHeader
            title="Data Access Audit Log"
            subtitle="Immutable record of all data access events"
          />
          <AuditLog items={auditItems} isLoading={isLoading} isError={false} />
        </Card>

      </div>
    </div>
  );
}

export default GdprManagement;
