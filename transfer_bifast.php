<?php
date_default_timezone_set("Asia/Jakarta");
include 'config.php';
$baseUrl      = "https://open-api.nobubank.com/v1.3/transfer-interbank/";

// Include SQLite DB
include 'db.php';
$baseUrl      = "https://open-api.nobubank.com/v1.3/transfer-interbank/";

// ambil token
$tokenData = json_decode(file_get_contents($tokenFile), true);

function is_token_expired($tokenData) {
    if (!isset($tokenData['fetchedAt']) || !isset($tokenData['expiresIn'])) return true;
    $fetchedAt = strtotime($tokenData['fetchedAt']);
    $expiresIn = (int)$tokenData['expiresIn'];
    return (time() - $fetchedAt) >= ($expiresIn - 60); // refresh 1 min before expiry
}

if (!$tokenData || !isset($tokenData['accessToken']) || is_token_expired($tokenData)) {
    log_message('info', 'Refreshing access token...');
    exec('php get_token.php', $output, $resultCode);
    $tokenData = json_decode(file_get_contents($tokenFile), true);
    if (!$tokenData || !isset($tokenData['accessToken'])) {
        die("Access Token tidak ditemukan, gagal refresh token.\n");
    }
    log_message('info', 'Token refreshed.');
}
$accessToken = $tokenData['accessToken'];

// Parameter via URL
$partnerReferenceNo   = $_GET['ref'] ?? ("CRM" . time());
$beneficiaryBankCode  = $_GET['bank'] ?? "";
$beneficiaryAccountNo = $_GET['account'] ?? "";
$beneficiaryName      = $_GET['name'] ?? "";
$amountValue          = $_GET['amount'] ?? "";
$currency             = $_GET['currency'] ?? "IDR";
$sourceAccountNo      = $_GET['sourceAccountBankNo'] ?? "ini akun bank sumber";
$sourceBankId         = $_GET['sourceBankId'] ?? "LFIBIDJ1";
$trxid                = $_GET['trxid'] ?? "";

//Data Request
$timestamp   = date("Y-m-d\TH:i:sP");
$externalId  = $trxid;

$body = [
    "partnerReferenceNo" => $partnerReferenceNo,
    "amount" => [
        "value" => $amountValue,
        "currency" => $currency
    ],
    "beneficiaryAccountName" => $beneficiaryName,
    "beneficiaryAccountNo"   => $beneficiaryAccountNo,
    "beneficiaryBankCode"    => $beneficiaryBankCode,
    "currency"               => $currency,
    "sourceAccountNo"        => $sourceAccountNo,
    "transactionDate"        => $timestamp,
    "feeType"                => "OUR",
    "additionalInfo" => [
        "sourceAccountBankId"   => $sourceBankId,
        "notes"                 => "TRANSFER BI FAST",
        "beneficiaryAccountType"=> "SVGS",
        "senderInfo" => [
            "senderName"           => "CRM PAYMENT",
            "senderIdentityType"   => "KTP",
            "senderIdentityNumber" => "123456789012345",
            "senderCountry"        => "ID",
            "senderProvinceCode"   => "12",
            "senderCityCode"       => "3205",
            "senderAddress"        => "Jl. Jeruk No. 6",
            "senderJob"            => "14",
            "senderPlaceOfBirth"   => "Jakarta",
            "senderDateOfBirth"    => "2000-02-23"
        ]
    ]
];

$bodyJson   = json_encode($body, JSON_UNESCAPED_SLASHES);
$hashBody   = strtolower(hash("sha256", $bodyJson)); // pakai persis JSON yang dikirim
$stringToSign = "POST:/v1.3/transfer-interbank/:$accessToken:$hashBody:$timestamp";
$signatureBase64 = base64_encode(hash_hmac("sha512", $stringToSign, $clientSecret, true));

