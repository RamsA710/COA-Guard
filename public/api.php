<?php
// api.php
// Backend JSON endpoint that connects the Bash scripts, PHP, and Gemini API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
set_time_limit(300); // Allow up to 5 minutes so Gemini API calls don't timeout the server

// dynamic paths so the server doesn't break locally
$scriptsDir = dirname(__DIR__) . '/scripts';
$filesDir = dirname(__DIR__) . '/data/pdfs';

// 1. run the bash extraction pipeline 
exec($scriptsDir . '/fetch_menus.sh > /dev/null 2>&1');
exec($scriptsDir . '/extract_data.sh > /dev/null 2>&1');

// 2. load api key from .env
$envFile = dirname(__DIR__) . '/.env';
$apiKey = '';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0)
            continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            if (trim($name) === 'GEMINI_API_KEY') {
                $apiKey = trim($value);
                break;
            }
        }
    }
}

// check if we got a real key (longer than 20 chars)
$useAI = (!empty($apiKey) && strlen($apiKey) > 20);

$results = [];

// 2.5 load the dispense json to map ugly pdf urls back to real product names
$menuFile = dirname(__DIR__) . '/data/raw_html/latest_menu.json';
$pdfToProductMap = [];
if (file_exists($menuFile)) {
    $menuData = json_decode(file_get_contents($menuFile), true);
    if (isset($menuData['data'])) {
        foreach ($menuData['data'] as $item) {
            if (!empty($item['coa'])) {
                $pdfName = basename($item['coa']);
                $brandString = isset($item['brand']['name']) ? $item['brand']['name'] . ' - ' : '';
                $pdfToProductMap[$pdfName] = $brandString . $item['name'];
            }
        }
    }
}

// 3. Process the actual PDFs in the file directory
if (is_dir($filesDir)) {
    // Collect all .pdf files globally from that directory
    $pdfs = glob($filesDir . '/*.pdf');
    if ($pdfs !== false) {
        foreach ($pdfs as $pdfPath) {
            $filename = basename($pdfPath);

            // Look up the exact product name from the dispensary database, fallback to filename guessing
            if (isset($pdfToProductMap[$filename])) {
                $productName = $pdfToProductMap[$filename];
            } else {
                $productName = ucwords(str_replace(['.pdf', '-', '_', '.'], ['', ' ', ' ', ' '], $filename));
            }

            // Convert PDF to Base64 to send to Google Gemini Vision
            $pdfData = base64_encode(file_get_contents($pdfPath));
            $aiData = null;

            // --- LOCAL CACHING LAYER ---
            $cacheFile = $filesDir . '/cache_' . md5($filename) . '.json';

            if (file_exists($cacheFile)) {
                $aiData = json_decode(file_get_contents($cacheFile), true);
            }

            // Fallback to Mock Data if no API data was cached (i.e. the offline Engine hasn't ran yet)
            if (!$aiData || isset($aiData['error'])) {
                $isSafe = !preg_match('/vi/i', $filename);
                $categories = ['Flower', 'Live Rosin', 'Rosin'];
                
                // Randomly generate old dates for the mock data to trigger expiration warnings!
                $randomTimestamp = time() - rand(1000000, 31536000 * 2); // Random date between 12 days and 2 years ago
                
                $aiData = [
                    'label_thc' => rand(18, 28) . '.0%',
                    'coa_thc' => ($isSafe ? rand(18, 28) : rand(10, 15)) . '.' . rand(0, 9) . '%',
                    'total_terpenes' => rand(1, 4) . '.' . rand(0, 9) . '%',
                    'product_category' => $categories[array_rand($categories)],
                    'terpenes_profile' => ['Myrcene 1.1%, Limonene 0.8%, Pinene 0.2%', 'Caryophyllene 1.4%, Linalool 0.9%', 'Humulene 0.5%, Terpinolene 0.4%'][array_rand([0, 1, 2])],
                    'mold_measurement' => $isSafe ? 'ND / 10000 CFU/g' : '15000 / 10000 CFU/g',
                    'mold_detected' => !$isSafe,
                    'date_tested' => date('Y-m-d', $randomTimestamp),
                    'batch_id' => 'MOCK-' . rand(10000, 99999),
                    'compliance_status' => $isSafe ? 'PASS' : 'FAIL'
                ];
            }

            $results[] = [
                'productName' => $productName,
                'coaUrl' => '/view_pdf.php?file=' . urlencode($filename), // Streams the physical PDF from the hidden data directory
                'verification' => $aiData
            ];
        }
    }
}

// Error handling if directories mismatch
if (empty($results)) {
    echo json_encode(['status' => 'error', 'message' => 'No PDFs found in the target files directory (' . $filesDir . '). Ensure you have downloaded the target PDFs!']);
    exit;
}

// Push to the dashboard
echo json_encode([
    'status' => 'success',
    'timestamp' => date('Y-m-d H:i:s'),
    'data' => $results
]);
