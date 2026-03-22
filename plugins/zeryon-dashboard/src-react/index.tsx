import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App';

declare global {
  interface Window {
    ZERYON_CONFIG: {
      nonce: string;
      apiBase: string;
      userId: number;
      capabilities: Record<string, boolean>;
    };
  }
}

const container = document.getElementById('zeryon-dashboard-root');
if (container) {
  const root = createRoot(container);
  root.render(<App />);
}
