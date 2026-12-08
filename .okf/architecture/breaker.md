---
type: Module
title: Breaker
description: UnibreakLineBreakerDriver and UnibreakLineBreaker, Typography's unibreak line breaker.
resource: src/UnibreakLineBreaker.php
tags: [unibreak, typography, line-breaking]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-07T12:00:00-05:00 }
sources:
  - id: breaker
    resource: src/UnibreakLineBreaker.php
    title: UnibreakLineBreaker
  - id: driver
    resource: src/UnibreakLineBreakerDriver.php
    title: UnibreakLineBreakerDriver
  - id: provider
    resource: src/Providers/VenusianUnibreakServiceProvider.php
    title: VenusianUnibreakServiceProvider
---

# Driver

Registered as `unibreak` on `app('typography.breakers')`, on every PHP.[^provider] The driver refuses to be made where ext-unibreak is not loaded: `UnibreakLineBreaker::require()` throws "The 'unibreak' line breaker needs ext-unibreak, which this PHP has not loaded." It answers one `UnibreakLineBreaker`, made on first use, whose constructor calls `init_linebreak()`, `init_graphemebreak()` and `init_wordbreak()` once.[^driver][^breaker]

# Breaking

`breaks($text, $language, $into)`: a `BreakMemory` with fewer bytes than `strlen($text)` → "Break memory holds <n> bytes; the text has <m>."; one with bytes and address 0 for a text with bytes → "Break memory for a text of <m> bytes has no address." Both are `TypographyException`s, since libunibreak writes `len` bytes at the address with no bound of its own. Then one call, `set_linebreaks_utf8($text, strlen($text), $language, $into->address)`, and `new BreakValues(LINEBREAK_ALLOWBREAK, LINEBREAK_MUSTBREAK)`: may 1, must 0. Bytes past the text are not written. An empty text is a call of length 0, which writes nothing.[^breaker]

The language is not changed. libunibreak 5.1 and later reads it against its own tags: a start of `zh`, `ja` or `ko` makes ambiguous characters (U+2460) break as ideographs, and an end of `-strict` makes small kana (U+3041) non-starters. The comparison is case-sensitive.

# Caret stops and words

`stops()` and `words()`, topside's `CaretBreaker`: a text that is not UTF-8 → "A text to break is UTF-8.", then the memory refusals of `breaks()`; then one call, `set_graphemebreaks_utf8()` or `set_wordbreaks_utf8()`, with the same arguments, answering `GRAPHEMEBREAK_BREAK` or `WORDBREAK_BREAK`, both 0. An empty text is not handed to `set_graphemebreaks_utf8()`: libunibreak 5.1 and 8.0 write `GRAPHEMEBREAK_BREAK` at the byte before the end of any text, which for an empty one is the byte before the memory (SIGSEGV at address 0).[^breaker]

# Measured

libunibreak 8.0 (Homebrew):

* `"ab cd\nef"` with `und`: `2 2 1 2 2 0 2 4`, the last `LINEBREAK_INDETERMINATE`.
* Between two U+2460: `LINEBREAK_NOBREAK` for `null`, `und`, `en` and `ZH`; `LINEBREAK_ALLOWBREAK` for `zh`, `zh-Hant`, `zh_TW`, `zhx`, `ja`, `ja-JP` and `ko`.
* Between two U+3041: `LINEBREAK_NOBREAK` for `ja-strict` and `ja-JP-strict`, `LINEBREAK_ALLOWBREAK` for every tag above.
* `"one two-three\u{2028}four"` with `en`: may on bytes 3 and 7, must on byte 15, the last byte of U+2028.

[^breaker]: UnibreakLineBreaker
[^driver]: UnibreakLineBreakerDriver
[^provider]: VenusianUnibreakServiceProvider
