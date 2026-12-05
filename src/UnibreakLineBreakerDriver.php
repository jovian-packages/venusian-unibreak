<?php

namespace Jovian\Typography\Unibreak;

use Surface\Contracts\Typography\LineBreaker;
use Surface\Contracts\Typography\TypographyException;
use Surface\Typography\Breakers\LineBreakerDriver;

/** 'unibreak': Typography's line breaker answered by libunibreak through ext-unibreak. */
class UnibreakLineBreakerDriver extends LineBreakerDriver
{
    private ?UnibreakLineBreaker $breaker = null;

    /** @throws TypographyException When ext-unibreak is not loaded. */
    public function __construct()
    {
        UnibreakLineBreaker::require();
    }

    public function driver(): string
    {
        return 'unibreak';
    }

    public function breaker(): LineBreaker
    {
        return $this->breaker ??= new UnibreakLineBreaker();
    }
}
