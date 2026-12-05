<?php

declare(strict_types=1);

use Jovian\Typography\Unibreak\UnibreakLineBreaker;
use Surface\Contracts\Typography\TypographyException;
use Surface\NutsAndBolts\BreakMemory;

it('writes libunibreak\'s break for each byte of the text into the memory it is handed, in one call', function (): void {
    $memory = breakMemory(8);
    (new UnibreakLineBreaker())->breaks("ab cd\nef", 'und', $memory);

    $direct = posi_mem_alloc(8);
    set_linebreaks_utf8("ab cd\nef", 8, 'und', $direct);
    $expected = array_values(unpack('C*', posi_mem_read($direct, 8)));
    posi_mem_free($direct);

    expect(bytesOf($memory))->toBe($expected)
        ->and(bytesOf($memory))->toBe([
            LINEBREAK_NOBREAK, LINEBREAK_NOBREAK, LINEBREAK_ALLOWBREAK, LINEBREAK_NOBREAK,
            LINEBREAK_NOBREAK, LINEBREAK_MUSTBREAK, LINEBREAK_NOBREAK, LINEBREAK_INDETERMINATE,
        ]);
});

it('answers LINEBREAK_ALLOWBREAK as may and LINEBREAK_MUSTBREAK as must', function (): void {
    $values = (new UnibreakLineBreaker())->breaks('ab', 'und', breakMemory(2));

    expect($values->may)->toBe(LINEBREAK_ALLOWBREAK)
        ->and($values->must)->toBe(LINEBREAK_MUSTBREAK);
});

it('marks the bytes inside a character as neither may nor must', function (): void {
    $memory = breakMemory(7);
    $values = (new UnibreakLineBreaker())->breaks("\u{E9} \u{6F22}x", 'und', $memory);
    $bytes = bytesOf($memory);

    expect([$bytes[0], $bytes[3], $bytes[4]])->toBe([LINEBREAK_INSIDEACHAR, LINEBREAK_INSIDEACHAR, LINEBREAK_INSIDEACHAR])
        ->and(array_intersect([$bytes[0], $bytes[3], $bytes[4]], [$values->may, $values->must]))->toBe([])
        ->and($bytes[2])->toBe($values->may);
});

it('hands libunibreak the language as given', function (string $language, int $between): void {
    // U+2460 is ambiguous: it breaks as an ideograph only for Chinese, Japanese or Korean.
    $memory = breakMemory(6);
    (new UnibreakLineBreaker())->breaks("\u{2460}\u{2460}", $language, $memory);

    expect(bytesOf($memory)[2])->toBe($between);
})->with([
    'und' => ['und', LINEBREAK_NOBREAK],
    'en' => ['en', LINEBREAK_NOBREAK],
    'zh' => ['zh', LINEBREAK_ALLOWBREAK],
    'zh-Hant' => ['zh-Hant', LINEBREAK_ALLOWBREAK],
    'ja-JP' => ['ja-JP', LINEBREAK_ALLOWBREAK],
]);

it('writes no byte past the text', function (): void {
    $memory = breakMemory(6, 0xEE);
    (new UnibreakLineBreaker())->breaks('ab c', 'und', $memory);

    expect(array_slice(bytesOf($memory), 4))->toBe([0xEE, 0xEE]);
});

it('writes nothing for an empty text', function (): void {
    $values = (new UnibreakLineBreaker())->breaks('', 'und', new BreakMemory(0, 0, new stdClass()));

    expect($values->may)->toBe(LINEBREAK_ALLOWBREAK);
});

it('refuses memory that holds fewer bytes than the text', function (): void {
    expect(fn () => (new UnibreakLineBreaker())->breaks('abcd', 'und', breakMemory(3)))
        ->toThrow(TypographyException::class, 'Break memory holds 3 bytes; the text has 4.');
});

it('refuses memory with bytes and no address', function (): void {
    expect(fn () => (new UnibreakLineBreaker())->breaks('ab', 'und', new BreakMemory(0, 2, new stdClass())))
        ->toThrow(TypographyException::class, 'Break memory for a text of 2 bytes has no address.');
});
