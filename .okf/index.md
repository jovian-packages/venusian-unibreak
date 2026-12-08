---
okf_version: "0.2"
---

# jovian/venusian-unibreak

* [Breaker](architecture/breaker.md) - UnibreakLineBreaker hands a whole paragraph to libunibreak's set_linebreaks_utf8() with the typesetter's BreakMemory, in one call, and answers LINEBREAK_ALLOWBREAK and LINEBREAK_MUSTBREAK as the values it wrote; caret stops and words the same way, by set_graphemebreaks_utf8() and set_wordbreaks_utf8().

# Runbooks

* [Testing](runbooks/testing.md) - Text held by the tests, memory from ext-posi; Unicode's line breaking test file at the libunibreak's Unicode version, with its release's own skips; topside's php typesetter fitting lines over the breaks; a workbench with a path repository to topside; php84, zhp, the gaming PC; CI.
