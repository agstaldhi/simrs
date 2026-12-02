<?php

/**
 * Crypt Class
 * Provides symmetric encryption/decryption using AES-256-CBC (complying with UU PDP)
 * and secure search hashing for exact-match lookups.
 */
class Crypt
{
    private static $cipher = 'AES-256-CBC';
    private static $gcmCipher = 'aes-256-gcm';
    private static $v2Prefix = 'v2:';

    /**
     * Get legacy CBC encryption key (32 bytes binary)
     */
    private static function getKey()
    {
        $rawKey = env('DB_ENCRYPTION_KEY');
        if (empty($rawKey)) {
            throw new Exception("Enkripsi/Dekripsi gagal: DB_ENCRYPTION_KEY belum diatur di file .env.");
        }
        return hash('sha256', $rawKey, true);
    }

    /**
     * Get domain-separated AES-256-GCM key via HKDF.
     */
    private static function getGcmKey()
    {
        $rawKey = env('DB_ENCRYPTION_KEY');
        if (empty($rawKey)) {
            throw new Exception("Enkripsi/Dekripsi gagal: DB_ENCRYPTION_KEY belum diatur di file .env.");
        }
        return hash_hkdf('sha256', $rawKey, 32, 'simrs-field-enc-v2');
    }

    /**
     * Encrypt data using authenticated AES-256-GCM (prefix v2:)
     * 
     * @param string $data Plain text data
     * @return string|null Authenticated ciphertext, or null/empty if input is empty
     */
    public static function encrypt($data)
    {
        if ($data === null || $data === '') {
            return $data;
        }

        try {
            $key = self::getGcmKey();
            $ivLength = openssl_cipher_iv_length(self::$gcmCipher);
            $iv = random_bytes($ivLength);
            $tag = '';

            $ciphertext = openssl_encrypt(
                (string) $data,
                self::$gcmCipher,
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                '',
                16
            );

            if ($ciphertext === false || strlen($tag) !== 16) {
                throw new Exception("OpenSSL GCM encryption failed.");
            }

            return self::$v2Prefix . base64_encode($iv . $tag . $ciphertext);
        } catch (Exception $e) {
            error_log("Crypt Encryption failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Decrypt data (supports v2 AES-256-GCM and legacy AES-256-CBC)
     * 
     * @param string $encryptedData Encrypted payload
     * @return string|null Decrypted plain text, or legacy input fallback for non-v2 rows
     */
    public static function decrypt($encryptedData)
    {
        if ($encryptedData === null || $encryptedData === '') {
            return $encryptedData;
        }

        if (str_starts_with((string) $encryptedData, self::$v2Prefix)) {
            $payload = substr((string) $encryptedData, strlen(self::$v2Prefix));
            $decoded = base64_decode($payload, true);
            $ivLength = openssl_cipher_iv_length(self::$gcmCipher);
            if ($decoded === false || strlen($decoded) < ($ivLength + 16)) {
                error_log("Crypt v2 decryption failed: invalid payload length.");
                return null;
            }
            try {
                $key = self::getGcmKey();
                $iv = substr($decoded, 0, $ivLength);
                $tag = substr($decoded, $ivLength, 16);
                $ciphertext = substr($decoded, $ivLength + 16);
                $decrypted = openssl_decrypt(
                    $ciphertext,
                    self::$gcmCipher,
                    $key,
                    OPENSSL_RAW_DATA,
                    $iv,
                    $tag
                );
                if ($decrypted === false) {
                    error_log("Crypt v2 decryption failed: authentication tag mismatch.");
                    return null;
                }
                return $decrypted;
            } catch (Exception $e) {
                error_log("Crypt v2 Decryption failed: " . $e->getMessage());
                return null;
            }
        }

        // Legacy AES-256-CBC or legacy plaintext fallback
        $decoded = base64_decode($encryptedData, true);
        if ($decoded === false) {
            return $encryptedData;
        }

        try {
            $key = self::getKey();
            $ivLength = openssl_cipher_iv_length(self::$cipher);
            
            if (strlen($decoded) < $ivLength) {
                return $encryptedData; // Not valid ciphertext
            }

            $iv = substr($decoded, 0, $ivLength);
            $ciphertext = substr($decoded, $ivLength);
            
            $decrypted = openssl_decrypt(
                $ciphertext,
                self::$cipher,
                $key,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($decrypted === false) {
                return $encryptedData;
            }

            return $decrypted;
        } catch (Exception $e) {
            error_log("Crypt Decryption failed: " . $e->getMessage());
            return $encryptedData;
        }
    }

    /**
     * Generate search hash (one-way hash) for exact-match pseudonymized queries
     * 
     * @param string $data Raw lookup data (e.g. NIK or BPJS number)
     * @return string|null SHA-256 HMAC hash
     */
    public static function hash($data)
    {
        if ($data === null || $data === '') {
            return null;
        }
        
        $salt = env('DB_ENCRYPTION_KEY');
        if (empty($salt)) {
            throw new Exception("Hashing gagal: DB_ENCRYPTION_KEY belum diatur di file .env.");
        }
        return hash_hmac('sha256', (string)$data, $salt);
    }
}
