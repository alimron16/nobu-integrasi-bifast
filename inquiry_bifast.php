<?php
date_default_timezone_set("Asia/Jakarta");
include 'config.php';

// Include SQLite DB
include 'db.php';

//Konfigurasi
$baseUrl      = "https://open-api.nobubank.com/v1.1/account-inquiry-external/";


//Ambil Access Token
$tokenData = json_decode(file_get_contents($tokenFile), true);

function is_token_expired($tokenData) {
    if (!isset($tokenData['fetchedAt']) || !isset($tokenData['expiresIn'])) return true;
    $fetchedAt = strtotime($tokenData['fetchedAt']);
    $expiresIn = (int)$tokenData['expiresIn'];
    return (time() - $fetchedAt) >= ($expiresIn - 60); // refresh 1 min before expiry
}

if (!$tokenData || !isset($tokenData['accessToken']) || is_token_expired($tokenData)) {
    // Refresh token otomatis
    log_message('info', 'Refreshing access token...');
    exec('php get_token.php', $output, $resultCode);
    $tokenData = json_decode(file_get_contents($tokenFile), true);
    if (!$tokenData || !isset($tokenData['accessToken'])) {
        die("Access Token tidak ditemukan, gagal refresh token.\n");
    }
    log_message('info', 'Token refreshed.');
}
$accessToken = $tokenData['accessToken'];

//Parameter via URL
$partnerReferenceNo   = $_GET['ref'] ?? ("CRM" . time());
$beneficiaryBankCode  = $_GET['bank'] ?? "";
$beneficiaryAccountNo = $_GET['account'] ?? "";
$amountValue          = $_GET['amount'] ?? "";
$currency             = $_GET['currency'] ?? "IDR";
$sourceAccountBankNo  = $_GET['sourceAccountBankNo'] ?? "17830005003";
$sourceBankId         = $_GET['sourceBankId'] ?? "LFIBIDJ1";
$trxid = $_GET['trxid'] ?? "";

//Data Request
$timestamp  = date("Y-m-d\TH:i:sP");
$externalId = (string)time() . rand(1000, 9999);

$body = [
    "partnerReferenceNo" => $partnerReferenceNo,
    "beneficiaryBankCode" => $beneficiaryBankCode,
    "beneficiaryAccountNo" => $beneficiaryAccountNo,
    "additionalInfo" => [
        "amount" => [
            "value" => $amountValue,
            "currency" => $currency
        ],
        "sourceAccountBankId" => $sourceBankId,
        "sourceAccountBankNo" => $sourceAccountBankNo
    ]
];
$bodyJson   = json_encode($body, JSON_UNESCAPED_SLASHES);
$bodyMinify = preg_replace('/\s+/', '', $bodyJson);
$hashBody   = strtolower(hash("sha256", $bodyMinify));
$stringToSign = "POST:/v1.1/account-inquiry-external/:$accessToken:$hashBody:$timestamp";
$signatureBase64 = base64_encode(hash_hmac("sha512", $stringToSign, $clientSecret, true));

//Headers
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

//Kirim Request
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

//Output
header('Content-Type: application/json');
echo json_encode([
    //"httpCode" => $httpCode,
    //"requestHeaders" => $requestHeaders,
    "trxid" => $trxid,
    "externalId" => $externalId,
    "request" => $body,
    //"stringToSign" => $stringToSign,
    //"signature" => $signatureBase64,
    "response" => json_decode($response, true)
], JSON_PRETTY_PRINT);
