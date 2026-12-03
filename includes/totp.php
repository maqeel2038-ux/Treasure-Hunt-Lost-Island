
<?php
/**
 * TOTP helpers for generating and verifying authenticator codes.
 */

const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

// Generate a random authenticator secret.
function totp_secret(): string {
    $bytes = random_bytes(10);
    $bits = '';

    foreach (str_split($bytes) as $char) {
        $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }

    $secret = '';
    foreach (str_split($bits, 5) as $chunk) {
        $secret .= B32[bindec($chunk)];
    }

    return $secret;
}

// Convert a Base32 secret into binary data.
function b32dec(string $secret): string {
    $bits = '';

    foreach (str_split(strtoupper($secret)) as $char) {
        $position = strpos(B32, $char);

        if ($position !== false) {
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
    }

    $output = '';
    foreach (str_split($bits, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $output .= chr(bindec($chunk));
        }
    }

    return $output;
}

// Generate a 6-digit code for a specific time interval.
function totp_code(string $secret, int $time): string {
    $hash = hash_hmac('sha1', pack('J', $time), b32dec($secret), true);
    $offset = ord($hash[19]) & 15;
    $number = (unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff) % 1000000;

    return str_pad((string)$number, 6, '0', STR_PAD_LEFT);
}

// Accept codes from the previous, current or next 30-second interval.
function totp_ok(string $secret, string $code): bool {
    $time = intdiv(time(), 30);

    for ($i = -1; $i <= 1; $i++) {
        if (hash_equals(totp_code($secret, $time + $i), trim($code))) {
            return true;
        }
    }

    return false;
}
