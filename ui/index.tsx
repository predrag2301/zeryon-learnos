/**
 * ZERYON Dashboard — Entry Point
 *
 * Reads ZERYON_CONFIG injected by wp_localize_script, mounts React app.
 * If no config found, mounts in demo mode (for local dev / preview).
 */

import React from 'react';
import { createRoot } from 'react-dom/client';
import { ZeryonApp } from './ZeryonApp';

// Import token CSS — bundled by Vite into dashboard.css
import './tokens/zeryon-tokens.css';

// ─── WordPress config interface ───────────────────────────────────────────────
declare global {
  interface Window {
    ZERYON_CONFIG?: {
      apiBase:     string;
      nonce:       string;
      user: {
        name:      string;
        role:      'management' | 'team_lead' | 'hr_ld' | 'analyst';
        initials:  string;
        teamName?: string;
      };
      initScreen?: string;
    };
  }
}

// ─── Mount ────────────────────────────────────────────────────────────────────

function mountApp(): void {
  const container = document.getElementById('zeryon-dashboard-root');

  if (!container) {
    console.error('[ZERYON] Mount target #zeryon-dashboard-root not found.');
    return;
  }

  const wpConfig = window.ZERYON_CONFIG;

  const root = createRoot(container);
  root.render(
    <React.StrictMode>
      <ZeryonApp config={wpConfig as any} />
    </React.StrictMode>
  );
}

// Mount immediately or wait for DOM
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mountApp);
} else {
  mountApp();
}
