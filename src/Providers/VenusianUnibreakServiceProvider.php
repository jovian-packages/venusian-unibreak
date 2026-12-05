<?php

namespace Jovian\Typography\Unibreak\Providers;

use Jovian\Typography\Unibreak\UnibreakLineBreakerDriver;
use Voyager\NutsAndBolts\ServiceProvider;

class VenusianUnibreakServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        $this->registerTypographyDrivers();
    }

    /**
     * 'unibreak' on Typography's line breakers, picked by typography.breaker. It is registered on every PHP: picking
     * it where ext-unibreak is not loaded fails with a TypographyException that says so.
     */
    protected function registerTypographyDrivers(): void
    {
        app('typography.breakers')->extend('unibreak', fn () => new UnibreakLineBreakerDriver());
    }
}
