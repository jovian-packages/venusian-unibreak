# Agent guidance — jovian/venusian-unibreak

1. **Read [`.okf/index.md`](.okf/index.md) first.** Open only the concepts the change touches.
2. **The contract is Topside's** (`Surface\Contracts\Typography\LineBreaker`, `Surface\NutsAndBolts\BreakMemory`, `BreakValues`, `Surface\Typography\Breakers\LineBreakerDriver`). Ask before assuming a change to it.
3. **libunibreak's answer, not another breaker's.** Every break point is what libunibreak writes for the text and the language. Nothing here is made to match ICU, topside's own breakers or any other. The language goes to libunibreak as it is handed in; the values it writes, `LINEBREAK_INDETERMINATE` at the end of a text among them, reach the typesetter as libunibreak writes them.
4. **Memory is the typesetter's.** `set_linebreaks_utf8()` writes into the `BreakMemory` it is handed, in one call for a paragraph. This package makes no memory, copies none and reads none back; it refuses memory libunibreak would write past.
5. **Dependencies:** `venusian/topside` and `ext-unibreak` only. Never another jovian package or Lustrous, not even in tests; ext-posi is the suite's alone, to give the memory and read it back. No FFI.
6. **Tests** break text with the libunibreak the extension is built against, and check the bytes and the values against libunibreak's own call. A test names the behaviour it protects and fails when that logic is broken. Run them as [`.okf/runbooks/testing.md`](.okf/runbooks/testing.md) says: in a workbench, never the repo root.
7. **Leave nothing behind.** No `vendor/`, lock file, `composer.dev.json` or scratch file stays in the repo after a run; `.gitignore` hiding it does not make it gone.
8. **House files travel with the code.** A change that alters behaviour updates `README.md`, the `.okf` concept it touches (bump `generated.at`), `.okf/log.md`, and `SECURITY.md` when what the package reads or writes changes. `.github/workflows/tests.yml` runs the suite on GitHub.
9. **Version** 0.11.0, the framework's line. ext-unibreak must have `init_linebreak`, `set_linebreaks_utf8` with `brks` as an address, and the `LINEBREAK_*` constants.
