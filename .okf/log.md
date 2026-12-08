# Log

## 2026-12-07

* **Caret stops and words**: `UnibreakLineBreaker` implements topside's `CaretBreaker`, over `set_graphemebreaks_utf8()` and `set_wordbreaks_utf8()`. An empty text is not handed to the first, which writes one byte before the memory for it. Unicode's grapheme and word test files at the libunibreak's Unicode version. 26 passed on Homebrew PHP 8.4 NTS and ZTS (8.0); not run on Linux. [breaker](architecture/breaker.md), [testing](runbooks/testing.md)

## 2026-12-05

* **Unicode's test file**: the breaker against LineBreakTest at the Unicode version of the libunibreak in use (15.0.0 for 5.1 to 7.0, 17.0.0 for 8.0), with the lines that release's own suite skips; `ext-mbstring` and `ext-zlib` in `require-dev`. The refusal for memory with no address now says so: "Break memory for a text of <m> bytes has no address." 16 passed on Homebrew PHP 8.4 NTS and ZTS (8.0, every case) and on Ubuntu 24.04 (5.1, every case but its 59), the file check broken first. [testing](runbooks/testing.md), [breaker](architecture/breaker.md)
* **0.11.0**: the `unibreak` line breaker for Topside's Typography, on ext-unibreak alone. `breaks()` hands a whole paragraph to `set_linebreaks_utf8()` with the typesetter's `BreakMemory`, in one call, and answers `LINEBREAK_ALLOWBREAK` as may and `LINEBREAK_MUSTBREAK` as must. The package makes no memory and reads none back. The language goes to libunibreak as given. [breaker](architecture/breaker.md)
* **Refusals**: memory with fewer bytes than the text, and memory with bytes and no address, since libunibreak writes the text's length at the address with no bound of its own; a driver made where ext-unibreak is not loaded. [breaker](architecture/breaker.md)
* **Tests**: the breaks checked against a direct `set_linebreaks_utf8()` call, into ext-posi memory, a test-only `require-dev` as in venusian-harfbuzz; the language cases at U+2460; topside's `php` typesetter making the memory and fitting lines over it, so `venusian/framework` is a dev requirement as in venusian-fontconfig. 15 passed on Homebrew PHP 8.4 NTS and ZTS (libunibreak 8.0) and on Ubuntu 24.04 (5.1), each piece broken once first. [testing](runbooks/testing.md)
* Created the bundle. README and SECURITY.md in the house style; `.github/workflows/tests.yml`. [testing](runbooks/testing.md)
