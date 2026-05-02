document.addEventListener('DOMContentLoaded', () => {
    const fetchBtn = document.getElementById('fetch-data-btn');
    const grid = document.getElementById('dashboard-grid');
    const spinner = document.getElementById('btn-spinner');
    const btnText = document.getElementById('btn-text');
    const lastUpdateEl = document.getElementById('last-update');

    fetchBtn.addEventListener('click', async () => {
        // Set loading state
        fetchBtn.disabled = true;
        spinner.style.display = 'inline-block';
        btnText.textContent = 'EXECUTING SCRIPT...';
        grid.innerHTML = ''; // clear current

        try {
            // Call the PHP API which in turn triggers Bash scripts
            const response = await fetch('/api.php');
            const result = await response.json();

            if (result.status === 'success') {
                lastUpdateEl.textContent = `[ sys.time: ${result.timestamp} ]`;
                renderCards(result.data);
            } else {
                throw new Error(result.message || 'Unknown error occurred.');
            }

        } catch (error) {
            console.error('Fetch Error:', error);
            grid.innerHTML = `
                <div class="empty-state">
                    <h3>ERR_PIPELINE_FAILURE</h3>
                    <p>${error.message}</p>
                    <p style="color: var(--accent-red); margin-top: 1rem;">> Check server logs or bash script executable permissions (chmod 755).</p>
                </div>
            `;
        } finally {
            // Restore button state
            fetchBtn.disabled = false;
            spinner.style.display = 'none';
            btnText.textContent = 'Execute AI Verification';
        }
    });

    function renderCards(data) {
        if (!data || data.length === 0) {
            grid.innerHTML = `
                <div class="empty-state">
                    <h3>AWAITING INITIALIZATION</h3>
                    <p>> Click the execute button to trigger bash ingestion and AI verification modules.</p>
                </div>
            `;
            return;
        }

        // drop non-flower items by scanning the title directly
        data = data.filter(item => {
            const title = (item.productName || '').toLowerCase();
            let cat = (item.verification?.product_category || 'Unknown').toLowerCase();

            // blocklist: kick out edibles, vapes, or things with mg dosages
            const isBlocked = /vape|cart|cartridge|disposable|pill|gummy|gummies|edible|balm|topical|tincture|syringe|\d+mg/i.test(title);
            if (isBlocked) return false;

            // fix ai hallucinations (it sometimes thinks prerolls are rosin)
            // also catch employee typos like 'keif'
            if (/3\.5|indoor|pk\b|preroll|pre-roll|blunt|flower|kief|keif/i.test(title)) {
                if (!item.verification) item.verification = {};
                item.verification.product_category = 'Flower';
                cat = 'flower';
            }

            // fallback: keep it if it looks like flower or concentrate
            return cat.includes('flower') || cat.includes('rosin') || cat.includes('concentrate') || cat.includes('extract') || title.includes('kief') || title.includes('3.5g');
        });

        // sort by category, then by highest terpenes
        data.sort((a, b) => {
            const catA = (a.verification?.product_category || 'Unknown').toLowerCase();
            const catB = (b.verification?.product_category || 'Unknown').toLowerCase();
            
            // group alphabetically
            if (catA !== catB) {
                return catA.localeCompare(catB);
            }
            
            // secondary sort: highest terps first
            const parseTerp = (str) => {
                if (!str || str === 'Unknown' || str === 'ERR') return -1;
                const match = str.match(/([0-9.]+)/);
                return match ? parseFloat(match[1]) : -1;
            };
            
            const terpA = parseTerp(a.verification?.total_terpenes);
            const terpB = parseTerp(b.verification?.total_terpenes);
            
            return terpB - terpA; // Descending order (Highest first)
        });

        grid.innerHTML = ''; // clear empty state
        
        // compute top-level trends
        let totalScanned = data.length;
        let failCount = 0;
        let totalTerps = 0;
        let terpCount = 0;

        data.forEach(item => {
            const v = item.verification || {};
            // track fails (mold, variance, etc)
            if (v.compliance_status === 'FAIL') failCount++;
            
            // extract terpene numbers for averages
            const terpMatch = (v.total_terpenes || '').match(/([0-9.]+)/);
            if (terpMatch) {
                totalTerps += parseFloat(terpMatch[1]);
                terpCount++;
            }
        });

        const failRate = totalScanned > 0 ? ((failCount / totalScanned) * 100).toFixed(1) : 0;
        const avgTerps = terpCount > 0 ? (totalTerps / terpCount).toFixed(2) : 0;

        const analyticsPanel = document.getElementById('analytics-panel');
        if (analyticsPanel) {
            if (totalScanned > 0) {
                analyticsPanel.style.display = 'flex';
                analyticsPanel.style.justifyContent = 'space-around';
                analyticsPanel.innerHTML = `
                    <div style="text-align: center;">
                        <div style="font-size: 0.8rem; color: #888; text-transform: uppercase;">Active Flower Products</div>
                        <div style="font-size: 1.8rem; color: #fff; font-weight: bold;">${totalScanned}</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.8rem; color: #888; text-transform: uppercase;">Compliance Failure Rate</div>
                        <div style="font-size: 1.8rem; color: ${failRate > 10 ? '#ff3333' : '#00ff41'}; font-weight: bold;">${failRate}%</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 0.8rem; color: #888; text-transform: uppercase;">Avg. Terpene Profile</div>
                        <div style="font-size: 1.8rem; color: #ff9e64; font-weight: bold;">${avgTerps}%</div>
                    </div>
                `;
            } else {
                analyticsPanel.style.display = 'none';
            }
        }
        // end trends
        
        // Remove the CSS grid styling from the main container so we can stack category sections 
        grid.style.display = 'block';

        let lastCategory = null;
        let currentSectionGrid = null;

        data.forEach(item => {
            const v = item.verification || {};
            const moldDetected = v.mold_detected === true || v.mold_detected === 'true';
            const isPass = v.compliance_status === "PASS";
            const statusText = v.compliance_status || "UNKNOWN";
            const statusClass = statusText === "PASS" ? "pass" : "fail";
            const moldClass = moldDetected ? "fail" : "pass";
            const moldText = moldDetected ? "DETECTED" : "CLEAR";
            const currentCat = v.product_category || 'Unknown';

            // If we encounter a new category (because data is sorted algebraically), create a new section header and sub-grid
            if (currentCat !== lastCategory) {
                const header = document.createElement('h2');
                header.style.color = '#fff';
                header.style.borderBottom = '1px solid #333';
                header.style.paddingBottom = '0.5rem';
                header.style.marginTop = lastCategory === null ? '0' : '3rem';
                header.style.marginBottom = '1.5rem';
                header.style.textTransform = 'uppercase';
                header.style.letterSpacing = '0.1em';
                header.innerText = `[ ${currentCat} ]`;
                grid.appendChild(header);

                // Create the CSS grid just for this specific category
                currentSectionGrid = document.createElement('div');
                currentSectionGrid.style.display = 'grid';
                currentSectionGrid.style.gridTemplateColumns = 'repeat(auto-fit, minmax(300px, 1fr))';
                currentSectionGrid.style.gap = '1.5rem';
                grid.appendChild(currentSectionGrid);

                lastCategory = currentCat;
            }

            const card = document.createElement('div');
            card.className = `card ${isPass ? 'status-pass' : 'status-fail'}`;

            // Parse expiration logic for the test date!
            const dateStr = v.date_tested || 'Unknown';
            let dateBadge = '';
            if (dateStr !== 'Unknown' && dateStr !== 'ERR') {
                const testDate = new Date(dateStr);
                // Flag as a warning if the COA is over 365 days old!
                const isWarning = (Date.now() - testDate.getTime()) > (365 * 24 * 60 * 60 * 1000);
                const dateClass = isWarning ? 'fail' : 'pass';
                dateBadge = `<span class="badge ${dateClass}">Tested: ${dateStr}</span>`;
            }

            card.innerHTML = `
                <div class="card-header">
                    <h3 class="card-title" title="${item.productName}" style="font-size: 1.1em;">${item.productName}</h3>
                    <div>
                        ${dateBadge}
                        <span class="badge ${statusClass}">${v.compliance_status}</span>
                    </div>
                </div>
                <div style="font-size: 0.8em; color: #888; margin-top: -10px; margin-bottom: 10px;">
                    Batch ID: ${v.batch_id || 'Unknown'}
                </div>
                <div class="card-body">
                    <div class="data-row">
                        <span class="label">Mold / CFU Yeast</span>
                        <span class="value ${moldClass}">${v.mold_measurement}</span>
                    </div>
                    <div class="data-row">
                        <span class="label">Label Potency (THC)</span>
                        <span class="value">${v.label_thc}</span>
                    </div>
                    <div class="data-row">
                        <span class="label">COA Potency (THC)</span>
                        <span class="value ${isPass ? 'pass' : 'fail'}" style="color: ${isPass ? '#00ff41' : '#ff3333'};">${v.coa_thc}</span>
                    </div>
                    <div class="data-row" style="margin-top: 1rem; border-top: 1px dashed var(--border-color); padding-top: 0.5rem;">
                        <span class="label" style="color: #79c0ff;">Tested Terpenes</span>
                        <span class="value" style="color: #ff9e64; font-weight: bold;">${v.total_terpenes} Total</span>
                    </div>
                    <div style="font-size: 0.85em; color: #aaa; text-align: right; margin-bottom: 0.5rem; display: flex; justify-content: flex-end;">
                         <span style="max-width: 80%;">${v.terpenes_profile}</span>
                    </div>
                </div>
                <div class="card-footer" style="padding: 1rem;">
                    <a href="${item.coaUrl}" target="_blank" class="coa-link">View Original COA PDF &rarr;</a>
                </div>
            `;
            currentSectionGrid.appendChild(card);
        });
    }

    // Initial Empty State Render
    renderCards([]);
});
