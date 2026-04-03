<?php

declare( strict_types = 1 );

namespace Ocolin\TaranaTSP\Test\Integration;

use Ocolin\TaranaTSP\TaranaTSP;
use Ocolin\EasyEnv\Env;
use PHPUnit\Framework\TestCase;

class TaranaTSPIntegrationTest extends TestCase
{
    private static TaranaTSP $taranaTSP;

    public function testApiKey() : void
    {
        $output = self::$taranaTSP->request(
            endpoint: '/v0/health/api-key',
            method: 'GET'
        );
        $this->assertSame( 200, $output->status );
        $this->assertIsObject( $output );
        $this->assertObjectHasProperty( 'body', $output );
        $this->assertIsArray( $output->body );
        $this->assertArrayHasKey( 'status', $output->body );
        $this->assertSame( 'success', $output->body['status'] );
    }

    public static function setUpBeforeClass(): void
    {
        Env::load( files: __DIR__ . '/../../.env' );
        self::$taranaTSP = new TaranaTSP();
    }
}