$headers = [
    "Content-Type: application/json",
    "Authorization: Bearer $accessToken",
    "X-TIMESTAMP: $timestamp",
    "X-EXTERNAL-ID: $externalId",
    "X-PARTNER-ID: $partnerId",
    "X-SIGNATURE: $signatureBase64",
    "X-IP-ADDRESS: 36.88.191.99",
    "X-LATITUDE: -6.1617169",
    "X-LONGITUDE: 106.6643946"
];

// kirim request
$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyJson);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_CAINFO, __DIR__ . "/cacert.pem");
curl_setopt($ch, CURLINFO_HEADER_OUT, true);
$response = curl_exec($ch);
$requestHeaders = curl_getinfo($ch, CURLINFO_HEADER_OUT);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErrNo = curl_errno($ch);
$curlErrMsg = $curlErrNo ? curl_error($ch) : null;
curl_close($ch);

// Log request and response to SQLite
try {
    $stmt = $db->prepare('INSERT INTO requests (endpoint, request_body, response_body, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $baseUrl,
        $bodyJson,
        $response,
        date('Y-m-d H:i:s')
    ]);
    log_message('request', 'Request sent to ' . $baseUrl . ' with body: ' . $bodyJson);
    log_message('response', 'Response: ' . $response);
    if ($curlErrNo) {
        log_message('error', $curlErrMsg);
    }
} catch (Exception $e) {
    log_message('error', $e->getMessage());
}

// decode response if possible
$decodedResponse = json_decode($response, true);

//Prepare log entry
$logEntry = [
    "loggedAt"        => date("Y-m-d H:i:s"),
    "trxid"           => $trxid,
    "externalId"      => $externalId,
    "httpCode"        => $httpCode,
    "curlErrNo"       => $curlErrNo,
    "curlErrMsg"      => $curlErrMsg,
    "requestHeaders"  => $requestHeaders,
    "request"         => $body,
    "requestRaw"      => $bodyJson,
    "stringToSign"    => $stringToSign,
    "signature"       => $signatureBase64,
    "responseRaw"     => $response,
    "response"        => $decodedResponse
];

// Append to log file safely using flock
$logFile = __DIR__ . "/logs/transfer_log.json";
// ensure file exists and is a valid JSON array; if not, create empty array
if (!file_exists($logFile)) {
    file_put_contents($logFile, json_encode([], JSON_PRETTY_PRINT));
}

$fp = fopen($logFile, "c+");
if ($fp) {
    // acquire exclusive lock
    if (flock($fp, LOCK_EX)) {
        // read existing content
        $fileSize = filesize($logFile);
        if ($fileSize > 0) {
            rewind($fp);
            $existing = stream_get_contents($fp);
            $existingArr = json_decode($existing, true);
            if (!is_array($existingArr)) $existingArr = [];
        } else {
            $existingArr = [];
        }
        // append
        $existingArr[] = $logEntry;
        // truncate and write back
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($existingArr, JSON_PRETTY_PRINT));
        fflush($fp);
        // release lock
        flock($fp, LOCK_UN);
    }
    fclose($fp);
} else {
    // fallback: try atomic write without flock (less safe under concurrency)
    $tmp = $logFile . ".tmp";
    $existingArr = [];
    if (file_exists($logFile)) {
        $existingArr = json_decode(file_get_contents($logFile), true);
        if (!is_array($existingArr)) $existingArr = [];
    }
    $existingArr[] = $logEntry;
    file_put_contents($tmp, json_encode($existingArr, JSON_PRETTY_PRINT), LOCK_EX);
    rename($tmp, $logFile);
}

//Output ke browser
header('Content-Type: application/json');
echo json_encode([
    // "httpCode" => $httpCode,
    // "requestHeaders" => $requestHeaders,
    "trxid" => $trxid,
    "externalId" => $externalId,
    "request" => $body,
    // "stringToSign" => $stringToSign,
    // "signature" => $signatureBase64,
    "response" => $decodedResponse
], JSON_PRETTY_PRINT);
