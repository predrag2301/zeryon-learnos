/**
 * ZERYON — Root App Component
 * PREGA/ZERYON UI Architect v1
 *
 * Entry point. Injects CSS tokens, mounts AppShell, routes all screens.
 * WordPress integration: config injected via wp_localize_script (ZERYON_CONFIG).
 */

import React, { useState } from 'react';
import { AppShell, AppUser, Screen } from './components/AppShell';
import { ExecutiveDashboard }        from './components/ExecutiveDashboard';
import { TrainingAnalytics }         from './components/TrainingAnalytics';
import { RoiDetail }                 from './components/RoiDetail';
import { TeamLeadView }              from './components/TeamLeadView';
import { GdprManagement }           from './components/GdprManagement';
import { CohortAnalysis }           from './components/CohortAnalysis';

// ─── Placeholder for unimplemented screens ────────────────────────────────────

function PlaceholderScreen({ title, specFile }: { title: string; specFile?: string }) {
  return (
    <div style={{ display: 'flex', flexDirection: 'column', flex: 1 }}>
      <div style={{
        height: 'var(--layout-topbar-height)',
        background: 'var(--surface-topbar)',
        borderBottom: '1px solid var(--border-subtle)',
        display: 'flex',
        alignItems: 'center',
        padding: '0 var(--spacing-8)',
      }}>
        <h2 style={{ margin: 0, fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-primary)' }}>
          {title}
        </h2>
      </div>
      <div style={{
        flex: 1,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        flexDirection: 'column',
        gap: 'var(--spacing-4)',
      }}>
        <div style={{
          width: 56,
          height: 56,
          borderRadius: 'var(--radius-xl)',
          background: 'var(--surface-elevated)',
          border: '1px solid var(--border-default)',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
        }}>
          <svg width={24} height={24} viewBox="0 0 24 24" fill="none" stroke="var(--text-tertiary)" strokeWidth="1.5" strokeLinecap="round">
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <path d="M3 9h18M9 21V9" />
          </svg>
        </div>
        <div style={{ textAlign: 'center' }}>
          <div style={{ fontSize: 'var(--text-size-h3)', fontWeight: 'var(--font-weight-semibold)', color: 'var(--text-secondary)', marginBottom: 'var(--spacing-2)' }}>
            {title}
          </div>
          <div style={{ fontSize: 'var(--text-size-body-sm)', color: 'var(--text-tertiary)' }}>
            Screen implementation pending
          </div>
        </div>
        {specFile && (
          <div style={{
            padding: 'var(--spacing-2) var(--spacing-4)',
            background: 'var(--status-info-bg)',
            border: '1px solid var(--border-default)',
            borderRadius: 'var(--radius-full)',
            fontSize: 'var(--text-size-caption)',
            color: 'var(--text-link)',
            fontFamily: 'var(--font-mono)',
          }}>
            ui/specs/{specFile}
          </div>
        )}
      </div>
    </div>
  );
}

// ─── Screen Router ────────────────────────────────────────────────────────────

interface RouterState {
  screen:     Screen;
  roiTrainingId?: string;
}

function renderScreen(
  state:    RouterState,
  apiBase:  string,
  role:     string,
  navigate: (s: Partial<RouterState>) => void,
) {
  switch (state.screen) {
    case 'overview':
      return <ExecutiveDashboard apiBase={apiBase} />;

    case 'training':
      return (
        <TrainingAnalytics
          apiBase={apiBase}
          onViewRoi={(id) => navigate({ screen: 'roi', roiTrainingId: id })}
        />
      );

    case 'roi':
      return (
        <RoiDetail
          apiBase={apiBase}
          trainingId={state.roiTrainingId}
          onBack={() => navigate({ screen: 'training' })}
        />
      );

    case 'teams':
      return <TeamLeadView apiBase={apiBase} />;

    case 'cohorts':
      return <CohortAnalysis apiBase={apiBase} role={role} />;

    case 'gdpr':
      return <GdprManagement apiBase={apiBase} role={role} />;

    case 'reports':
      return (
        <PlaceholderScreen
          title="Reports"
          specFile="reports-spec.md (pending)"
        />
      );

    case 'settings':
      return (
        <PlaceholderScreen
          title="Settings"
          specFile="settings-spec.md (pending)"
        />
      );

    default:
      return <PlaceholderScreen title="Not Found" />;
  }
}

// ─── App ──────────────────────────────────────────────────────────────────────

export interface ZeryonAppProps {
  /**
   * Injected by wp_localize_script in zeryon-dashboard.php:
   * wp_localize_script('zeryon-dashboard', 'ZERYON_CONFIG', [...])
   */
  config?: {
    apiBase:     string;
    nonce:       string;
    user:        AppUser;
    initScreen?: Screen;
  };
}

const DEFAULT_USER: AppUser = {
  name:     'Demo User',
  role:     'management',
  initials: 'DU',
};

export function ZeryonApp({ config }: ZeryonAppProps) {
  const user       = config?.user    ?? DEFAULT_USER;
  const apiBase    = config?.apiBase ?? '/wp-json/zeryon/v1';
  const initScreen = config?.initScreen ?? 'overview';

  const [routerState, setRouterState] = useState<RouterState>({ screen: initScreen });

  const navigate = (partial: Partial<RouterState>) => {
    setRouterState((prev) => ({ ...prev, ...partial }));
  };

  const activeScreen = routerState.screen;

  return (
    <AppShell
      activeScreen={activeScreen}
      onNavigate={(screen) => navigate({ screen })}
      user={user}
    >
      {renderScreen(routerState, apiBase, user.role, navigate)}
    </AppShell>
  );
}

export default ZeryonApp;
