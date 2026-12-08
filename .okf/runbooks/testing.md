---
type: Runbook
title: Testing
description: Pest suite on text the tests hold and Unicode's line breaking test file, into memory from ext-posi; a workbench with a path repository to topside; Mac, gaming PC and CI.
resource: tests/
tags: [unibreak, pest]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-07T12:00:00-05:00 }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: memory
    resource: tests/Fixtures/PosiMemory.php
    title: PosiMemory
  - id: run
    resource: tests/Fixtures/OneUnitRun.php
    title: OneUnitRun
  - id: unicode
    resource: tests/Fixtures/LineBreakTestFile.php
    title: LineBreakTestFile
  - id: ci
    resource: .github/workflows/tests.yml
    title: tests.yml
---
# Steps
* No data installed is needed: each test holds its text, and the expected bytes are libunibreak's own, from a direct `set_linebreaks_utf8()` call or written in the test. The suite stops loudly without ext-unibreak.[^pest] The break memory is ext-posi's, filled with `0xEE` first so a byte not written shows, and read back with `posi_mem_read` (`breakMemory()` and `bytesOf()` in `tests/Pest.php`; `PosiMemory` frees it).[^memory] Without ext-posi those cases are skipped with a message naming it.
* `UnicodeLineBreakTest` runs Unicode's line breaking test file through `breaks()`, as libunibreak's own suite runs it: the language `-strict`, which resolves CJ as NS as the file does, and Unicode's ÷ read as the may or must value at the last byte of the code point before it. `LineBreakTestFile` picks the file by `UNIBREAK_VERSION`: LineBreakTest-15.0.0 for libunibreak 5.1 to 7.0, LineBreakTest-17.0.0 for 8.0, both kept gzipped in `tests/Unicode`, byte for byte unicode.org's and libunibreak's own copies. It leaves out the lines that release's `src/test_skips.h` skips, with libunibreak's reasons; another libunibreak stops the test with a message to record it. On 5.1, the lines that fail with no skips are exactly the 59 it lists.[^unicode]
* `UnibreakCaretTest` runs Unicode's GraphemeBreakTest and WordBreakTest through `stops()` and `words()`, every case, at the Unicode version `LineBreakTestFile` picks, and checks that an empty text writes nothing before its memory.
* The driver's test boots a framework core with topside's providers and this package's, from `venusian/framework`, a dev requirement. One case has topside's `php` typesetter make the memory and fit lines over it, against `OneUnitRun`, a run of one glyph a byte, each one unit wide, so a line's width is its bytes; it needs ext-ffi.[^run]
* Workbench, never the repo root: copy the package without `vendor/`, `.git` and lock files to a temporary directory; there, `composer config repositories.topside '{"type": "path", "url": "<dev>/venusian/topside"}'`, then `composer update` with a PHP that loads ext-unibreak (`php84 /opt/homebrew/bin/composer update`).
* Mac: `XDEBUG_MODE=off php84 -d memory_limit=128M vendor/bin/pest`, then `zhp`. ext-unibreak goes into both with its `install-macos.sh`.
* Gaming PC: ship a fresh clone of HEAD and of topside in the same layout (`~/typo-pkgs/jovian/venusian-unibreak`, `~/typo-pkgs/venusian/topside`), packed with `COPYFILE_DISABLE=1 tar --no-mac-metadata --no-xattrs`; build ext-unibreak there from its current source; the same workbench, path repository relative.
* After: delete the workbench. The repo keeps no `vendor/` and no lock file.
* CI: `tests.yml` builds ext-unibreak from `php-io-extensions/unibreak` (branch `0.11.x`) against Ubuntu 24.04's libunibreak 5.1, builds ext-posi from `php-io-extensions/posi`, clones `VenusianPHP/topside` beside the checkout as a path repository, and runs the suite on PHP 8.4 and 8.5.[^ci]
* A test names the behaviour it protects. Break that logic once before trusting the test; when a break is tried on built code, check that an unbroken baseline passes in the same harness first.

[^pest]: tests/Pest.php
[^memory]: PosiMemory
[^run]: OneUnitRun
[^unicode]: LineBreakTestFile
[^ci]: tests.yml
