<?php

namespace App\Support;

final class SolanaAddress
{
    private const ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    // A Solana address is a base58-encoded 32-byte public key.
    public static function isValid(string $address): bool
    {
        if (! preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $address)) {
            return false;
        }

        $bytes = [];
        foreach (str_split($address) as $char) {
            $carry = strpos(self::ALPHABET, $char);
            foreach ($bytes as $i => $byte) {
                $carry += $byte * 58;
                $bytes[$i] = $carry & 0xFF;
                $carry >>= 8;
            }
            while ($carry > 0) {
                $bytes[] = $carry & 0xFF;
                $carry >>= 8;
            }
        }

        // Each leading '1' is one leading zero byte.
        foreach (str_split($address) as $char) {
            if ($char !== '1') {
                break;
            }
            $bytes[] = 0;
        }

        return count($bytes) === 32;
    }
}
