<?php

declare( strict_types = 1 );

namespace Ocolin\TaranaTSP;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Ocolin\GlobalType\ENV;

class TaranaTSP
{
    /**
     * @var ClientInterface Guzzle HTTP client.
     */
    private ClientInterface $http;

    use TaranaTSPEndpoints;

/* CONSTRUCTOR
----------------------------------------------------------------------------- */

    /**
     * @param ?string $token API Authentication token.
     * @param ?string $host API hostname.
     * @param array<string, mixed>|object $options Guzzle HTTP options.
     * @param ?ClientInterface $http Guzzle client for mocking.
     * @throws Exception
     */
    public function __construct(
                 ?string $token   = null,
                 ?string $host    = null,
            array|object $options = [],
        ?ClientInterface $http    = null
    )
    {
        $token = $token ??
            ENV::getStringNull( name: 'TARANA_TSP_API_TOKEN' ) ??
            throw new Exception( message: "Missing API token." );

        $host = $host ??
            ENV::getStringNull( name: 'TARANA_TSP_API_HOST' ) ??
            throw new Exception( message: "Missing API host." );

        $this->http = $http ?? new Client(
            array_merge(
                [
                    'timeout'         => 60,
                    'connect_timeout' => 60,
                    'verify'          => true,
                ],
                (array)$options,
                [
                    'base_uri'        => $host,
                    'http_errors'     => false,
                    'headers'         => [
                        'x-api-key'     => $token,
                        'User-Agent'    => 'Tarana TSP Client 1.0',
                    ]
                ]
        ));
    }



/* REQUEST METHOD
----------------------------------------------------------------------------- */

    /**
     * @param string $endpoint API endpoint.
     * @param string $method HTTP method.
     * @param array<string, string|int|float|bool>|object $query HTTP query
     *  and path parameters.
     * @param array<string, mixed>|object $body HTTP POST body.
     * @param string $format Return format. CSV or JSON.
     * @return Response API client response object.
     * @throws GuzzleException
     */
    public function request(
              string $endpoint,
              string $method,
        array|object $query = [],
        array|object $body = [],
              string $format = 'json'
    ) : Response
    {
        $query = (array)$query;
        $body  = (array)$body;

        $options = [
            'headers' => [ 'Content-Type' => 'application/json' ],
        ];

        $path = self::buildPath( path: $endpoint, query: $query );
        if( !empty( $body  )) { $options['json']  = $body; }
        if( !empty( $query )) { $options['query'] = $query; }

        $output = $this->http->request(
             method: $method,
                uri: $path,
            options: $options,
        );

        $body = self::parseBody(
               raw: $output->getBody()->getContents(),
            format: $format
        );

        return new Response(
                   status: $output->getStatusCode(),
            statusMessage: $output->getReasonPhrase(),
                  headers: $output->getHeaders(),
                     body: $body,
                   format: $format
        );
    }



/* FORM REQUEST
----------------------------------------------------------------------------- */

    /**
     * @param string $endpoint API endpoint.
     * @param string $method HTTP method.
     * @param array<string, string|int|float|bool>|object $query HTTP query
     *   and path parameters.
     * @param array<string, mixed>|object $body HTTP POST body.
     * @return Response API client response object.
     * @throws GuzzleException
     */
    public function requestForm(
              string $endpoint,
              string $method,
        array|object $query = [],
        array|object $body = [],
    ) : Response
    {
        $query = (array)$query;
        $body  = (array)$body;
        $format = (string)( $query['response_format'] ?? 'csv' );

        $options = [
            'headers' => [ 'Content-Type' => 'application/x-www-form-urlencoded' ],
        ];

        $path = self::buildPath( path: $endpoint, query: $query );
        if( !empty( $query )) { $options['query'] = $query; }
        if( !empty( $body  )) { $options['form_params'] = $body; }

        $output = $this->http->request(
             method: $method,
                uri: $path,
            options: $options,
        );

        $body = self::parseBody(
               raw: $output->getBody()->getContents(),
            format: $format
        );

        return new Response(
                   status: $output->getStatusCode(),
            statusMessage: $output->getReasonPhrase(),
                  headers: $output->getHeaders(),
                     body: $body,
                   format: $format
        );
    }



/* MULTI-PART REQUEST
----------------------------------------------------------------------------- */

