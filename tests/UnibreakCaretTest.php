<?php

declare(strict_types=1);

use Jovian\Typography\Unibreak\Tests\Fixtures\LineBreakTestFile;
use Jovian\Typography\Unibreak\UnibreakLineBreaker;
use Surface\Contracts\Typography\TypographyException;
use Surface\NutsAndBolts\BreakMemory;

/*
 * The caret stops and word boundaries: Unicode's grapheme cluster and word test files, at the Unicode version the
 * libunibreak in use is tested against, every case, as no release's src/test_skips.h skips one; then what is written for
 * a text, and the refusals.
 */
it('divides each case of Unicode\'s test file as the file does', function (string $call, string $file): void {
    $unicode = LineBreakTestFile::forLibunibreak(UNIBREAK_VERSION)->unicode;
    $handle = gzopen(__DIR__."/Unicode/{$file}-{$unicode}.txt.gz", 'rb');
    $breaker = new UnibreakLineBreaker();
    $cases = 0;
    $failures = [];
    for ($number = 1; ($line = gzgets($handle)) !== false; $number++) {
        $data = trim(explode('#', $line, 2)[0]);
        if ($data === '') {
            continue;
        }
        $tokens = preg_split('/\s+/', $data);
        $text = '';
        $expected = [];
        for ($i = 1; $i < count($tokens); $i += 2) {
            $character = mb_chr(hexdec($tokens[$i]), 'UTF-8');
            $text .= $character;
            array_push($expected, ...array_fill(0, strlen($character) - 1, false));
            $expected[] = $tokens[$i + 1] === '÷';
        }
        $memory = breakMemory(strlen($text));
        $value = $breaker->{$call}($text, 'und', $memory);
        if (array_map(static fn (int $byte): bool => $byte === $value, bytesOf($memory)) !== $expected) {
            $failures[] = "line {$number}: {$data}";
        }
        $cases++;
    }
    gzclose($handle);

    expect($cases)->toBeGreaterThan(0)
        ->and($failures)->toBe([]);
})->with([
    'grapheme clusters' => ['stops', 'GraphemeBreakTest'],
    'words' => ['words', 'WordBreakTest'],
]);

it('writes libunibreak\'s grapheme breaks, and answers GRAPHEMEBREAK_BREAK', function (): void {
    $memory = breakMemory(7);

    expect((new UnibreakLineBreaker())->stops("e\u{301}a\r\nb", 'und', $memory))->toBe(GRAPHEMEBREAK_BREAK)
        ->and(bytesOf($memory))->toBe([
            GRAPHEMEBREAK_NOBREAK, GRAPHEMEBREAK_INSIDEACHAR, GRAPHEMEBREAK_BREAK, GRAPHEMEBREAK_BREAK,
            GRAPHEMEBREAK_NOBREAK, GRAPHEMEBREAK_BREAK, GRAPHEMEBREAK_BREAK,
        ]);
});

it('writes libunibreak\'s word breaks, and answers WORDBREAK_BREAK', function (): void {
    $memory = breakMemory(4);

    expect((new UnibreakLineBreaker())->words('a  b', 'und', $memory))->toBe(WORDBREAK_BREAK)
        ->and(bytesOf($memory))->toBe([WORDBREAK_BREAK, WORDBREAK_NOBREAK, WORDBREAK_BREAK, WORDBREAK_BREAK]);
});

it('writes no byte past the text, and nothing for an empty one', function (string $call): void {
    $memory = breakMemory(4, 0xEE);
    $breaker = new UnibreakLineBreaker();
    $breaker->{$call}('ab', 'und', $memory);
    $breaker->{$call}('', 'und', new BreakMemory(0, 0, new stdClass()));

    expect(array_slice(bytesOf($memory), 2))->toBe([0xEE, 0xEE]);
})->with(['stops', 'words']);

it('writes nothing before the memory for an empty text', function (string $call): void {
    $memory = breakMemory(4, 0xEE);
    (new UnibreakLineBreaker())->{$call}('', 'und', new BreakMemory($memory->address + 2, 0, $memory));

    expect(bytesOf($memory))->toBe([0xEE, 0xEE, 0xEE, 0xEE]);
})->with(['stops', 'words']);

it('refuses a text that is not UTF-8, and memory that does not hold it', function (string $call): void {
    $breaker = new UnibreakLineBreaker();

    expect(fn () => $breaker->{$call}("a\xFF", 'und', breakMemory(2)))->toThrow(TypographyException::class, 'A text to break is UTF-8.')
        ->and(fn () => $breaker->{$call}('abcd', 'und', breakMemory(3)))->toThrow(TypographyException::class, 'Break memory holds 3 bytes; the text has 4.')
        ->and(fn () => $breaker->{$call}('ab', 'und', new BreakMemory(0, 2, new stdClass())))->toThrow(TypographyException::class, 'Break memory for a text of 2 bytes has no address.');
})->with(['stops', 'words']);
