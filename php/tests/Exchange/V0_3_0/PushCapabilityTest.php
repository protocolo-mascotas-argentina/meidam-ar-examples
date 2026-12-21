<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Tests\Exchange\V0_3_0;

use MeidamAr\Examples\Exchange\V0_3_0\PushCapability;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PushCapabilityTest extends TestCase
{
    public static function discoveryCases(): iterable
    {
        $path = dirname(__DIR__, 4) . '/fixtures/push-capability-0.3.0.json';
        $cases = json_decode(file_get_contents($path), false, 512, JSON_THROW_ON_ERROR);
        foreach ($cases as $case) {
            yield $case->name => [$case->discovery, $case->expected];
        }
    }

    #[DataProvider('discoveryCases')]
    public function testOnlyAdvertisesTheOptionalCapabilityFor030(mixed $discovery, bool $expected): void
    {
        $this->assertSame($expected, PushCapability::isAdvertised($discovery));
    }
}
