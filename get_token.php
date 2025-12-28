<?php
/**
 * Script Get Token B2B - Nobu Bank SNAP
 * Date: 26-08-2025
 * Credential: UAT
 * With Debug Mode
 */

date_default_timezone_set("Asia/Jakarta");
include 'config.php';
$baseUrl       = "https://open-api.nobubank.com/v2.0/access-token/b2b/";


//BUAT TIMESTAMP SESUAI FORMAT
$timestamp = date("Y-m-d\TH:i:sP"); // contoh: 2025-08-26T15:20:30+07:00

//STRING TO SIGN
$stringToSign = $clientKey . "|" . $timestamp;

//SIGNATURE dengan PRIVATE KEY (SHA256withRSA)
$privateKey = openssl_pkey_get_private(file_get_contents($privateKeyPem));
if (!$privateKey) {
    die("Gagal load private key");
}
openssl_sign($stringToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);
$signatureBase64 = base64_encode($signature);
//openssl_free_key($privateKey);

//BODY REQUEST
$body = [
    "grantType" => "client_credentials",
    "additionalInfo" => [
        "partnerId" => $partnerId
    ]
];
$bodyJson = json_encode($body);

//HEADER REQUEST
$headers = [
    "Content-Type: application/json",
    "X-TIMESTAMP: $timestamp",
    "X-CLIENT-KEY: $clientKey",
    "X-SIGNATURE: $signatureBase64",
];

// === DEBUG: Tampilkan info sebelum request ===
//echo "!!!HASIL REQUEST!!!\n";
//echo "URL     : $baseUrl\n";
//echo "Headers :\n" . print_r($headers, true) . "\n";
//echo "Body    : $bodyJson\n";
//echo "StringToSign : $stringToSign\n";
//echo "Signature B64: $signatureBase64\n\n";

//KIRIM REQUEST CURL
$ch = curl_init($baseUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyJson);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);


//SSL VERIFIKASI ini saya pakai builtin jadi harus di folder sama 
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_CAINFO, __DIR__ . "/cacert.pem"); // pastikan file ada
curl_setopt($ch, CURLINFO_HEADER_OUT, true);

$response = curl_exec($ch);
$requestHeaders = curl_getinfo($ch, CURLINFO_HEADER_OUT);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if (curl_errno($ch)) {
    die("cURL Error: " . curl_error($ch));
}
curl_close($ch);

//DEBUG RESPONSE
//echo "!!!HASIL RESPONSE!!!\n";
//echo "HTTP Code : $httpCode\n";
//echo "Raw Response : $response\n\n";

//PARSE RESPONSE
$data = json_decode($response, true);

echo "Parsed Response:\n";
print_r($data);
echo "\n";

//SIMPAN TOKEN JIKA BERHASIL
if (isset($data['accessToken'])) {
    // tambah waktu ambil token
    $data['fetchedAt'] = date("Y-m-d H:i:s");

    // simpan ke file token.json
    file_put_contents(__DIR__ . "/token.json", json_encode($data, JSON_PRETTY_PRINT));

    echo "\n Token berhasil disimpan ke token.json\n";
    echo "Access Token : " . $data['accessToken'] . "\n";
    echo "Expired (detik): " . $data['expiresIn'] . "\n";
    echo "Token Type    : " . $data['tokenType'] . "\n";
} else {
    echo "\n Gagal ambil token, response tidak berisi accessToken\n";
};


echo json_encode([
   // "httpCode" => $httpCode,
   // "requestHeaders" => $requestHeaders,
   // "externalId" => $externalId,
   // "Headers" => $headers,
   // "request" => $body,
   // "stringToSign" => $stringToSign,
   // "signature" => $signatureBase64,
    "response" => json_decode($response, true)
], JSON_PRETTY_PRINT);

