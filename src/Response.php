<?php

declare( strict_types = 1 );

namespace Ocolin\TaranaTSP;

readonly class Response
{
    /**
     * @param int $status HTTP status code.
     * @param string $statusMessage HTTP status message.
     * @param array<string, string[]> $headers HTTP response headers.
     * @param array<string, mixed>|string $body HTTP body.
     * @param string $format JSON or CSV output format.
     */
    public function __construct(
        public int              $status,
        public string           $statusMessage,
        public array            $headers,
        public array|string     $body,
        public string           $format = 'json'
    ) {}
}