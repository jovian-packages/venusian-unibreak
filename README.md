# jovian/venusian-unibreak

libunibreak for Venusian Topside's Typography: the `unibreak` line breaker. libunibreak finds where a line may end in a text, and where it must, by the Unicode line breaking algorithm (UAX #14). It writes one byte for each byte of a paragraph into the typesetter's memory, in one call.

## Requirements

- Linux or macOS, PHP 8.4+.
- [ext-unibreak](https://github.com/php-io-extensions/unibreak) 0.11 with `init_linebreak`, `init_graphemebreak`, `init_wordbreak`, `set_linebreaks_utf8`, `set_graphemebreaks_utf8` and `set_wordbreaks_utf8` writing to an address, and the `LINEBREAK_*`, `GRAPHEMEBREAK_*` and `WORDBREAK_*` constants, built against libunibreak 5.1 or later.
- The test suite also needs ext-posi, ext-ffi, ext-mbstring and ext-zlib, and the package does not. ext-posi gives the memory the breaks are written into and reads it back; it is in `require-dev` and `suggest`, never `require`. A test that needs it is skipped where it is not loaded. ext-ffi is for topside's `php` typesetter, which one test breaks a paragraph for. ext-mbstring and ext-zlib read Unicode's line breaking test file, kept gzipped, and make its text.

## Install

```bash
composer require jovian/venusian-unibreak
```

The provider registers `unibreak` on Typography's line breakers manager. Name it in `config/typography.php`:

```php
'breaker' => 'unibreak',
```

## Usage

Nothing changes in application code. A paragraph set with a width breaks where libunibreak allows:

```php
use Surface\Typography\Typography;

$text = Typography::set('A line may end after a hyphen in well-known, never inside 1,000.', Typography::font('body'), width: 320.0);
```

A breaker on its own, writing into memory a typesetter made:

```php
$typesetter = app('typography.typesetters')->driver();
$breaker = app('typography.breakers')->driver('unibreak')->breaker();

$text = "one two-three\u{2028}four";
$memory = $typesetter->breakMemory(strlen($text));
$values = $breaker->breaks($text, 'en', $memory);

$values->may;    // 1, LINEBREAK_ALLOWBREAK: written on the space after "one" and on the hyphen
$values->must;   // 0, LINEBREAK_MUSTBREAK: written on the last byte of U+2028
```

## Behaviour

- **One call a paragraph.** `breaks()` hands the whole text to `set_linebreaks_utf8()` with the `BreakMemory`'s address, and libunibreak writes one byte for each byte of the text there. Nothing is copied, and the package reads none of it back: the typesetter's `fit()` reads it where libunibreak wrote it.
- **The values are libunibreak's.** `LINEBREAK_ALLOWBREAK` is the `BreakValues`' may and `LINEBREAK_MUSTBREAK` its must. A byte inside a character is `LINEBREAK_INSIDEACHAR`, and the last byte of a text that does not end in a line break is `LINEBREAK_INDETERMINATE`; both are neither.
- **Caret stops and words.** `stops()` and `words()` write where a caret may stand and where a word ends the same way, by UAX #29, for a typeset text's carets, selections and words. Their values are `GRAPHEMEBREAK_BREAK` and `WORDBREAK_BREAK`.
- **The language** is handed to libunibreak as given. libunibreak breaks ambiguous characters as ideographs when the tag starts with `zh`, `ja` or `ko` (so `zh-Hant` and `ja-JP` do), and keeps small kana from starting a line when it ends in `-strict`. It compares case as written, so `ZH` is not Chinese to it. `und` and `en` take its defaults.
- **The Unicode version is libunibreak's.** libunibreak 8.0 breaks lines by Unicode 17.0; 5.1 to 7.0, Ubuntu 24.04's 5.1 and Debian trixie's 6.1 among them, by Unicode 15.0. A character newer than the library breaks as libunibreak's tables have it, and a release before 8.0 breaks some of Unicode's own cases otherwise, as its own suite records (see [Testing](#testing)).
- **`init_linebreak()`, `init_graphemebreak()` and `init_wordbreak()`** are called once, when the breaker is made, as libunibreak documents.
- **Refusals.** A `TypographyException` when ext-unibreak is not loaded, when a text for `stops()` or `words()` is not UTF-8, when the memory holds fewer bytes than the text, and when memory for a text with bytes has no address: libunibreak would write past it.

## Testing

See [.okf/runbooks/testing.md](.okf/runbooks/testing.md). The tests break text they hold, into memory from ext-posi, and need no data installed. Two run Unicode's grapheme cluster and word test files, and one runs Unicode's line breaking test file for the Unicode version the libunibreak in use breaks lines by, kept in `tests/Unicode`, through the breaker: every case but those that libunibreak release's own suite skips, which its `src/test_skips.h` names (59 lines at 5.1, 35 at 6.0 and 6.1, 1 at 7.0, none at 8.0).

## License

MIT. See [LICENSE](LICENSE).
