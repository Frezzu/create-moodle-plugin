#!/bin/bash
set -euo pipefail

# Configuration
MOODLE_DIR=".moodle"

echo "🚀 Setting up Moodle local environment..."

# 1. Check if .moodle exists
if [ ! -d "$MOODLE_DIR" ]; then
    echo "❌ Error: $MOODLE_DIR directory not found. Please run 'composer install' first." >&2
    exit 1
fi

# 2. Extract plugin path from composer.json
PLUGIN_PATH=$(php -r "
    \$composer = json_decode(file_get_contents('composer.json'), true);
    echo \$composer['extra']['plugin-path'] ?? '';
")

if [ -z "$PLUGIN_PATH" ]; then
    echo "❌ Error: Could not find plugin-path in composer.json extra field." >&2
    exit 1
fi

echo "📦 Plugin path: $PLUGIN_PATH"

# 3. Derive moodle-docker path and copy config template
echo "⚙️  Configuring Moodle config.php..."
MOODLE_DOCKER_BIN=$(which moodle-docker-compose)
if [ -z "$MOODLE_DOCKER_BIN" ]; then
    echo "❌ Error: moodle-docker-compose not found in PATH." >&2
    exit 1
fi

MOODLE_DOCKER_ROOT=$(dirname "$(dirname "$MOODLE_DOCKER_BIN")")
CONFIG_TEMPLATE="${MOODLE_DOCKER_ROOT}/config.docker-template.php"

if [ ! -f "$CONFIG_TEMPLATE" ]; then
    echo "❌ Error: Could not find config template at $CONFIG_TEMPLATE" >&2
    exit 1
fi

cp "$CONFIG_TEMPLATE" "${MOODLE_DIR}/config.php"
echo "✅ Copied $CONFIG_TEMPLATE to ${MOODLE_DIR}/config.php"

# 4. Create docker-compose.local.yml inside bin/
echo "📝 Generating bin/docker-compose.local.yml..."
cat <<EOF > "bin/docker-compose.local.yml"
services:
  webserver:
    volumes:
      - "\${MOODLE_DOCKER_WWWROOT}/..:/var/www/html/${PLUGIN_PATH}:cached"
      - /var/www/html/${PLUGIN_PATH}/${MOODLE_DIR}
  adminer:
    image: adminer:latest
    ports:
      - 8082:8080
    depends_on:
      - "db"
EOF

echo "✅ Setup complete!"
echo "Next steps:"
echo "1. Run 'composer compose-up' to start containers with Moodle."
echo "2. Run 'composer db-init' if this is a fresh installation."
