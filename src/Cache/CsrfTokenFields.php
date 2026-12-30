<?php

/**
 * CSRF token fields.
 *
 * Finds the places in a page where a CSRF token is meant to be, so the page
 * cache can give each visitor their own token there and nowhere else.
 *
 *
 * @author     Jacob Martella <me@jacobmartella.com>
 *
 * @since      1.2.1
 */

declare( strict_types=1 );

namespace ArtisanPackUI\Performance\Cache;

/**
 * CSRF token fields class.
 *
 *
 * @since      1.2.1
 */
class CsrfTokenFields
{
    /**
     * Matches comments, elements whose content is plain text, and start tags.
     *
     * The page is read from left to right and quoted values are taken whole,
     * so something that only looks like a field inside an attribute, a comment
     * or a textarea is never matched by itself.
     *
     * @since 1.2.1
     *
     * @var string
     */
    protected const MARKUP = '~<!--.*?-->'
        . '|<(script|style|textarea|title)\b((?:[^"\'<>]++|"[^"]*+"|\'[^\']*+\')*+)>(.*?)</\1\s*>'
        . '|<([a-z][a-z0-9-]*+)((?:[^"\'<>]++|"[^"]*+"|\'[^\']*+\')*+)>~is';

    /**
     * Matches one attribute with a value.
     *
     * @since 1.2.1
     *
     * @var string
     */
    protected const ATTRIBUTE = '~([^\s"\'=<>/]++)(\s*+=\s*+)("[^"]*+"|\'[^\']*+\'|[^\s"\'=<>`]++)~';

    /**
     * How the inline scripts that carry a token begin, up to the token.
     *
     * The first is Livewire's `@livewireScriptConfig`, the second this
     * package's monitoring directive.
     *
     * @since 1.2.1
     *
     * @var array<int, string>
     */
    protected const INLINE_SCRIPTS = [
        '~^\s*+window\.livewireScriptConfig\s*+=\s*+\{"csrf":"\K%s(?=")~',
        '~^\s*+window\.ArtisanPackPerformance=window\.ArtisanPackPerformance\|\|\{\};window\.ArtisanPackPerformance\.monitor=\{"endpoint":"[^"]*+","sampleRate":\d++,"csrfToken":"\K%s(?=")~',
    ];

    /**
     * Replaces the token in the fields that are meant to hold it.
     *
     * These are the `_token` field of a form, the `csrf-token` meta tag,
     * Livewire's script tag and configuration, and this package's monitoring
     * configuration. Returns `null` when the token is anywhere else as well:
     * a visitor can get their own token printed in a link or an image address,
     * and replacing it there would send the next visitor's token along.
     *
     * @since 1.2.1
     *
     * @param  string  $html  Page to change.
     * @param  string  $token  Token to look for.
     * @param  string  $replacement  Text to put in its place.
     *
     * @return string|null The changed page, or null when it can't be done safely.
     */
    public static function replace( string $html, string $token, string $replacement ): ?string
    {
        $replaced = preg_replace_callback(
            self::MARKUP,
            static function ( array $match ) use ( $token, $replacement ): string {
                if ( ! str_contains( $match[0], $token ) ) {
                    return $match[0];
                }

                $isRawText  = '' !== ( $match[1] ?? '' );
                $tag        = strtolower( $isRawText ? $match[1] : ( $match[4] ?? '' ) );
                $attributes = $isRawText ? $match[2] : ( $match[5] ?? '' );
                $start      = '<' . ( $isRawText ? $match[1] : ( $match[4] ?? '' ) );

                if ( ! in_array( $tag, [ 'input', 'meta', 'script' ], true ) ) {
                    return $match[0];
                }

                $changed = $start . self::replaceInAttributes( $tag, $attributes, $token, $replacement );
                $rest    = substr( $match[0], strlen( $start . $attributes ) );

                if ( 'script' === $tag ) {
                    $rest = '>' . self::replaceInScript( $match[3], $token, $replacement ) . substr( $rest, 1 + strlen( $match[3] ) );
                }

                return $changed . $rest;
            },
            $html,
        );

        if ( null === $replaced || str_contains( $replaced, $token ) ) {
            return null;
        }

        return $replaced;
    }

    /**
     * Replaces the token in the attribute that holds it on a known tag.
     *
     * @since 1.2.1
     *
     * @param  string  $tag  Tag name in lower case.
     * @param  string  $attributes  The tag's attributes as written.
     * @param  string  $token  Token to look for.
     * @param  string  $replacement  Text to put in its place.
     */
    protected static function replaceInAttributes( string $tag, string $attributes, string $token, string $replacement ): string
    {
        preg_match_all( self::ATTRIBUTE, $attributes, $found, PREG_SET_ORDER );

        $values = [];

        foreach ( $found as $attribute ) {
            $values[ strtolower( $attribute[1] ) ] ??= trim( $attribute[3], '"\'' );
        }

        $holder = match ( true ) {
            'input' === $tag && '_token' === ( $values['name'] ?? null )    => 'value',
            'meta' === $tag && 'csrf-token' === ( $values['name'] ?? null ) => 'content',
            'script' === $tag                                               => 'data-csrf',
            default                                                         => null,
        };

        if ( null === $holder || $token !== ( $values[ $holder ] ?? null ) ) {
            return $attributes;
        }

        return (string) preg_replace_callback(
            self::ATTRIBUTE,
            static fn ( array $attribute ): string => $holder === strtolower( $attribute[1] )
                ? $attribute[1] . $attribute[2] . str_replace( $token, $replacement, $attribute[3] )
                : $attribute[0],
            $attributes,
        );
    }

    /**
     * Replaces the token in an inline script that is known to carry it.
     *
     * @since 1.2.1
     *
     * @param  string  $script  Content of the script element.
     * @param  string  $token  Token to look for.
     * @param  string  $replacement  Text to put in its place.
     */
    protected static function replaceInScript( string $script, string $token, string $replacement ): string
    {
        foreach ( self::INLINE_SCRIPTS as $pattern ) {
            $script = (string) preg_replace_callback(
                sprintf( $pattern, preg_quote( $token, '~' ) ),
                static fn (): string => $replacement,
                $script,
                1,
            );
        }

        return $script;
    }
}
