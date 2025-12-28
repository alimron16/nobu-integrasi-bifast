<?php
date_default_timezone_set("Asia/Jakarta");
include 'config.php';
$baseUrl      = "https://open-api.nobubank.com/v1.1/transfer/status/";

// Include SQLite DB
include 'db.php';
$baseUrl      = "https://open-api.nobubank.com/v1.1/transfer/status/";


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

// === Parameter via URL ===
$originalPartnerReferenceNo = $_GET['ref'] ?? "CRM123456";
$originalExternalId         = $_GET['$originalExternalid'] ?? (string)time() . rand(1000, 9999);
$serviceCode                = $_GET['serviceCode'] ?? "18";
$amountValue                = $_GET['amount'] ?? "0.00";
$currency                   = $_GET['currency'] ?? "IDR";
$trxid		            = $_GET['trxid'] ?? "";

$timestamp   = date("Y-m-d\TH:i:sP");
$externalId  = (string)time() . rand(1000, 9999);

$body = [
    "originalPartnerReferenceNo" => $originalPartnerReferenceNo,
    "originalExternalId"         => $originalExternalId,
    "serviceCode"                => $serviceCode,
    "transactionDate"            => $timestamp,
    "amount" => [
        "value"    => $amountValue,
        "currency" => $currency
    ],
    "additionalInfo" => new stdClass()
];

$bodyJson   = json_encode($body, JSON_UNESCAPED_SLASHES);
$bodyMinify = preg_replace('/\s+/', '', $bodyJson);
$hashBody   = strtolower(hash("sha256", $bodyMinify));
$stringToSign = "POST:/v1.1/transfer/status/:$accessToken:$hashBody:$timestamp";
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
} catch (Exception $e) {
    log_message('error', $e->getMessage());
}

header('Content-Type: application/json');
echo json_encode([
   // "httpCode" => $httpCode,
   // "requestHeaders" => $requestHeaders,
    "trxid" => $trxid,
    "externalId" => $externalId,
    "request" => $body,
   // "stringToSign" => $stringToSign,
   // "signature" => $signatureBase64,
    "response" => json_decode($response, true)
], JSON_PRETTY_PRINT);

