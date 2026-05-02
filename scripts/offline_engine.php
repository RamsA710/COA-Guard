<?php

// Configuration
$projectRoot = dirname(__DIR__);
$pdfDir = $projectRoot . '/data/pdfs';
$envFile = $projectRoot . '/.env';

echo "\n[INFO] Starting COA-Guard Offline Background Worker...\n";

// Load Environment API Key safely
$apiKey = '';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, 'GEMINI_API_KEY=') === 0) {
            $apiKey = trim(explode('=', $line, 2)[1]);
            break;
        }
    }
}

if (empty($apiKey)) {
    echo "[ERROR] API Key missing from $envFile. Exiting...\n";
    exit(1);
}

// bail if pdf directory is missing
if (!is_dir($pdfDir)) {
    echo "[ERROR] No PDF directory found at $pdfDir. Exiting...\n";
    exit(1);
}

// Find all PDFs
$pdfs = glob($pdfDir . '/*.pdf');
if (empty($pdfs)) {
    echo "[INFO] No PDFs found to process. Exiting...\n";
    exit(0);
}

// count how many we have to do
$total = count($pdfs);
echo "[INFO] Found $total PDFs to cross-reference with local cache.\n";

$processedCount = 0;
// loop through all pdfs
foreach ($pdfs as $index => $pdfPath) {
    $filename = basename($pdfPath);
    $cacheFile = $pdfDir . '/cache_' . md5($filename) . '.json';

    echo "[" . ($index+1) . "/$total] Checking: $filename ... ";

    if (file_exists($cacheFile)) {
        echo "[SKIP] ALREADY PARSED.\n";
        continue;
    }

    echo "\n    -> [MISS] No cache found. Commencing AI Extraction sequence...\n";
    
    // convert pdf to base64 for the api
    $pdfData = base64_encode(file_get_contents($pdfPath));

    // prompt to force exact json schema
    $promptText = "You are a specialized Cannabis Compliance Data Extractor. " .
                  "Read the attached Certificate of Analysis (COA) PDF. Not all COAs look the same. " .
                  "Test results might be labeled 'Total THC', 'Max THC', 'Delta-9 THC', or just 'THC'. " .
                  "If you cannot find the actual product's Label Potency, output 'Unknown (Check Packaging)'. " .
                  "Summarize the terpene profile down to extreme brevity INCLUDING their exact tested percentages (e.g., 'Myrcene 1.2%, Limonene 0.8%') even if it's a huge table. " .
                  "Extract the following exact fields returning ONLY a valid compiled JSON string (do not use markdown codeblocks).\n\n" .
                  "{\n" .
                  "  \"label_thc\": \"numeric percentage (e.g. 25.4%) or 'Unknown (Check Packaging)'\",\n" .
                  "  \"coa_thc\": \"numeric percentage (e.g. 24.1%)\",\n" .
                  "  \"total_terpenes\": \"numeric percentage (e.g. 2.45%) or 'Unknown'\",\n" .
                  "  \"terpenes_profile\": \"Comma separated string of top 3 terpenes AND their percentages (or Unknown)\",\n" .
                  "  \"product_category\": \"Extract exact product type (e.g., 'Flower', 'Live Resin', 'Rosin') based on Matrix/Sample name\",\n" .
                  "  \"mold_measurement\": \"String with exact amount vs limit (e.g. '150 CFU/g / 10000 CFU/g') or 'ND / Limit'\",\n" .
                  "  \"mold_detected\": true or false,\n" .
                  "  \"date_tested\": \"Extract the final test date, 'Sampled' date, or issue date. Convert to YYYY-MM-DD format (or 'Unknown')\",\n" .
                  "  \"batch_id\": \"Extract the exact Batch#, Lot Number, or Sample ID (or 'Unknown')\",\n" .
                  "  \"compliance_status\": \"PASS\" or \"FAIL\" (Fail if mold is detected or THC variance > 10%)\n" .
                  "}";

    $postFields = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $promptText],
                    [
                        "inlineData" => [
                            "mimeType" => "application/pdf",
                            "data" => $pdfData
                        ]
                    ]
                ]
            ]
        ]
    ];

    // send the request
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite-preview:generateContent?key=" . $apiKey);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postFields));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpCode === 200 && !curl_errno($ch)) {
        $json = json_decode($response, true);
        if (isset($json['candidates'][0]['content']['parts'][0]['text'])) {
            $rawText = $json['candidates'][0]['content']['parts'][0]['text'];
            $rawText = str_replace(['```json', '```'], '', $rawText);
            $parsed = json_decode(trim($rawText), true);
            
            if ($parsed && isset($parsed['compliance_status'])) {
                file_put_contents($cacheFile, json_encode($parsed));
                echo "    [SUCCESS] JSON successfully parsed. Saved to local cache.\n";
                $processedCount++;
            } else {
                echo "    [FAIL] AI returned invalid JSON schema.\n";
            }
        }
    } else {
         echo "    [ERROR] HTTP $httpCode. Encountered API error or Rate Limiting. Aborting loop to protect key.\n";
         break;
    }
    // throttle to avoid google's 15 rpm rate limit ban
    echo "    [THROTTLE] sleep(4) seconds to evade Google burst-rate limit API blocks...\n\n";
    sleep(4);
}

echo "\n[INFO] Script Complete. Successfully processed $processedCount new files.\n";

?>
