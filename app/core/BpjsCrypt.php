<?php

/**
 * BpjsCrypt Class
 * Cryptographic helper for BPJS integration (Signature HMAC & AES Decryption with LZ-String decompress)
 */
class BpjsCrypt
{
    /**
     * Generate BPJS API signature
     * 
     * @param string $consId
     * @param string $secretKey
     * @param string $timestamp
     * @return string Base64 encoded HMAC-SHA256 signature
     */
    public static function generateSignature($consId, $secretKey, $timestamp)
    {
        $data = $consId . "&" . $timestamp;
        $signature = hash_hmac('sha256', $data, $secretKey, true);
        return base64_encode($signature);
    }

    /**
     * Decrypt and decompress BPJS encrypted response
     * 
     * @param string $encryptedString Base64 encoded encrypted response
     * @param string $consId
     * @param string $secretKey
     * @param string $timestamp
     * @return string|false Decrypted JSON string or false on failure
     */
    public static function decryptResponse($encryptedString, $consId, $secretKey, $timestamp)
    {
        try {
            // Key is generated from consId + secretKey + timestamp hashed with SHA-256
            $keyHash = hash('sha256', $consId . $secretKey . $timestamp, true);
            
            // AES-256-CBC uses 32 bytes key and first 16 bytes as IV
            $key = substr($keyHash, 0, 32);
            $iv = substr($keyHash, 0, 16);
            
            $decoded = base64_decode((string) $encryptedString, true);
            if ($decoded === false) {
                return false;
            }

            $decrypted = openssl_decrypt(
                $decoded,
                'AES-256-CBC',
                $key,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($decrypted === false) {
                return false;
            }

            // Decompress using LZ-String (BPJS VClaim 2.0 uses decompressFromEncodedURIComponent)
            return self::lzDecompress($decrypted);
        } catch (Exception $e) {
            error_log("BPJS Decryption Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Pure PHP LZ-String Decompress (URI-encoded 6-bit alphabet used by BPJS VClaim 2.0,
     * with fallback to raw 16-bit LZ-String if non-URI characters are detected).
     */
    private static function lzDecompress($compressed)
    {
        if ($compressed === null || $compressed === '') {
            return '';
        }

        $uriAlphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+-$';
        $isUriEncoded = preg_match('/^[A-Za-z0-9+\-$ ]+$/', (string) $compressed) === 1;

        if ($isUriEncoded) {
            $input = str_replace(' ', '+', (string) $compressed);
            $length = strlen($input);
            $resetValue = 32;
            $getNextValue = function ($index) use ($input, $uriAlphabet) {
                $pos = strpos($uriAlphabet, $input[$index]);
                return $pos === false ? 0 : $pos;
            };
        } else {
            $chars = preg_split('//u', (string) $compressed, -1, PREG_SPLIT_NO_EMPTY);
            if ($chars === false || empty($chars)) {
                return '';
            }
            $length = count($chars);
            $resetValue = 32768;
            $getNextValue = function ($index) use ($chars) {
                return self::utf8Ord($chars[$index]);
            };
        }

        return self::lzCoreDecompress($length, $resetValue, $getNextValue);
    }

    private static function lzCoreDecompress($length, $resetValue, callable $getNextValue)
    {
        if ($length <= 0) {
            return '';
        }

        $dictionary = [0 => 0, 1 => 1, 2 => 2];
        $enlargeIn = 4;
        $dictSize = 4;
        $numBits = 3;
        $result = [];

        $dataVal = $getNextValue(0);
        $dataPosition = $resetValue;
        $dataIndex = 1;

        $readBits = function ($bitCount) use (&$dataVal, &$dataPosition, &$dataIndex, $length, $resetValue, $getNextValue) {
            $bits = 0;
            $maxpower = 1 << $bitCount;
            $power = 1;
            while ($power < $maxpower) {
                $resb = $dataVal & $dataPosition;
                $dataPosition >>= 1;
                if ($dataPosition === 0) {
                    $dataPosition = $resetValue;
                    $dataVal = ($dataIndex < $length) ? $getNextValue($dataIndex++) : 0;
                }
                if ($resb > 0) {
                    $bits |= $power;
                }
                $power <<= 1;
            }
            return $bits;
        };

        $next = $readBits(2);
        if ($next === 0) {
            $c = self::utf8Chr($readBits(8));
        } elseif ($next === 1) {
            $c = self::utf8Chr($readBits(16));
        } else {
            return '';
        }

        $dictionary[3] = $c;
        $w = $c;
        $result[] = $c;

        while (true) {
            if ($dataIndex > $length + 1) {
                return '';
            }

            $c = $readBits($numBits);
            if ($c === 0) {
                $dictionary[$dictSize++] = self::utf8Chr($readBits(8));
                $c = $dictSize - 1;
                $enlargeIn--;
            } elseif ($c === 1) {
                $dictionary[$dictSize++] = self::utf8Chr($readBits(16));
                $c = $dictSize - 1;
                $enlargeIn--;
            } elseif ($c === 2) {
                return implode('', $result);
            }

            if ($enlargeIn === 0) {
                $enlargeIn = 1 << $numBits;
                $numBits++;
            }

            if (isset($dictionary[$c])) {
                $entry = $dictionary[$c];
            } elseif ($c === $dictSize) {
                $entry = $w . mb_substr($w, 0, 1, 'UTF-8');
            } else {
                return '';
            }

            $result[] = $entry;
            $dictionary[$dictSize++] = $w . mb_substr($entry, 0, 1, 'UTF-8');
            $enlargeIn--;
            $w = $entry;

            if ($enlargeIn === 0) {
                $enlargeIn = 1 << $numBits;
                $numBits++;
            }
        }
    }

    private static function utf8Ord($char)
    {
        if (function_exists('mb_ord')) {
            $ord = mb_ord($char, 'UTF-8');
            return $ord === false ? 0 : $ord;
        }
        return ord($char[0] ?? "\0");
    }

    private static function utf8Chr($code)
    {
        $code = max(0, min(0x10FFFF, (int) $code));
        if (function_exists('mb_chr')) {
            $ch = mb_chr($code, 'UTF-8');
            return $ch === false ? '' : $ch;
        }
        if ($code < 128) {
            return chr($code);
        }
        if ($code < 2048) {
            return chr(192 + intdiv($code, 64)) . chr(128 + ($code % 64));
        }
        if ($code < 65536) {
            return chr(224 + intdiv($code, 4096)) . chr(128 + (intdiv($code, 64) % 64)) . chr(128 + ($code % 64));
        }
        return chr(240 + intdiv($code, 262144)) . chr(128 + (intdiv($code, 4096) % 64)) . chr(128 + (intdiv($code, 64) % 64)) . chr(128 + ($code % 64));
    }
}
