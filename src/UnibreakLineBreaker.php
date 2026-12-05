<?php

namespace Jovian\Typography\Unibreak;

use Surface\Contracts\Typography\LineBreaker;
use Surface\Contracts\Typography\TypographyException;
use Surface\NutsAndBolts\BreakMemory;
use Surface\NutsAndBolts\BreakValues;

/**
 * Topside's line breaker answered by libunibreak, through ext-unibreak: the Unicode line breaking algorithm (UAX #14)
 * as libunibreak implements it, at the Unicode version of the libunibreak the extension is built against.
 *
 * libunibreak makes no memory: set_linebreaks_utf8() writes one LINEBREAK_* byte for each byte of the text into the
 * buffer its caller gives. Here that buffer is the BreakMemory the typesetter made, so the whole paragraph is broken
 * in one call and the typesetter reads the bytes where libunibreak wrote them. LINEBREAK_ALLOWBREAK is "may" and
 * LINEBREAK_MUSTBREAK is "must"; LINEBREAK_NOBREAK, LINEBREAK_INSIDEACHAR and LINEBREAK_INDETERMINATE (the end of a
 * text that does not end in a line break) are neither.
 *
 * The language goes to libunibreak as it is handed in. libunibreak matches its start against "zh", "ja" and "ko",
 * where ambiguous characters break as ideographs, and its end against "-strict", where small kana do not start a line.
 */
final class UnibreakLineBreaker implements LineBreaker
{
    /** @throws TypographyException When ext-unibreak is not loaded. */
    public function __construct()
    {
        self::require();
        init_linebreak();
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
        $length = strlen($text);
        if ($into->length < $length) {
            throw new TypographyException("Break memory holds {$into->length} bytes; the text has {$length}.");
        }
        if ($length > 0 && $into->address === 0) {
            throw new TypographyException("Break memory for a text of {$length} bytes has no address.");
        }
        set_linebreaks_utf8($text, $length, $language, $into->address);

        return new BreakValues(LINEBREAK_ALLOWBREAK, LINEBREAK_MUSTBREAK);
    }
}
