<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Tests\Exchange\V0_3_0;

use MeidamAr\Examples\Exchange\V0_3_0\RetryDelay;
use MeidamAr\Examples\Tests\Support\Spec;
use PHPUnit\Framework\TestCase;

final class RetryDelayTest extends TestCase
{
    public function testInterpretsSecondsWithoutRoundingOrScheduling(): void
    {
        self::assertSame(429, array_column(Spec::exchange('0.3.0')['errors'], 'status', 'code')['rate-limited']);
        $cases = json_decode(file_get_contents(__DIR__.'/../../../../fixtures/retry-delay-0.3.0.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($cases as [$header, $expected]) {
            self::assertSame($expected, RetryDelay::seconds($header));
        }
    }
}
