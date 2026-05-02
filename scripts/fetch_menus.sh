#!/bin/bash

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
RAW_DATA_DIR="$PROJECT_ROOT/data/raw_html"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
OUTPUT_FILE="$RAW_DATA_DIR/dispense_menu_${TIMESTAMP}.json"

# We reverse engineered the NextJS Dispense API to hit the raw database!
# This grabs the JSON completely bypassing the React HTML issues.
API_ENDPOINT="https://api.dispenseapp.com/v1/venues/cab191eae737f02f/products?limit=1000"
API_KEY="49dac8e0-7743-11e9-8e3f-a5601eb2e936"

echo "[INFO] Starting Automated COA-Guard API Data Collection..."
echo "[INFO] Fetching JSON Payload from Dispense API Endpoint..."

# Fetch the raw JSON database using the internal API key
curl -s "$API_ENDPOINT" -H "api-key: $API_KEY" > "$OUTPUT_FILE"

if [ $? -eq 0 ] && [ -s "$OUTPUT_FILE" ]; then
    echo "[SUCCESS] Downloaded JSON Database to: $OUTPUT_FILE"
    
    # Symlink the latest raw json so extraction script can find it easily
    ln -sf "$OUTPUT_FILE" "$RAW_DATA_DIR/latest_menu.json"
else
    echo "[ERROR] Failed to fetch data from API or file is empty." >&2
    exit 1
fi

echo "[INFO] API Ingestion phase complete."
exit 0
