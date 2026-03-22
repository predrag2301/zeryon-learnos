#!/bin/bash
# ─────────────────────────────────────────────────────────────────────────────
# ZERYON — Local Deployment Script
# Usage: ./deploy-local.sh /path/to/your/wordpress
#
# Example (MAMP):   ./deploy-local.sh /Applications/MAMP/htdocs/wordpress
# Example (XAMPP):  ./deploy-local.sh /Applications/XAMPP/xamppfiles/htdocs/wordpress
# Example (Valet):  ./deploy-local.sh ~/Sites/wordpress
# ─────────────────────────────────────────────────────────────────────────────

set -e

WP_PATH="${1}"
PLUGINS_SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
UI_SRC="$(dirname "$PLUGINS_SRC")/ui"

if [ -z "$WP_PATH" ]; then
  echo "❌  Usage: $0 /path/to/wordpress"
  echo "   Example: $0 /Applications/MAMP/htdocs/wordpress"
  exit 1
fi

if [ ! -d "$WP_PATH/wp-content/plugins" ]; then
  echo "❌  Not a WordPress installation: $WP_PATH"
  echo "   Expected: $WP_PATH/wp-content/plugins"
  exit 1
fi

WP_PLUGINS="$WP_PATH/wp-content/plugins"

echo "──────────────────────────────────────────────────"
echo "  ZERYON Local Deploy"
echo "  Target: $WP_PLUGINS"
echo "──────────────────────────────────────────────────"

# Step 1 — Build React UI
echo ""
echo "▶ Step 1/3 — Building React UI..."
cd "$UI_SRC"
if [ ! -d "node_modules" ]; then
  echo "  Installing npm dependencies..."
  npm install --silent
fi
npx vite build 2>&1 | grep -E "built|error|warning|dist/" || true
echo "  ✓ React bundle built → plugins/zeryon-dashboard/dist/"

# Step 2 — Copy all plugins
echo ""
echo "▶ Step 2/3 — Copying plugins..."

PLUGINS=(
  "zeryon-core"
  "zeryon-data-store"
  "zeryon-event-store"
  "zeryon-bridge-learndash"
  "zeryon-ingestion"
  "zeryon-job-runner"
  "zeryon-kpi-engine"
  "zeryon-roi-engine"
  "zeryon-cohort-engine"
  "zeryon-rest-api"
  "zeryon-gdpr"
  "zeryon-dashboard"
)

for plugin in "${PLUGINS[@]}"; do
  src="$PLUGINS_SRC/$plugin"
  dst="$WP_PLUGINS/$plugin"
  if [ -d "$src" ]; then
    rm -rf "$dst"
    cp -r "$src" "$dst"
    echo "  ✓ $plugin"
  else
    echo "  ✗ MISSING: $src"
  fi
done

# Step 3 — Copy activator helper
echo ""
echo "▶ Step 3/3 — Copying activator..."
cp "$PLUGINS_SRC/zeryon-activator.php" "$WP_PLUGINS/zeryon-activator.php"
echo "  ✓ zeryon-activator.php"

echo ""
echo "──────────────────────────────────────────────────"
echo "  ✅  Deploy complete!"
echo ""
echo "  Next steps in WordPress Admin:"
echo "  1. Plugins → Activate in this order:"
echo "     1. ZERYON Core"
echo "     2. ZERYON Data Store"
echo "     3. ZERYON Event Store"
echo "     4. ZERYON Bridge: LearnDash"
echo "     5. ZERYON Ingestion"
echo "     6. ZERYON Job Runner"
echo "     7. ZERYON KPI Engine"
echo "     8. ZERYON ROI Engine"
echo "     9. ZERYON Cohort Engine"
echo "    10. ZERYON REST API"
echo "    11. ZERYON GDPR"
echo "    12. ZERYON Dashboard"
echo ""
echo "  2. Assign user roles (see DEPLOYMENT-GUIDE.md)"
echo "  3. Visit Admin → ZERYON"
echo "──────────────────────────────────────────────────"
