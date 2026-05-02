#!/bin/bash

# COA-Guard Demo Reset Script
# Use this right before your presentation to clear the cache so the professor can watch the terminal parse fresh PDFs!

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
PDFS_DIR="$PROJECT_ROOT/data/pdfs"

echo "[!] WARNING: This will delete all downloaded PDFs and AI JSON caches."
read -p "Are you sure you want to reset the demo data? (y/n) " -n 1 -r
echo ""

if [[ $REPLY =~ ^[Yy]$ ]]; then
    echo "[INFO] Wiping local PDF cache..."
    rm -rf "$PDFS_DIR"
    mkdir -p "$PDFS_DIR"
    echo "[SUCCESS] Data cleared! You are ready to run: ./scripts/run_nightly_pipeline.sh"
else
    echo "[INFO] Aborted."
fi
exit 0
