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
     * @param array<string, mixed>|object $body HTTP POST body content.
     * @param ?int $bnLimit The limit on the number of BN predictions for each RN.
     * @param ?string $options The options for prediction results
     *  (cdf_graphs, path_profiles, etc.)
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function predictMultiSector(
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
            endpoint: '/v0/predict/multi-sector',
              method: 'POST',
               query: $query,
                body: $body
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
     * @param string $requestId The unique identifier for the prediction request
     * @param bool $csv Specify to return CSV.
     * @param string $format Response format: json or csv.
     * @param bool $download Set true for a download URL instead of a direct response
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function getResult(
        string $requestId,
          bool $csv      = false,
        string $format   = 'json',
          bool $download = false
    ) : Response
    {
        $endpoint = $csv
            ? '/v0/predict/multi-sector/csv/result/{request_id}'
            : '/v0/predict/multi-sector/result/{request_id}';

        return $this->request(
            endpoint: $endpoint,
              method: 'GET',
               query: [
                       'request_id' => $requestId,
                         'download' => $download,
                  'response_format' => $format,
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
     * @param string $format The format of the response: 'csv' or 'json'
     * @param ?string $options The options for prediction results
     *   (cdf_graphs, path_profiles, etc.)
     * @param ?string $email The email address of the requestor
     * @return Response Client API response object.
     * @throws GuzzleException
     */
    public function submitMultiSectorCsv(
         string $rnCsvFilePath,
        ?string $heightCsvFilePath = null,
        ?string $bnCsvFilePath = null,
           ?int $bnLimit = null,
         string $format = 'json',
        ?string $options = null,
        ?string $operator = null,
        ?string $email = null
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
             endpoint: '/v0/predict/multi-sector/csv/submit',
               method: 'POST',
            filePaths: $paths,
                 body: $body,
                query: $query,
        );
    }
}