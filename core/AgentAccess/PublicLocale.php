<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;

final class PublicLocale
{
    // WordPress translation variants with a different spelling from the IANA tag.
    private const VARIANTS = [
        'de_CH_informal' => 'de-CH',
        'de_DE_formal' => 'de-DE',
        'es_ES_formal' => 'es-ES',
        'nl_BE_formal' => 'nl-BE',
        'nl_NL_formal' => 'nl-NL',
        'pt_PT_ao90' => 'pt-PT',
        'sr_RS_latin' => 'sr-Latn-RS',
    ];

    /** @return array{0:string,1:string} The installed WordPress locale and its BCP 47 tag. */
    public static function resolve(?string $requested): array
    {
        // Read the active blog's setting even when an earlier switch changed get_locale().
        $configured = get_option('WPLANG', false);
        if ($configured === false && is_multisite()) $configured = get_site_option('WPLANG', false);
        $locale = $requested ?? ($configured === false ? get_locale() : ($configured ?: 'en_US'));
        if ($locale !== 'en_US' && !in_array($locale, get_available_languages(), true))
            throw new ServiceError($requested === null ? ServiceError::TEMPORARILY_UNAVAILABLE : ServiceError::INVALID_ARGUMENT);

        $tag = self::tag($locale);
        if ($tag === null)
            throw new ServiceError($requested === null ? ServiceError::TEMPORARILY_UNAVAILABLE : ServiceError::INVALID_ARGUMENT);
        return [$locale, $tag];
    }

    public static function tag(string $locale): ?string
    {
        $tag = strtolower(self::VARIANTS[$locale] ?? str_replace('_', '-', $locale));
        if (strlen($tag) > 100 || !preg_match('/^[a-z0-9-]+$/D', $tag)) return null;
        if (preg_match('/^x(?:-[a-z0-9]{1,8})+$/D', $tag)) return $tag;

        $registry = self::registry();
        if (isset($registry['grandfathered'][$tag])) return $tag;
        $pattern = '/^
            (?<language>[a-z]{2,8})(?<extlang>(?:-[a-z]{3}){0,3})(?:-(?<script>[a-z]{4}))?
            (?:-(?<region>[a-z]{2}|[0-9]{3}))?(?<variants>(?:-(?:[a-z0-9]{5,8}|[0-9][a-z0-9]{3}))*)
            (?<extensions>(?:-[0-9a-wy-z](?:-[a-z0-9]{2,8})+)*)(?<private>-x(?:-[a-z0-9]{1,8})+)?
        $/Dx';
        if (!preg_match($pattern, $tag, $parts, PREG_UNMATCHED_AS_NULL)) return null;

        $language = $parts['language'];
        $script = $parts['script'];
        $region = $parts['region'];
        if (!isset($registry['language'][$language]) && !self::between($language, 'qaa', 'qtz')) return null;
        if ($script !== null && !isset($registry['script'][$script]) && !self::between($script, 'qaaa', 'qabx')) return null;
        if ($region !== null && !isset($registry['region'][$region]) && !self::between($region, 'qm', 'qz')
            && !self::between($region, 'xa', 'xz') && !in_array($region, ['aa', 'zz'], true)) return null;

        $prefix = $language;
        foreach (self::subtags($parts['extlang']) as $extlang)
        {
            if (($registry['extlang'][$extlang] ?? null) !== $prefix) return null;
            $prefix .= '-' . $extlang;
        }

        $variants = self::subtags($parts['variants']);
        if (array_diff_key(array_fill_keys($variants, true), $registry['variant'])
            || count($variants) !== count(array_unique($variants))) return null;

        $singletons = array_filter(self::subtags($parts['extensions']), static fn(string $part): bool => strlen($part) === 1);
        if (array_diff_key(array_fill_keys($singletons, true), $registry['extension'])
            || count($singletons) !== count(array_unique($singletons))) return null;

        return $prefix . ($script === null ? '' : '-' . ucfirst($script))
            . ($region === null ? '' : '-' . strtoupper($region))
            . $parts['variants'] . $parts['extensions'] . ($parts['private'] ?? '');
    }

    /** @return list<string> */
    private static function subtags(string $part): array
    {
        return $part === '' ? [] : explode('-', substr($part, 1));
    }

    private static function between(string $subtag, string $first, string $last): bool
    {
        return strlen($subtag) === strlen($first) && strcmp($subtag, $first) >= 0 && strcmp($subtag, $last) <= 0;
    }

    /** @return array<string, array<string, mixed>> */
    private static function registry(): array
    {
        static $registry = null;
        if ($registry !== null) return $registry;
        $source = file_get_contents(__DIR__ . '/language-subtags.json');
        $data = $source === false ? null : json_decode($source, true);
        if (!is_array($data)) throw new ServiceError(ServiceError::TEMPORARILY_UNAVAILABLE);

        $registry = ['extlang' => $data['extlang']];
        foreach (['language', 'script', 'region', 'variant', 'grandfathered', 'extension'] as $kind)
            $registry[$kind] = array_fill_keys(explode(' ', $data[$kind]), true);
        return $registry;
    }
}
