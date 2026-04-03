<?php

declare( strict_types = 1 );

namespace Ocolin\TaranaTSP\Tests\Unit;

use Exception;
use GuzzleHttp\ClientInterface;
use Ocolin\TaranaTSP\Response;
use Ocolin\TaranaTSP\TaranaTSP;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

#[AllowMockObjectsWithoutExpectations]
class TaranaTSPTest extends TestCase
{
    private string $tmpFile;

    private TaranaTSP $client;

    /** @var ClientInterface&MockObject */
    private ClientInterface $http;


/* SETUP
----------------------------------------------------------------------------- */

    /**
     * @throws Exception
     */
    protected function setUp() : void
    {
        $this->http = $this->createMock( ClientInterface::class );

        $this->tmpFile = tempnam( sys_get_temp_dir(), 'tsp_test_' );
        file_put_contents( $this->tmpFile, "rn.latitude,rn.longitude\n1.0,2.0" );

        $this->client = new TaranaTSP(
            token: 'test-token',
            host: 'https://api.tsp.taranawireless.com',
            http: $this->http
        );
    }

    protected function tearDown() : void
    {
        if( file_exists( $this->tmpFile )) { unlink( $this->tmpFile ); }
    }


/* HELPERS
----------------------------------------------------------------------------- */

    /**
     * Create a mock Guzzle response with given status and body.
     *
     * @param int $status
     * @param string $body
     * @param string $reason
     * @return ResponseInterface&MockObject
     */
    private function mockResponse(
        int $status = 200,
        string $body   = '{}',
        string $reason = 'OK'
    ) : ResponseInterface
    {
        $stream = $this->createMock( StreamInterface::class );
        $stream->method( 'getContents' )->willReturn( $body );

        $response = $this->createMock( ResponseInterface::class );
        $response->method( 'getStatusCode'  )->willReturn( $status );
        $response->method( 'getReasonPhrase')->willReturn( $reason );
        $response->method( 'getHeaders'     )->willReturn( [] );
        $response->method( 'getBody'        )->willReturn( $stream );

        return $response;
    }


/* CONSTRUCTOR
----------------------------------------------------------------------------- */

    public function testConstructorThrowsOnMissingToken() : void
    {
        unset( $_ENV['TARANA_TSP_API_TOKEN'] );
        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Missing API token.' );
        new TaranaTSP( token: null, host: 'https://api.tsp.taranawireless.com' );
    }


    public function testConstructorThrowsOnMissingHost() : void
    {
        unset( $_ENV['TARANA_TSP_API_HOST'] );
        $this->expectException( Exception::class );
        $this->expectExceptionMessage( 'Missing API host.' );
        new TaranaTSP( token: 'test-token', host: null );
    }


/* CHECK API KEY
----------------------------------------------------------------------------- */

    public function testCheckApiKeyCallsCorrectEndpoint() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/health/api-key',
                $this->callback( fn( $o ) => true )
            )
            ->willReturn( $this->mockResponse( body: '{"message":"test-operator"}' ));

        $response = $this->client->checkApiKey();

        $this->assertInstanceOf( Response::class, $response );
        $this->assertSame( 200, $response->status );
    }


/* FIND BNS WITH ISSUES
----------------------------------------------------------------------------- */

    public function testFindBnsWithIssuesDefaultsCsv() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/find/bns/issues',
                $this->callback( function( $options ) {
                    return isset( $options['query']['response_format'] )
                        && $options['query']['response_format'] === 'csv';
                })
            )
            ->willReturn( $this->mockResponse( body: 'bn,issue' ));

        $response = $this->client->findBnsWithIssues();

        $this->assertSame( 'csv', $response->format );
        $this->assertIsString( $response->body );
    }


    public function testFindBnsWithIssuesJsonFormat() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/find/bns/issues',
                $this->callback( function( $options ) {
                    return isset( $options['query']['response_format'] )
                        && $options['query']['response_format'] === 'json';
                })
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test","bn_list":[]}' ));

        $response = $this->client->findBnsWithIssues( format: 'json' );

        $this->assertSame( 'json', $response->format );
        $this->assertIsArray( $response->body );
    }


    public function testFindBnsWithIssuesSendsOperatorInBody() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/find/bns/issues',
                $this->callback( function( $options ) {
                    return isset( $options['form_params']['operator'] )
                        && $options['form_params']['operator'] === 'test-operator';
                })
            )
            ->willReturn( $this->mockResponse( body: 'bn,issue' ));

        $this->client->findBnsWithIssues( operator: 'test-operator' );
    }


    public function testFindBnsWithIssuesOmitsOperatorWhenNull() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/find/bns/issues',
                $this->callback( function( $options ) {
                    return !isset( $options['form_params']['operator'] );
                })
            )
            ->willReturn( $this->mockResponse( body: 'bn,issue' ));

        $this->client->findBnsWithIssues();
    }


