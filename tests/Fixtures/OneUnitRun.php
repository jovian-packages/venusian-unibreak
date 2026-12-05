<?php

declare(strict_types=1);

namespace Jovian\Typography\Unibreak\Tests\Fixtures;

use Surface\Contracts\Typography\ShapedRun;
use Surface\NutsAndBolts\ShapedMemory;

/**
 * A shaped run of a whole paragraph with one glyph for each byte, glyph $i from byte $i, each one drawing unit wide:
 * a line's width is how many bytes it holds. Its memory is ext-posi's, laid out as ShapedMemory says.
 */
final class OneUnitRun implements ShapedRun
{
    private readonly ShapedMemory $memory;

    public function __construct(private readonly int $length)
    {
        $memory = new PosiMemory($length * 4 * 3 + 4);
        $clusters = $memory->address + $length * 4;
        $advances = $memory->address + $length * 8;
        $zeros = $memory->address + $length * 12;   // one 0, read with a step of 0 as every y advance and every offset
        posi_mem_write($memory->address, pack('l', 0), $length * 12);
        if ($length > 0) {
            posi_mem_write($memory->address, pack('L*', ...array_fill(0, $length, 1)));
            posi_mem_write($memory->address, pack('L*', ...range(0, $length - 1)), $length * 4);
            posi_mem_write($memory->address, pack('l*', ...array_fill(0, $length, 1)), $length * 8);
        }
        $this->memory = new ShapedMemory(
            $length,
            $memory->address, 4,
            $clusters, 4,
            $advances, 4,
            $zeros, 0,
            $zeros, 0,
            $zeros, 0,
            1,
            $memory,
        );
    }

    public function from(): int
    {
        return 0;
    }

    public function to(): int
    {
        return $this->length;
    }

    public function count(): int
    {
        return $this->length;
    }

    public function memory(): ShapedMemory
    {
        return $this->memory;
    }
}
