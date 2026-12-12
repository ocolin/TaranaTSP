<?php

declare( strict_types = 1 );

namespace Ocolin\TaranaTSP;

use GuzzleHttp\Exception\GuzzleException;

trait TaranaTSPEndpoints
{

/* CHECK API KEY
----------------------------------------------------------------------------- */

    /**
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function checkApiKey() : Response
    {
        return $this->request(
            endpoint: '/v0/health/api-key',
              method: 'GET',
        );
    }



/* LIST BNS WITH ISSUES
----------------------------------------------------------------------------- */

    /**
     * @param string $format The format of the response: 'csv' or 'json'.
     * @param ?string $operator The operator name.
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function findBnsWithIssues(
         string $format   = 'csv',
        ?string $operator = null
    ) : Response
    {
        $body = [];
        if( $operator !== null ) { $body['operator'] = $operator; }

        return $this->requestForm(
            endpoint: '/v0/find/bns/issues',
              method: 'POST',
               query: [ 'response_format' => $format ],
                body: $body
        );
    }


/* PREDICT REPORT
----------------------------------------------------------------------------- */

    /**
     * @param ?string $operator Operator name.
     * @param ?int $days The report timeframe in days (default = 7).
     * @param ?string $options The options for prediction results.
     * @param bool $download Set true for a download URL instead of a direct response.
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function predictReport(
        ?string $operator = null,
           ?int $days     = null,
        ?string $options  = null,
           bool $download = false,
    ) : Response
    {
        $query = [ 'download' => $download ];
        if( $operator !== null ) { $query['operator'] = $operator; }
        if( $days !== null    )  { $query['days']     = $days; }
        if( $options !== null )  { $query['options']  = $options; }

        return $this->request(
            endpoint: '/v0/predict/report',
              method: 'GET',
               query: $query,
              format: $download ? 'json' : 'csv'
        );
    }


/* PREDICT MULTISECTOR
----------------------------------------------------------------------------- */

    /**
     * Run a synchronous multi-sector prediction.
     *
     * Why $format is last: existing callers using positional arguments keep
     * working, and the default ('json') preserves the old behaviour exactly.
     *
     * @param array<string, mixed>|object $body MultiSector structure, see API docs.
     * @param ?int $bnLimit Max BN predictions per RN.
     * @param ?string $options Prediction options (cdf_graphs, path_profiles...).
     * @param string $format 'json' (default) or 'html' for the rendered report.
     * @return Response Body is an array for json, a raw HTML string for html.
     * @throws GuzzleException
     */
    public function predictMultiSector(
        array|object $body,
        ?int $bnLimit    = null,
        ?string $options = null,
        string $format   = 'json',
    ) : Response
    {
        $body  = (array)$body;
        $query = [ 'format' => $format ];
        if( $bnLimit !== null ) { $query['bn_limit'] = $bnLimit; }
        if( $options !== null ) { $query['options']  = $options; }

        return $this->request(
            endpoint: '/v0/predict/multi-sector',
              method: 'POST',
               query: $query,
                body: $body,
              format: $format
        );
    }



/* PREDICT MULTISECTOR SUBMIT
----------------------------------------------------------------------------- */

    /**
     * @param array<string, mixed>|object $body HTTP POST body content.
     * @param ?int $bnLimit The limit on the number of BN predictions for each RN.
     * @param string|null $options The options for prediction results
     *   (cdf_graphs, path_profiles, etc.)
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function submitMultiSector(
        array|object $body,
                ?int $bnLimit = null,
             ?string $options = null,
    ) : Response
    {
        $body = (array)$body;
        $query = [];
        if( $bnLimit !== null ) { $query['bn_limit'] = $bnLimit; }
        if( $options !== null ) { $query['options']  = $options; }

        return $this->request(
            endpoint: '/v0/predict/multi-sector/submit',
              method: 'POST',
               query: $query,
                body: $body
        );
    }



/* PREDICT MULTISECTOR STATUS
----------------------------------------------------------------------------- */

    /**
     * @param string $requestId
     * @param bool $csv
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function getStatus( string $requestId, bool $csv = false ) : Response
    {
        $endpoint = $csv
            ? '/v0/predict/multi-sector/csv/status/{request_id}'
            : '/v0/predict/multi-sector/status/{request_id}';

        return $this->request(
            endpoint: $endpoint,
              method: 'GET',
               query: [ 'request_id' => $requestId ]
        );
    }



/* PREDICT MULTISECTOR RESULT
----------------------------------------------------------------------------- */

