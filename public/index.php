<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>COA-Guard Terminal</title>
    <!-- Removed Google Fonts entirely to stick to strict Monospace/Terminal vibe -->
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>COA-Guard</h1>
                <p>> executing cannabis compliance engine pipeline...</p>
                <div class="legend" style="margin-top: 10px; margin-bottom: 5px; font-size: 0.85rem; color: #aaa; background: rgba(0,0,0,0.3); padding: 5px 10px; border-left: 2px solid #555; display: inline-block;">
                    <span style="color: #00ff41;">[ GREEN DATE ]</span>: Valid Test (Last 12 Months) &nbsp;&nbsp;|&nbsp;&nbsp; 
                    <span style="color: #ff3333;">[ RED DATE ]</span>: Expired Test (> 1 Year Old)
                </div>
                <p id="last-update" style="font-size: 0.85rem; color: #555;">[ sys.time: awaiting input ]</p>
            </div>
            <button class="btn" id="fetch-data-btn">
                <span id="btn-text">Execute AI Verification</span>
                <div class="loader" id="btn-spinner"></div>
            </button>
        </header>

        <main>
            <div id="analytics-panel" style="display: none; margin-bottom: 2rem; padding: 1rem 2rem; background: rgba(0, 255, 65, 0.05); border: 1px solid rgba(0, 255, 65, 0.3); border-radius: 5px; font-family: monospace;">
                <!-- Analytics injected by JS -->
            </div>
            
            <div class="dashboard-grid" id="dashboard-grid">
                <!-- Cards will be dynamically injected here by dashboard.js -->
            </div>
        </main>
    </div>

    <script src="js/dashboard.js?v=<?php echo time(); ?>"></script>
</body>
</html>
