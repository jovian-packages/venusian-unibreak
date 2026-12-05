<?php

declare(strict_types=1);

use Jovian\Typography\Unibreak\Tests\Fixtures\LineBreakTestFile;
use Jovian\Typography\Unibreak\UnibreakLineBreaker;

/*
 * Unicode's line breaking test file, at the Unicode version the libunibreak ext-unibreak is built against breaks to,
 * run through the breaker as libunibreak's own suite runs it: with the language "-strict", which resolves CJ as NS as
 * the file does, and with the lines that release's suite skips left out. Unicode's ÷ is a break the typesetter may or
 * must take: the value at the last byte of the code point before it is the BreakValues' may or must.
 */
it('breaks each case of Unicode\'s line breaking test file as the file does', function (): void {
    $file = LineBreakTestFile::forLibunibreak(UNIBREAK_VERSION);
    $breaker = new UnibreakLineBreaker();
    $cases = 0;
    $failures = [];
    foreach ($file->cases() as [$number, $codepoints, $breaks]) {
        $characters = array_map(fn (int $codepoint): string => mb_chr($codepoint, 'UTF-8'), $codepoints);
        $text = implode('', $characters);
        $memory = breakMemory(strlen($text));
        $values = $breaker->breaks($text, '-strict', $memory);
        $bytes = bytesOf($memory);
        $end = 0;
        foreach ($breaks as $i => $break) {
            $end += strlen($characters[$i]);
            $value = $bytes[$end - 1];
            if (($value === $values->may || $value === $values->must) !== $break) {
                $failures[] = sprintf('line %d, after code point %d: Unicode has %s, libunibreak wrote %d', $number, $i + 1, $break ? '÷' : '×', $value);
            }
        }
        $cases++;
    }

    expect($cases)->toBeGreaterThan(0)
        ->and($failures)->toBe([]);
});
