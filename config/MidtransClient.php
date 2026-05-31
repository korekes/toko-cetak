<?php
// ============================================
// Midtrans Client - Hardcore Tanpa Composer
// Fix PHP 8.5+ (curl_close deprecated)
// ============================================

class MidtransClient
{
    private $serverKey;
    private $isProduction;

    const SANDBOX_BASE_URL    = 'https://api.sandbox.midtrans.com/v2';
    const PRODUCTION_BASE_URL = 'https://api.midtrans.com/v2';
    const SANDBOX_SNAP_URL    = 'https://app.sandbox.midtrans.com/snap/v1';
    const PRODUCTION_SNAP_URL = 'https://app.midtrans.com/snap/v1';

    public function __construct($serverKey, $isProduction = false)
    {
        $this->serverKey    = $serverKey;
        $this->isProduction = $isProduction;
    }

    // ============================================
    // 1. Buat Snap Token (dipanggil saat order)
    // ============================================
    public function getSnapToken($params)
    {
        $url = $this->isProduction ? self::PRODUCTION_SNAP_URL : self::SANDBOX_SNAP_URL;
        $endpoint = $url . '/transactions';

        $response = $this->_post($endpoint, $params);

        if (isset($response->token)) {
            return $response->token;
        }

        $errMsg = 'Gagal mendapatkan token.';
        if (isset($response->error_messages)) {
            $errMsg .= ' ' . implode(', ', $response->error_messages);
        } elseif (isset($response->message)) {
            $errMsg .= ' ' . $response->message;
        }
        throw new Exception($errMsg);
    }

    // ============================================
    // 2. Baca Webhook Notification
    // ============================================
    public function readNotification()
    {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput);

        if (!$data) {
            throw new Exception('Invalid notification payload');
        }

        // Verifikasi Signature Key
        $orderId     = $data->order_id ?? '';
        $statusCode  = $data->status_code ?? '';
        $grossAmount = $data->gross_amount ?? '';
        $serverKey   = $this->serverKey;

        $mySignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($mySignature !== ($data->signature_key ?? '')) {
            throw new Exception('Invalid Signature Key!');
        }

        return $data;
    }

    // ============================================
    // 3. Core: HTTP POST Request via cURL
    // ============================================
    private function _post($url, $body)
    {
        $ch = curl_init();

        $payload = json_encode($body);

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
            ],
            CURLOPT_SSL_VERIFYPEER => true,
            // Jika hosting error SSL, ubah baris atas jadi:
            // CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        
        // HAPUS curl_close($ch) - TIDAK DIPERLUKAN di PHP 8.0+ (auto-close)
        // Jika ditulis, akan memunculkan Deprecation warning di PHP 8.5+

        if ($error) {
            throw new Exception('cURL Error: ' . $error);
        }

        $decoded = json_decode($response);

        if ($httpCode >= 400) {
            $errMsg = "Midtrans API Error (HTTP $httpCode).";
            if (isset($decoded->error_messages)) {
                $errMsg .= ' ' . implode(', ', $decoded->error_messages);
            }
            throw new Exception($errMsg);
        }

        return $decoded;
    }
}