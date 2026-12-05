<?php

declare(strict_types=1);

namespace Jovian\Typography\Unibreak\Tests\Fixtures;

/** Memory from ext-posi, freed when nothing holds it: the owner of a BreakMemory or a ShapedMemory in the suite. */
final class PosiMemory
{
    public readonly int $address;

    public function __construct(int $bytes)
    {
        $this->address = $bytes === 0 ? 0 : posi_mem_alloc($bytes);
    }

    public function __destruct()
    {
        if ($this->address !== 0) {
            posi_mem_free($this->address);
        }
    }
}
