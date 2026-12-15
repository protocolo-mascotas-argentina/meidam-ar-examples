<?php

declare(strict_types=1);

namespace MeidamAr\Examples\Tests\Exchange\V0_3_0;

use MeidamAr\Examples\Exchange\V0_3_0\FoundCaseLocation;
use MeidamAr\Examples\Exchange\V0_3_0\LocationDetail;
use MeidamAr\Examples\Tests\Support\Spec;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FoundCaseLocationTest extends TestCase
{
    private const SAMPLE = [
        'country' => 'AR',
        'state' => 'Jujuy',
        'city' => ' Perico ',
        'zone' => 'Barrio inventado',
        'postal_code' => 'Y4608ABC',
        'street' => 'Calle inventada 123',
        'lat' => -24.381234,
        'lng' => -65.111739,
    ];

    private const LOCALITY = [
        'country' => 'AR',
        'state' => 'Jujuy',
        'city' => 'Perico',
        'zone' => 'Barrio inventado',
        'postal_code' => 'Y4608',
    ];

    public function test_the_cited_clauses_are_in_the_specification(): void
    {
        $exchange = Spec::exchange('0.3.0');

        $this->assertSame('POST', $exchange['endpoints'][6]['method']);
        $this->assertSame('/cases', $exchange['endpoints'][6]['path']);
        $this->assertStringContainsString('location trae lat y lng, o state y city', $exchange['endpoints'][6]['description']);
        $this->assertStringStartsWith('Publicar casos en otra plataforma (cases:write) solo con el consentimiento', $exchange['obligations'][10]);
        $this->assertStringStartsWith('No compartir casos cuyos responsables se opusieron', $exchange['obligations'][4]);
    }

    public function test_the_provinces_are_the_ones_in_the_schema(): void
    {
        $schema = json_decode((string) file_get_contents(Spec::path('dist/standard/0.3.0/pet.schema.json')), true, flags: JSON_THROW_ON_ERROR);
        $states = array_column($schema['$defs']['location']['properties']['state']['oneOf'], 'const');

        $this->assertSame($states, array_keys(FoundCaseLocation::PROVINCES));
        $this->assertCount(24, array_unique(FoundCaseLocation::PROVINCES));
    }

    public function test_by_default_it_shares_the_locality_and_the_rounded_point(): void
    {
        $this->assertSame(
            self::LOCALITY + ['lat' => -24.381, 'lng' => -65.112],
            FoundCaseLocation::prepare(self::SAMPLE),
        );
    }

    public function test_it_can_share_only_the_locality(): void
    {
        $this->assertSame(self::LOCALITY, FoundCaseLocation::prepare(self::SAMPLE, LocationDetail::Locality));
    }

    public function test_it_never_shares_the_street(): void
    {
        foreach (LocationDetail::cases() as $detail) {
            $this->assertArrayNotHasKey('street', FoundCaseLocation::prepare(self::SAMPLE, $detail));
        }
    }

    /**
     * @return iterable<string, array{mixed, mixed}>
     */
    public static function pointsOutsideArgentina(): iterable
    {
        yield 'isla Null (0,0)' => [0, 0];
        yield 'ejes invertidos' => [-65.111739, -24.381234];
        yield 'Londres' => [51.5, -0.12];
        yield 'Antártida' => [-64.2, -56.6];
        yield 'mitad del par' => [-24.381234, null];
        yield 'texto' => ['-24.38', '-65.11'];
        yield 'no es un número' => [NAN, -65.111739];
        yield 'infinito' => [-24.381234, -INF];
    }

    #[DataProvider('pointsOutsideArgentina')]
    public function test_a_point_outside_argentina_or_incomplete_is_never_shared(mixed $lat, mixed $lng): void
    {
        $this->assertSame(self::LOCALITY, FoundCaseLocation::prepare(['lat' => $lat, 'lng' => $lng] + self::SAMPLE));
    }

    /**
     * @return iterable<string, array{float, float}>
     */
    public static function pointsInArgentina(): iterable
    {
        yield 'La Quiaca, extremo norte' => [-22.105, -65.597];
        yield 'Ushuaia' => [-54.801, -68.303];
        yield 'Bernardo de Irigoyen, extremo este' => [-26.255, -53.646];
        yield 'Malvinas' => [-51.692, -57.858];
        yield 'Hielos continentales, extremo oeste' => [-49.3, -73.5];
    }

    #[DataProvider('pointsInArgentina')]
    public function test_a_point_in_argentina_is_shared(float $lat, float $lng): void
    {
        $this->assertTrue(FoundCaseLocation::inArgentina($lat, $lng));
    }

    public function test_without_a_city_it_still_shares_a_point(): void
    {
        $this->assertSame(
            ['country' => 'AR', 'state' => 'Jujuy', 'lat' => -24.381, 'lng' => -65.112],
            FoundCaseLocation::prepare(['state' => 'Jujuy', 'lat' => -24.381234, 'lng' => -65.111739]),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, LocationDetail}>
     */
    public static function unsendable(): iterable
    {
        yield 'ni ciudad ni punto' => [['state' => 'Jujuy'], LocationDetail::Point];
        yield 'punto pero sin permiso para mandarlo' => [['state' => 'Jujuy', 'lat' => -24.381, 'lng' => -65.112], LocationDetail::Locality];
        yield 'ciudad en blanco' => [['state' => 'Jujuy', 'city' => '   '], LocationDetail::Point];
        yield 'ciudad más larga que el esquema' => [['state' => 'Jujuy', 'city' => str_repeat('x', 51)], LocationDetail::Locality];
        yield 'provincia desconocida' => [['state' => 'Narnia', 'city' => 'Perico'], LocationDetail::Point];
        yield 'sin provincia' => [['city' => 'Perico'], LocationDetail::Point];
        yield 'otro país' => [['country' => 'CL', 'state' => 'Jujuy', 'city' => 'Perico'], LocationDetail::Point];
    }

    /**
     * @param  array<string, mixed>  $location
     */
    #[DataProvider('unsendable')]
    public function test_it_returns_null_when_post_cases_could_not_take_it(array $location, LocationDetail $detail): void
    {
        $this->assertNull(FoundCaseLocation::prepare($location, $detail));
    }

    public function test_country_is_always_ar_and_read_without_case(): void
    {
        $this->assertSame('AR', FoundCaseLocation::prepare(['country' => 'ar'] + self::SAMPLE)['country']);
        $this->assertSame('AR', FoundCaseLocation::prepare(['country' => null] + self::SAMPLE)['country']);
    }

    /**
     * @return iterable<string, array{mixed, string, string|null}>
     */
    public static function postalCodes(): iterable
    {
        yield 'cuatro dígitos' => ['4608', 'Jujuy', '4608'];
        yield 'letra y cuatro dígitos' => ['Y4608', 'Jujuy', 'Y4608'];
        yield 'CPA completo se recorta' => ['Y4608ABC', 'Jujuy', 'Y4608'];
        yield 'minúsculas y espacios' => [' b 1826 ', 'Buenos Aires', 'B1826'];
        yield 'letra de otra provincia' => ['B1826', 'Jujuy', null];
        yield 'formato desconocido' => ['46080', 'Jujuy', null];
        yield 'no es texto' => [4608, 'Jujuy', null];
    }

    #[DataProvider('postalCodes')]
    public function test_postal_codes_follow_the_standard_and_the_province(mixed $given, string $state, ?string $expected): void
    {
        $this->assertSame($expected, FoundCaseLocation::postalCode($given, $state));
    }

    public function test_it_does_not_change_the_input(): void
    {
        $location = self::SAMPLE;

        FoundCaseLocation::prepare($location);

        $this->assertSame(self::SAMPLE, $location);
    }

    public function test_every_result_is_a_valid_location(): void
    {
        foreach (LocationDetail::cases() as $detail) {
            $this->assertSame([], Spec::errors(FoundCaseLocation::prepare(self::SAMPLE, $detail), '0.3.0', '#/$defs/location'));
        }
    }
}
