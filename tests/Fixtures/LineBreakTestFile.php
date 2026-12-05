<?php

declare(strict_types=1);

namespace Jovian\Typography\Unibreak\Tests\Fixtures;

use Generator;
use RuntimeException;

/**
 * The line breaking test file Unicode published for the Unicode version a libunibreak release breaks lines to, and the
 * lines of it that release's own suite skips. Each release's src/test_skips.h names its skips and why; they are copied
 * here as the release has them, line numbers of the file. libunibreak 5.1 to 7.0 test against LineBreakTest-15.0.0,
 * 8.0 against LineBreakTest-17.0.0.
 */
final class LineBreakTestFile
{
    /** @param array<int, string> $skips each skipped line of the file, and libunibreak's reason */
    private function __construct(public readonly string $unicode, public readonly array $skips) {}

    /** @throws RuntimeException When no file is recorded for this libunibreak. */
    public static function forLibunibreak(int $version): self
    {
        return match ($version) {
            0x0501 => new self('15.0.0', self::reasons([
                'Unable to tell LB30 East Asian symbols' => [125, 127, 815, 1331, 2189, 2191, 3567, 3739, 4081, 4083, 4425, 4427, 4597, 4599, 4645, 4647, 4943, 5459, 6489, 6491, 6663, 6833, 6835, 7005, 7007, 7177, 7179, 7604, 7610, 7611],
                'Use LB25: no regex tailoring as in Example 7' => [1161, 1163, 1165, 1167, 2873, 2875, 4473, 4475, 5109, 5111, 6149, 6151, 6153, 6155, 7477, 7486, 7491, 7576, 7577, 7578, 7579, 7580, 7581, 7583, 7584, 7585, 7586, 7587],
                'Unknown (XX) is treated as AL in this implementation' => [7681],
            ])),
            0x0600, 0x0601 => new self('15.0.0', self::reasons([
                'Use LB25: no regex tailoring as in Example 7' => [1161, 1163, 1165, 1167, 2873, 2875, 4425, 4427, 4473, 4475, 4597, 4599, 4645, 4647, 5109, 5111, 6149, 6151, 6153, 6155, 7477, 7486, 7491, 7576, 7577, 7578, 7579, 7580, 7581, 7583, 7584, 7585, 7586, 7587],
                'Unknown (XX) is treated as AL in this implementation' => [7681],
            ])),
            0x0700 => new self('15.0.0', self::reasons([
                'Unknown (XX) is treated as AL in this implementation' => [7681],
            ])),
            0x0800 => new self('17.0.0', []),
            default => throw new RuntimeException(sprintf(
                'No line breaking test file is recorded for libunibreak %d.%d: add the Unicode version its release tests against, and the lines its src/test_skips.h skips.',
                $version >> 8,
                $version & 0xFF,
            )),
        };
    }

    public function path(): string
    {
        return __DIR__."/../Unicode/LineBreakTest-{$this->unicode}.txt.gz";
    }

    /**
     * Each case the file holds and libunibreak's suite does not skip: its line, its code points, and for each code
     * point but the last whether Unicode has a break (÷) after it. The marks before the first code point and after
     * the last are not given: no line starts with a break, and a paragraph ends at its end.
     *
     * @return Generator<int, array{int, list<int>, list<bool>}>
     */
    public function cases(): Generator
    {
        $file = gzopen($this->path(), 'rb') ?: throw new RuntimeException("Cannot read {$this->path()}.");
        try {
            for ($number = 1; ($line = gzgets($file)) !== false; $number++) {
                $data = trim(explode('#', $line, 2)[0]);
                if ($data === '' || isset($this->skips[$number])) {
                    continue;
                }
                $tokens = preg_split('/\s+/', $data);
                $codepoints = [];
                $breaks = [];
                for ($i = 1; $i < count($tokens); $i += 2) {
                    $codepoints[] = hexdec($tokens[$i]);
                    $breaks[] = $tokens[$i + 1] === '÷';
                }
                array_pop($breaks);
                yield [$number, $codepoints, $breaks];
            }
        } finally {
            gzclose($file);
        }
    }

    /**
     * @param array<string, list<int>> $lines
     *
     * @return array<int, string>
     */
    private static function reasons(array $lines): array
    {
        $skips = [];
        foreach ($lines as $reason => $numbers) {
            foreach ($numbers as $number) {
                $skips[$number] = $reason;
            }
        }

        return $skips;
    }
}