/* PREDICT REPORT
----------------------------------------------------------------------------- */

    public function testPredictReportDefaultsDownloadFalse() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/report',
                $this->callback( function( $options ) {
                    return isset( $options['query']['download'] )
                        && $options['query']['download'] === false;
                })
            )
            ->willReturn( $this->mockResponse( body: 'date,result' ));

        $response = $this->client->predictReport();

        $this->assertSame( 'csv', $response->format );
    }


    public function testPredictReportDownloadTrueReturnsJson() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->willReturn( $this->mockResponse(
                body: '{"csv_url":"https://example.com/report.csv"}'
            ));

        $response = $this->client->predictReport( download: true );

        $this->assertSame( 'json', $response->format );
        $this->assertIsArray( $response->body );
    }


    public function testPredictReportSendsOptionalParams() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/report',
                $this->callback( function( $options ) {
                    return $options['query']['operator'] === 'test-op'
                        && $options['query']['days']     === 3
                        && $options['query']['options']  === 'test-option';
                })
            )
            ->willReturn( $this->mockResponse( body: 'date,result' ));

        $this->client->predictReport(
            operator: 'test-op',
            days: 3,
            options: 'test-option'
        );
    }


    public function testPredictReportOmitsNullParams() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/report',
                $this->callback( function( $options ) {
                    return !isset( $options['query']['operator'] )
                        && !isset( $options['query']['days'] )
                        && !isset( $options['query']['options'] );
                })
            )
            ->willReturn( $this->mockResponse( body: 'date,result' ));

        $this->client->predictReport();
    }


    /* PREDICT MULTI SECTOR
    ----------------------------------------------------------------------------- */

    public function testPredictMultiSectorCallsCorrectEndpoint() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with( 'POST', '/v0/predict/multi-sector', $this->anything() )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSector( body: [ 'rn_list' => [] ] );
    }


    public function testPredictMultiSectorSendsOptionalQueryParams() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/predict/multi-sector',
                $this->callback( function( $options ) {
                    return $options['query']['bn_limit'] === 5
                        && $options['query']['options']  === 'cdf_graphs';
                })
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSector(
            body: [ 'rn_list' => [] ],
            bnLimit: 5,
            options: 'cdf_graphs'
        );
    }


    /* SUBMIT MULTI SECTOR
    ----------------------------------------------------------------------------- */

    public function testSubmitMultiSectorCallsCorrectEndpoint() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with( 'POST', '/v0/predict/multi-sector/submit', $this->anything() )
            ->willReturn( $this->mockResponse(
                body: '{"operator":"test","request_id":"abc123","message":"submitted"}'
            ));

        $this->client->submitMultiSector( body: [ 'rn_list' => [] ] );
    }


    /* GET STATUS
    ----------------------------------------------------------------------------- */

    public function testGetStatusCallsJsonEndpointByDefault() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/multi-sector/status/abc123',
                $this->anything()
            )
            ->willReturn( $this->mockResponse( body: '{"prediction_state":"executing"}' ));

        $this->client->getStatus( requestId: 'abc123' );
    }


    public function testGetStatusCallsCsvEndpointWhenFlagSet() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/multi-sector/csv/status/abc123',
                $this->anything()
            )
            ->willReturn( $this->mockResponse( body: '{"prediction_state":"executing"}' ));

        $this->client->getStatus( requestId: 'abc123', csv: true );
    }


    /* GET RESULT
    ----------------------------------------------------------------------------- */

    public function testGetResultCallsJsonEndpointByDefault() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/multi-sector/result/abc123',
                $this->anything()
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->getResult( requestId: 'abc123' );
    }


    public function testGetResultCallsCsvEndpointWhenFlagSet() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/multi-sector/csv/result/abc123',
                $this->anything()
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->getResult( requestId: 'abc123', csv: true );
    }


    public function testGetResultDownloadTrueReturnsJsonFormat() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->willReturn( $this->mockResponse(
                body: '{"operator":"test","request_id":"abc123","json_response_url":"https://example.com"}'
            ));

        $response = $this->client->getResult(
            requestId: 'abc123',
            download:  true
        );

        $this->assertSame( 'json', $response->format );
    }


    public function testGetResultSendsResponseFormatInQuery() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'GET',
                '/v0/predict/multi-sector/result/abc123',
                $this->callback( function( $options ) {
                    return $options['query']['response_format'] === 'csv';
                })
            )
            ->willReturn( $this->mockResponse( body: 'operator,email' ));

        $this->client->getResult( requestId: 'abc123', format: 'csv' );
    }


    /* PREDICT MULTI SECTOR CSV
    ----------------------------------------------------------------------------- */

    public function testPredictMultiSectorCsvCallsCorrectEndpoint() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with( 'POST', '/v0/predict/multi-sector/csv', $this->anything() )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile
        );
    }


    public function testPredictMultiSectorCsvSendsRequiredFile() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/predict/multi-sector/csv',
                $this->callback( function( $options ) {
                    $names = array_column( $options['multipart'], 'name' );
                    return in_array( 'rn_csv_file', $names );
                })
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile
        );
    }


    public function testPredictMultiSectorCsvSendsOptionalFiles() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/predict/multi-sector/csv',
                $this->callback( function( $options ) {
                    $names = array_column( $options['multipart'], 'name' );
                    return in_array( 'height_csv_file', $names )
                        && in_array( 'bn_csv_file', $names );
                })
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile,
            heightCsvFilePath: $this->tmpFile,
            bnCsvFilePath: $this->tmpFile
        );
    }


    public function testPredictMultiSectorCsvSendsOptionalBodyFields() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/predict/multi-sector/csv',
                $this->callback( function( $options ) {
                    $parts = array_column( $options['multipart'], 'contents', 'name' );
                    return $parts['operator'] === 'test-op'
                        && $parts['email']    === 'test@example.com';
                })
            )
            ->willReturn( $this->mockResponse( body: '{"operator":"test"}' ));

        $this->client->predictMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile,
            operator: 'test-op',
            email: 'test@example.com'
        );
    }


    /* SUBMIT MULTI SECTOR CSV
    ----------------------------------------------------------------------------- */

    public function testSubmitMultiSectorCsvCallsCorrectEndpoint() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with( 'POST', '/v0/predict/multi-sector/csv/submit', $this->anything() )
            ->willReturn( $this->mockResponse(
                body: '{"operator":"test","request_id":"abc123","message":"submitted"}'
            ));

        $this->client->submitMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile
        );
    }


    public function testSubmitMultiSectorCsvSendsOptionalFiles() : void
    {
        $this->http
            ->expects( $this->once() )
            ->method( 'request' )
            ->with(
                'POST',
                '/v0/predict/multi-sector/csv/submit',
                $this->callback( function( $options ) {
                    $names = array_column( $options['multipart'], 'name' );
                    return in_array( 'height_csv_file', $names )
                        && in_array( 'bn_csv_file',     $names );
                })
            )
            ->willReturn( $this->mockResponse(
                body: '{"operator":"test","request_id":"abc123","message":"submitted"}'
            ));

        $this->client->submitMultiSectorCsv(
            rnCsvFilePath: $this->tmpFile,
            heightCsvFilePath: $this->tmpFile,
            bnCsvFilePath: $this->tmpFile
        );
    }


    /* RESPONSE DTO
    ----------------------------------------------------------------------------- */

    public function testResponseDtoIsReturnedFromRequest() : void
    {
        $this->http
            ->method( 'request' )
            ->willReturn( $this->mockResponse(
                status: 200,
                body: '{"message":"ok"}',
                reason: 'OK'
            ));

        $response = $this->client->checkApiKey();

        $this->assertInstanceOf( Response::class, $response );
        $this->assertSame( 200,  $response->status );
        $this->assertSame( 'OK', $response->statusMessage );
        $this->assertIsArray( $response->body );
    }


    public function testInvalidJsonBodyDefaultsToEmptyArray() : void
    {
        $this->http
            ->method( 'request' )
            ->willReturn( $this->mockResponse( body: 'not-valid-json' ));

        $response = $this->client->checkApiKey();

        $this->assertSame( [], $response->body );
    }
}