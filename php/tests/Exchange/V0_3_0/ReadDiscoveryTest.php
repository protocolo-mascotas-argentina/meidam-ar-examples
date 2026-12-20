<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Tests\Exchange\V0_3_0;

use MeidamAr\Examples\Exchange\V0_3_0\ReadDiscovery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReadDiscoveryTest extends TestCase
{
    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function discoveryCases(): iterable
    {
        yield 'ficha compatible' => [[], 'compatible'];
        yield 'capacidad anunciada no cambia la decisión' => [['capabilities' => ['cases:write']], 'compatible'];
        yield 'otro editor' => [['publisher' => 'otra.example'], 'publisher_mismatch'];
        yield 'falta editor' => [['publisher' => null], 'publisher_mismatch'];
        yield 'solo versión de intercambio coincide' => [['meidam_versions' => ['0.2.0']], 'incompatible'];
        yield 'solo versión de datos coincide' => [['protocol_versions' => ['0.4.0']], 'incompatible'];
        yield 'versión no es una lista' => [['protocol_versions' => '0.3.0'], 'incompatible'];
        yield 'falta versión de datos' => [['meidam_versions' => null], 'incompatible'];
    }

    #[DataProvider('discoveryCases')]
    public function test_discovery(array $changes, string $expected): void
    {
        $fixture = [
            'publisher' => 'origen.example',
            'protocol_versions' => ['0.2.0', '0.3.0'],
            'meidam_versions' => ['0.3.0'],
        ];
        self::assertSame($expected, ReadDiscovery::readDiscovery('origen.example', array_replace($fixture, $changes)));
    }

}
