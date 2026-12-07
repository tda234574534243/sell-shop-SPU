<?php

class VnpayLibrary
{
    public static function signData(array $data)
    {
        ksort($data);
        $pairs = [];
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $pairs[] = urlencode($key) . '=' . urlencode((string)$value);
        }
        return implode('&', $pairs);
    }

    public static function createSignature(array $data, $secret)
    {
        return hash_hmac('sha512', self::signData($data), $secret);
    }

    public static function verifySignature(array $data, $secret)
    {
        $signature = $data['vnp_SecureHash'] ?? '';
        if (!is_string($signature) || $signature === '') {
            return false;
        }

        unset($data['vnp_SecureHash'], $data['vnp_SecureHashType']);
        $expected = self::createSignature($data, $secret);
        return hash_equals($expected, $signature);
    }

    public static function buildPaymentUrl(array $data, $url, $secret)
    {
        ksort($data);
        $query = self::signData($data);
        $signature = self::createSignature($data, $secret);
        return $url . (strpos($url, '?') === false ? '?' : '&') . $query . '&vnp_SecureHash=' . $signature;
    }
}