    /**
     * @param string $endpoint API endpoint.
     * @param string $method HTTP method.
     * @param array<string, string> $filePaths List of file paths.
     * @param array<string, string>|object $body HTTP POST body.
     * @param array<string, mixed>|object $query HTTP query
     *   and path parameters.
     * @param ?string $format Expected response format. When null, falls back to
     *    the `response_format` query value, then 'csv'. Why explicit wins: only the
     *    caller knows what the endpoint really returns (the submit endpoint has no
     *    format parameter and always answers with JSON).
     * @return Response API client response object.
     * @throws GuzzleException
     * @throws Exception
     */
    public function requestMultipart(
              string $endpoint,
              string $method,
              array  $filePaths  = [],
        array|object $body       = [],
        array|object $query      = [],
             ?string $format     = null,
    ) : Response
    {
        $query = (array)$query;
        $body  = (array)$body;
        $format ??= (string)( $query['response_format'] ?? 'csv' );
        $multi = [];
        foreach( $body as $name => $value )
        {
            $multi[] = [ 'name' => $name, 'contents' => $value ];
        }
        foreach( $filePaths as $name => $path )
        {
            $resource = fopen( filename: $path, mode: 'r' );
            if( $resource === false ) {
                throw new Exception( message: "Cannot open file: {$path}" );
            }
            $multi[] = [
                'name'      => $name,
                'contents'  => $resource,
                'filename'  => basename( $path )
            ];
        }

        $path = self::buildPath( path: $endpoint, query: $query );

        $options = [ 'multipart' => $multi ];
        if( !empty( $query )) { $options['query'] = $query; }

        $output = $this->http->request(
             method: $method,
                uri: $path,
            options: $options,
        );

        $body = self::parseBody(
               raw: $output->getBody()->getContents(),
            format: $format
        );

        return new Response(
                   status: $output->getStatusCode(),
            statusMessage: $output->getReasonPhrase(),
                  headers: $output->getHeaders(),
                     body: $body,
                   format: $format
        );
    }



/* BUILD URI PATH
----------------------------------------------------------------------------- */

    /**
     * Replaces any variable tokens in URI path and replaces with values.
     *
     * @param string $path HTTP URI path.
     * @param array<string, string|int|float|bool> $query HTTP query and path
    parameters.
     * @return string Interpolated URI path.
     */
    private static function buildPath( string $path, array &$query ): string
    {
        if( !str_contains( haystack: $path, needle: '{' )) { return $path; }

        foreach( $query as $key => $value )
        {
            if( str_contains( haystack: $path, needle: "{{$key}}" )) {
                $path = str_replace(
                    search: "{{$key}}", replace: (string)$value, subject: $path
                );
                unset( $query[$key] );
            }
        }

        return $path;
    }


/* PARSE RESPONSE BODY
----------------------------------------------------------------------------- */

    /**
     * Turn a raw response body into the shape Response expects.
     *
     * Why: we only trust the body to be JSON when we asked for JSON AND it
     * actually parses. Anything else (a proxy's HTML error page, a CSV,
     * an empty body) stays as the raw string so no information is lost.
     * A status code alone doesn't tell you what a gateway complained about.
     *
     * @param string $raw Body exactly as received.
     * @param string $format Format we expected: json, csv or html.
     * @return array<mixed>|string Decoded array, or the untouched raw string.
     */
    private static function parseBody( string $raw, string $format ): array|string
    {
        if( $format !== 'json' ) { return $raw; }

        $decoded = json_decode( json: $raw, associative: true );

        return is_array( $decoded ) ? $decoded : $raw;
    }
}