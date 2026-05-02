#!/bin/bash

# Configuration
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
RAW_DATA_DIR="$PROJECT_ROOT/data/raw_html"
LATEST_JSON="$RAW_DATA_DIR/latest_menu.json"
PDFS_DIR="$PROJECT_ROOT/data/pdfs"

echo "[INFO] Starting Automated JSON Pipeline & Download Pipeline"

if [ ! -f "$LATEST_JSON" ]; then
    echo "[ERROR] Seed JSON file $LATEST_JSON not found. Run fetch_menus.sh first." >&2
    exit 1
fi

# Ensure output directory exists
mkdir -p "$PDFS_DIR"



echo "[INFO] Parsing RAW Database JSON using Awk/Grep..."

# The parsing pipeline using a strict pure AWK loop over JSON strings:
awk -F'"' '{for(i=1;i<=NF;i++) if($i ~ /^https:\/\/app\.alleaves\.com.*\.pdf$/) print $i}' "$LATEST_JSON" | sort -u | head -n 35 | while read -r url; do
    
    filename=$(basename "$url")
    target_path="$PDFS_DIR/$filename"
    
    echo " -> Processing URL: $url"
    
    # Only download if we don't already have it
    if [ ! -f "$target_path" ]; then
        curl -L -s "$url" -o "$target_path"
        if [ $? -eq 0 ]; then
            echo "    [SUCCESS] Saved COA to $target_path"
        else
            echo "    [ERROR] Failed to fetch $url"
        fi
    else
        echo "    [SKIP] Already exists: $filename"
    fi
done

echo "[SUCCESS] PDF Extraction Pipeline complete using API payload."
exit 0
