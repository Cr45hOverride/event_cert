<?php
declare(strict_types=1);

namespace App\Helpers;

class Security
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        Session::start();
        if (empty($_SESSION['_csrf_token']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    public static function requireCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::verifyCsrf($token)) {
            http_response_code(403);
            exit('Invalid or expired security token. Please refresh the page and try again.');
        }
    }

    /**
     * Normalize Malaysian IC number by stripping hyphens, spaces, and non-alphanumeric chars.
     */
    public static function normalizeIc(string $ic): string
    {
        $clean = preg_replace('/[^0-9A-Za-z]/', '', trim($ic));
        return strtoupper($clean ?? '');
    }

    /**
     * Format 12-digit Malaysian IC as YYMMDD-PB-#### if applicable.
     */
    public static function formatIc(string $ic): string
    {
        $norm = self::normalizeIc($ic);
        if (preg_match('/^\d{12}$/', $norm)) {
            return substr($norm, 0, 6) . '-' . substr($norm, 6, 2) . '-' . substr($norm, 8, 4);
        }
        return $norm;
    }

    /**
     * Validate Malaysian NRIC (12 digits with valid YYMMDD date) or fallback passport/ID if needed.
     */
    public static function isValidMalaysianIc(string $ic): bool
    {
        $norm = self::normalizeIc($ic);
        if (!preg_match('/^\d{12}$/', $norm)) {
            return false;
        }
        $mm = (int) substr($norm, 2, 2);
        $dd = (int) substr($norm, 4, 2);
        if ($mm < 1 || $mm > 12 || $dd < 1 || $dd > 31) {
            return false;
        }
        return checkdate($mm, $dd, 2000) || checkdate($mm, $dd, 1999);
    }

    /**
     * Mask IC number for administrative table display (e.g., 900101-**-**34).
     */
    public static function maskIc(string $ic): string
    {
        $norm = self::normalizeIc($ic);
        if (strlen($norm) === 12) {
            return substr($norm, 0, 6) . '-**-**' . substr($norm, 10, 2);
        }
        if (strlen($norm) > 4) {
            return str_repeat('*', strlen($norm) - 4) . substr($norm, -4);
        }
        return '****';
    }

    /**
     * Strict IC mask for public verification (e.g., ******-**-**39).
     */
    public static function maskIcStrict(string $ic): string
    {
        $norm = self::normalizeIc($ic);
        if (strlen($norm) >= 2) {
            return '******-**-**' . substr($norm, -2);
        }
        return '******-**-****';
    }

    /**
     * Encode certificate ID into an opaque, tamper-proof URL-safe token for QR verification.
     */
    public static function encodeCertRef(int $certId): string
    {
        $key = self::certRefKey();
        $iv = random_bytes(16);
        $cipher = openssl_encrypt((string) $certId, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
        return rtrim(strtr(base64_encode($iv . $mac . $cipher), '+/', '-_'), '=');
    }

    /**
     * Decode and verify an opaque QR verification token back to a certificate ID.
     */
    public static function decodeCertRef(string $token): ?int
    {
        $b64 = strtr(trim($token), '-_', '+/');
        $pad = strlen($b64) % 4;
        if ($pad > 0) {
            $b64 .= str_repeat('=', 4 - $pad);
        }
        $raw = base64_decode($b64, true);
        if ($raw === false || strlen($raw) <= 48) {
            return null;
        }
        $iv = substr($raw, 0, 16);
        $mac = substr($raw, 16, 32);
        $cipher = substr($raw, 48);
        $key = self::certRefKey();
        $expectedMac = hash_hmac('sha256', $iv . $cipher, $key, true);
        if (!hash_equals($expectedMac, $mac)) {
            return null;
        }
        $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false || !ctype_digit($plain)) {
            return null;
        }
        return (int) $plain;
    }

    private static function certRefKey(): string
    {
        $db = require dirname(__DIR__, 2) . '/config/database.php';
        $seed = ($db['database'] ?? 'kismec') . '|' . ($db['username'] ?? 'root') . '|kismec_qr_v1';
        return hash('sha256', $seed, true);
    }

    /**
     * Format Malaysian phone number with hyphen (e.g. 019-4090980, 011-12345678).
     */
    public static function formatPhone(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '60')) {
            $digits = '0' . substr($digits, 2);
        }
        if (preg_match('/^(01\d)(\d{7,8})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2];
        }
        if (preg_match('/^(0\d)(\d{7,8})$/', $digits, $m)) {
            return $m[1] . '-' . $m[2];
        }
        return trim($phone);
    }

    /**
     * Validate Malaysian phone number (must be 9-11 digits starting with 0, with or without hyphen).
     */
    public static function isValidMalaysianPhone(string $phone): bool
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';
        if (str_starts_with($digits, '60')) {
            $digits = '0' . substr($digits, 2);
        }
        return (bool) preg_match('/^0\d{8,10}$/', $digits);
    }

    /**
     * Normalize Malaysian phone number to E.164 digits (e.g. 60123456789) for WhatsApp API.
     */
    public static function normalizePhone(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '6' . $digits;
        }
        return $digits;
    }

    /**
     * Format an event date range. If start_date == end_date (or end_date is empty), returns only start_date.
     */
    public static function formatEventDateRange(?string $startDate, ?string $endDate = null, string $format = 'd F Y'): string
    {
        if (empty($startDate)) {
            return '';
        }
        $startTs = strtotime($startDate);
        if ($startTs === false) {
            return (string) $startDate;
        }
        if (empty($endDate) || $endDate === $startDate) {
            return date($format, $startTs);
        }
        $endTs = strtotime($endDate);
        if ($endTs === false) {
            return date($format, $startTs);
        }
        return date($format, $startTs) . ' - ' . date($format, $endTs);
    }

    public static function generateToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return substr($ip, 0, 45);
    }
}