    /**
     * Fetch the result of a submitted prediction job.
     *
     * Why the format key changes: the API names this parameter differently per
     * endpoint. The CSV endpoint takes `response_format` (csv|json); the JSON
     * endpoint takes `format` (json|html). We hide that so callers only ever
     * think "which format do I want".
     *
     * Why the client hint is forced to json on download: download=true returns
     * a small JSON object of URLs regardless of the requested format. The API
     * says html can't be combined with download, so that case is passed through
     * and parseBody() keeps whatever comes back as a raw string.
     *
     * @param string $requestId The unique identifier for the prediction request.
     * @param bool $csv True if the job was submitted via the CSV endpoints.
     * @param string $format csv|json when $csv is true; json|html when false.
     * @param bool $download Set true for download URLs instead of data.
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function getResult(
        string $requestId,
        bool $csv      = false,
        string $format = 'json',
        bool $download = false
    ) : Response
    {
        $endpoint = $csv
            ? '/v0/predict/multi-sector/csv/result/{request_id}'
            : '/v0/predict/multi-sector/result/{request_id}';

        $formatKey = $csv ? 'response_format' : 'format';

        return $this->request(
            endpoint: $endpoint,
              method: 'GET',
               query: [
                'request_id'  => $requestId,
                'download'    => $download,
                $formatKey    => $format,
            ],
              format: $download ? 'json' : $format
        );
    }



/* PREDICT MULTISECTOR CSV
----------------------------------------------------------------------------- */

    /**
     * @param string $rnCsvFilePath The CSV file with information on the RNs (limit 100).
     * @param ?string $heightCsvFilePath The CSV file with information on the
     *  heights of the RNs.
     * @param ?string $bnCsvFilePath The CSV file with information on additional BNs to use.
     * @param ?int $bnLimit The limit on the number of BN predictions for each RN
     * @param string $format The format of the response: 'csv' or 'json'
     * @param ?string $options The options for prediction results
     *  (cdf_graphs, path_profiles, etc.)
     * @param ?string $operator The operator name
     * @param ?string $email The email address of the requestor
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function predictMultiSectorCsv(
         string $rnCsvFilePath,
        ?string $heightCsvFilePath  = null,
        ?string $bnCsvFilePath      = null,
           ?int $bnLimit            = null,
         string $format             = 'csv',
        ?string $options            = null,
        ?string $operator           = null,
        ?string $email              = null
    ) : Response
    {
        $query = [ 'response_format' => $format ];
        if( $bnLimit !== null ) { $query['bn_limit'] = $bnLimit; }
        if( $options !== null ) { $query['options']  = $options; }

        $paths = [ 'rn_csv_file' => $rnCsvFilePath ];
        if( $heightCsvFilePath !== null ) { $paths['height_csv_file'] = $heightCsvFilePath; }
        if( $bnCsvFilePath !== null )     { $paths['bn_csv_file'] = $bnCsvFilePath; }

        $body = [];
        if( $operator !== null ) { $body['operator'] = $operator; }
        if( $email !== null ) { $body['email'] = $email; }

        return $this->requestMultipart(
             endpoint: '/v0/predict/multi-sector/csv',
               method: 'POST',
            filePaths: $paths,
                 body: $body,
                query: $query,
        );
    }



/* PREDICT MULTISECTOR CSV SUBMIT
----------------------------------------------------------------------------- */

    /**
     * @param string $rnCsvFilePath The CSV file with information on the RNs (limit 100).
     * @param ?string $heightCsvFilePath The CSV file with information on the
     *  heights of the RNs.
     * @param ?string $bnCsvFilePath The CSV file with information on additional BNs to use.
     * @param ?int $bnLimit The limit on the number of BN predictions for each RN
     * @param ?string $options The options for prediction results
     *   (cdf_graphs, path_profiles, etc.)
     * @param ?string $operator
     * @param ?string $email The email address of the requestor
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function submitMultiSectorCsv(
         string $rnCsvFilePath,
        ?string $heightCsvFilePath = null,
        ?string $bnCsvFilePath = null,
           ?int $bnLimit = null,
        ?string $options = null,
        ?string $operator = null,
        ?string $email = null
    ) : Response
    {
        $query = [];
        if( $bnLimit !== null ) { $query['bn_limit'] = $bnLimit; }
        if( $options !== null ) { $query['options']  = $options; }

        $paths = [ 'rn_csv_file' => $rnCsvFilePath ];
        if( $heightCsvFilePath !== null ) { $paths['height_csv_file'] = $heightCsvFilePath; }
        if( $bnCsvFilePath !== null )     { $paths['bn_csv_file'] = $bnCsvFilePath; }

        $body = [];
        if( $operator !== null ) { $body['operator'] = $operator; }
        if( $email !== null ) { $body['email'] = $email; }

        return $this->requestMultipart(
             endpoint: '/v0/predict/multi-sector/csv/submit',
               method: 'POST',
            filePaths: $paths,
                 body: $body,
                query: $query,
               format: 'json',
        );
    }
}