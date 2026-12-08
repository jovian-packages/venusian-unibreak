<?php

declare(strict_types=1);

use Jovian\Typography\Unibreak\Providers\VenusianUnibreakServiceProvider;
use Jovian\Typography\Unibreak\Tests\Fixtures\OneUnitRun;
use Jovian\Typography\Unibreak\UnibreakLineBreaker;
use Jovian\Typography\Unibreak\UnibreakLineBreakerDriver;
use Surface\Core\Providers\TopsideServiceProvider;
use Voyager\Config\Repository;
use Voyager\Core\RenderedInstance;

/** A booted framework core with topside's providers and this package's, reading the given typography config. */
function core(array $typography): RenderedInstance
{
    $app = new RenderedInstance(sys_get_temp_dir());
    $app->registerInstance('config', new Repository([
        'app' => ['name' => 'venusian-unibreak-tests'],
        'main' => ['title' => 'Unibreak Tests'],
        'typography' => $typography,
    ]));
    $app->register(TopsideServiceProvider::class);
    $app->register(VenusianUnibreakServiceProvider::class);
    $app->boot();

    return $app;
}

it('registers \'unibreak\' on the line breakers manager, handing out one unibreak breaker', function (): void {
    $driver = core(['breaker' => 'unibreak'])->make('typography.breakers')->driver();

    expect($driver)->toBeInstanceOf(UnibreakLineBreakerDriver::class)
        ->and($driver->driver())->toBe('unibreak')
        ->and($driver->breaker())->toBeInstanceOf(UnibreakLineBreaker::class)
        ->and($driver->breaker())->toBe($driver->breaker());
});

it('writes into the memory topside\'s php typesetter makes, and fit() ends lines where libunibreak allows and requires', function (): void {
    $app = core(['breaker' => 'unibreak', 'typesetter' => 'php', 'rasterizer' => 'php']);
    $typesetter = $app->make('typography.typesetters')->driver();
    $breaker = $app->make('typography.breakers')->driver()->breaker();
    $text = "one two-three four\u{2028}five";   // U+2028 is a line separator: a line must end after it
    $length = strlen($text);

    $memory = $typesetter->breakMemory($length);
    $values = $breaker->breaks($text, 'und', $memory);

    // Each byte is one unit wide. At 13 units "one two-three " fits, 13 without the space that hangs at its end;
    // "four" and its separator end where the separator requires.
    expect($typesetter->fit($text, [new OneUnitRun($length)], $memory, $values, 13.0))->toBe([14, 21, $length]);
});

it('refuses with a TypographyException where ext-unibreak is not loaded', function (): void {
    // A PHP with no ini loads no extensions: the driver is made there.
    $script = 'require '.var_export(dirname(__DIR__).'/vendor/autoload.php', true).';'
        .'try { new Jovian\Typography\Unibreak\UnibreakLineBreakerDriver(); echo "made"; }'
        .' catch (Surface\Contracts\Typography\TypographyException $e) { echo "refused: ", $e->getMessage(); }';
    $process = proc_open([PHP_BINARY, '-n', '-r', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    proc_close($process);

    expect($output)->toBe("refused: The 'unibreak' line breaker needs ext-unibreak, which this PHP has not loaded.");
});
