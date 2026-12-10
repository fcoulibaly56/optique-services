<?php

namespace App\Support;

/**
 * Normalisation des numéros maliens.
 *
 * En base, on stocke toujours les 8 chiffres locaux (ex : 76882712),
 * quel que soit le format saisi : "+223 76 88 27 12", "0022376882712", "76-88-27-12"...
 */
class PhoneNumber
{
    public const COUNTRY_CODE = '223';

    /** Retourne les 8 chiffres locaux, ou null si le numéro est invalide. */
    public static function normalize(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);

        if (str_starts_with($digits, '00' . self::COUNTRY_CODE)) {
            $digits = substr($digits, 5);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, self::COUNTRY_CODE)) {
            $digits = substr($digits, 3);
        }

        return strlen($digits) === 8 ? $digits : null;
    }

    /** Format international sans "+" (attendu par l'API WhatsApp) : 22376882712 */
    public static function toInternational(string $local): string
    {
        return self::COUNTRY_CODE . $local;
    }
}
