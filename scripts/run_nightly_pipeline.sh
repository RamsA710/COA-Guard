#!/bin/bash

# COA-Guard Master Orchestration Pipeline
# This script is designed to be run as a nightly 'cron' job.

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"

echo "=========================================================="
echo "    [~] INITIALIZING COA-GUARD NIGHTLY PIPELINE [~]       "
echo "=========================================================="
echo ""

# Step 1: Ingest the latest raw database from the host
echo ">>> STEP 1: FETCHING LATEST DISPENSE MENUS..."
cd "$PROJECT_ROOT" || exit
bash ./scripts/fetch_menus.sh
if [ $? -ne 0 ]; then
    echo "[CRITICAL] Failed to fetch menus! Aborting pipeline."
    exit 1
fi
echo ""

# Step 2: Extract specific PDF links and download missing files
echo ">>> STEP 2: EXTRACTING NEW PDFs VIA AWK PIPELINE..."
bash ./scripts/extract_data.sh
if [ $? -ne 0 ]; then
    echo "[CRITICAL] Failed to extract PDF data! Aborting pipeline."
    exit 1
fi
echo ""

# Step 3: Run the AI parsing engine securely in the background
echo ">>> STEP 3: EXECUTING MULTI-MODAL OFFLINE DAEMON..."
php ./scripts/offline_engine.php
if [ $? -ne 0 ]; then
    echo "[CRITICAL] Offline Engine encountered a fatal error!"
    exit 1
fi
echo ""

echo "=========================================================="
echo "      [~] NIGHTLY PIPELINE EXECUTED SUCCESSFULLY [~]      "
echo "=========================================================="
exit 0
