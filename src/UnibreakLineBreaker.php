<?php

namespace Jovian\Typography\Unibreak;

use Surface\Contracts\Typography\CaretBreaker;
use Surface\Contracts\Typography\LineBreaker;
use Surface\Contracts\Typography\TypographyException;
use Surface\NutsAndBolts\BreakMemory;
use Surface\NutsAndBolts\BreakValues;

/**
 * Topside's line breaker answered by libunibreak, through ext-unibreak: the Unicode line breaking algorithm (UAX #14),
 * and the grapheme cluster and word boundaries of UAX #29 for a caret, as libunibreak implements them, at the Unicode
 * version of the libunibreak the extension is built against.
 *
 * libunibreak makes no memory: set_linebreaks_utf8() writes one LINEBREAK_* byte for each byte of the text into the
 * buffer its caller gives. Here that buffer is the BreakMemory the typesetter made, so the whole paragraph is broken
 * in one call and the typesetter reads the bytes where libunibreak wrote them. LINEBREAK_ALLOWBREAK is "may" and
 * LINEBREAK_MUSTBREAK is "must"; LINEBREAK_NOBREAK, LINEBREAK_INSIDEACHAR and LINEBREAK_INDETERMINATE (the end of a
 * text that does not end in a line break) are neither. set_graphemebreaks_utf8() and set_wordbreaks_utf8() write the
 * same way: GRAPHEMEBREAK_BREAK after a byte a caret may stand after, and WORDBREAK_BREAK after one a word ends after.
 * set_graphemebreaks_utf8() writes a break at the last byte of any text, so an empty text, which has none, is not handed
 * to it.
 *
 * The language goes to libunibreak as it is handed in. libunibreak matches its start against "zh", "ja" and "ko",
 * where ambiguous characters break as ideographs, and its end against "-strict", where small kana do not start a line.
 */
final class UnibreakLineBreaker implements CaretBreaker, LineBreaker
{
    /** @throws TypographyException When ext-unibreak is not loaded. */
    public function __construct()
    {
        self::require();
        init_linebreak();
        init_graphemebreak();
        init_wordbreak();
    }

    /** @throws TypographyException When ext-unibreak is not loaded. */
    public static function require(): void
    {
        if (! extension_loaded('unibreak')) {
            throw new TypographyException("The 'unibreak' line breaker needs ext-unibreak, which this PHP has not loaded.");
        }
    }

    /**
     * @throws TypographyException When the memory holds fewer bytes than the text, or has bytes and no address:
     *                             libunibreak would write past it.
     */
    public function breaks(string $text, string $language, BreakMemory $into): BreakValues
    {
        self::holds($text, $into);
        set_linebreaks_utf8($text, strlen($text), $language, $into->address);

        return new BreakValues(LINEBREAK_ALLOWBREAK, LINEBREAK_MUSTBREAK);
    }

    public function stops(string $text, string $language, BreakMemory $into): int
    {
        self::utf8($text);
        self::holds($text, $into);
        if ($text !== '') {
            set_graphemebreaks_utf8($text, strlen($text), $language, $into->address);
        }

        return GRAPHEMEBREAK_BREAK;
    }

    public function words(string $text, string $language, BreakMemory $into): int
    {
        self::utf8($text);
        self::holds($text, $into);
        set_wordbreaks_utf8($text, strlen($text), $language, $into->address);

        return WORDBREAK_BREAK;
    }

    /** @throws TypographyException When the text is not UTF-8. */
    private static function utf8(string $text): void
    {
        if (preg_match('//u', $text) !== 1) {
            throw new TypographyException('A text to break is UTF-8.');
        }
    }

    /** @throws TypographyException When the memory does not hold a byte for each of the text's. */
    private static function holds(string $text, BreakMemory $into): void
    {
        $length = strlen($text);
        if ($into->length < $length) {
            throw new TypographyException("Break memory holds {$into->length} bytes; the text has {$length}.");
        }
        if ($length > 0 && $into->address === 0) {
            throw new TypographyException("Break memory for a text of {$length} bytes has no address.");
        }
    }
}
