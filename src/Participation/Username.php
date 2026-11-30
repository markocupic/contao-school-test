<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Participation;

/**
 * Usernames of the students for the test login (together with the five-digit code), e.g.
 * «Léa Müller-Meier» → «lea.muellermeier». Only a–z, 0–9 and one dot: easy to type on every
 * keyboard. The input of the student is normalized the same way, so «Léa.Müller-Meier» or
 * «LEA.MUELLERMEIER» work too.
 */
final class Username
{
    public const MAX_LENGTH = 64;

    private const MAP = [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'å' => 'a',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ĉ' => 'c', 'ď' => 'd', 'đ' => 'd', 'ð' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e',
        'ğ' => 'g', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'ı' => 'i', 'į' => 'i',
        'ł' => 'l', 'ľ' => 'l', 'ñ' => 'n', 'ń' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ō' => 'o', 'ő' => 'o',
        'ř' => 'r', 'ś' => 's', 'š' => 's', 'ş' => 's', 'ș' => 's', 'ť' => 't', 'ţ' => 't', 'ț' => 't', 'þ' => 'th',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ū' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'ý' => 'y', 'ÿ' => 'y', 'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
    ];

    /**
     * «Vorname Nachname» → «vorname.nachname» (Contao stores names HTML-encoded: decoded here).
     */
    public static function fromName(string $firstname, string $lastname): string
    {
        $first = self::part($firstname);
        $last = self::part($lastname);
        $name = '' !== $first && '' !== $last ? $first.'.'.$last : $first.$last;

        return substr('' !== $name ? $name : 'schueler', 0, self::MAX_LENGTH - 3);
    }

    /**
     * What the student typed, or what the teacher entered in the backend: lowercase, umlauts
     * transliterated, only a–z, 0–9 and dots.
     */
    public static function normalize(string $value): string
    {
        $value = self::transliterate($value);
        $value = (string) preg_replace('/[^a-z0-9.]+/', '', $value);

        return trim((string) preg_replace('/\.{2,}/', '.', $value), '.');
    }

    private static function part(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', self::transliterate($value));
    }

    private static function transliterate(string $value): string
    {
        $value = mb_strtolower(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return strtr($value, self::MAP);
    }
}
