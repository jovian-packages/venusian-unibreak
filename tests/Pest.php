<?php

declare(strict_types=1);

use Jovian\Typography\Unibreak\Tests\Fixtures\PosiMemory;
use Surface\NutsAndBolts\BreakMemory;

/*
 * The suite breaks text with the libunibreak ext-unibreak is built against, into memory ext-posi gives, and reads
 * the bytes back there. Without ext-unibreak it stops here; without ext-posi its cases are skipped.
 */
if (! extension_loaded('unibreak')) {
    throw new RuntimeException('ext-unibreak is not loaded: build and enable php-io-extensions/unibreak for this PHP.');
}

uses()->beforeEach(fn () => extension_loaded('posi') || test()->markTestSkipped('needs ext-posi for the memory the breaks are written into'))->in(__DIR__);

/** Break memory of $length bytes from ext-posi, each byte $fill, freed when nothing holds it. */
function breakMemory(int $length, int $fill = 0xEE): BreakMemory
{
    $memory = new PosiMemory($length);
    posi_mem_write($memory->address, str_repeat(chr($fill), $length));

    return new BreakMemory($memory->address, $length, $memory);
}

/**
 * The bytes of a BreakMemory, one integer each.
 *
 * @return list<int>
 */
function bytesOf(BreakMemory $memory): array
{
    return $memory->length === 0 ? [] : array_values(unpack('C*', posi_mem_read($memory->address, $memory->length)));
}
