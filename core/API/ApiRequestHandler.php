<?php

namespace ParkingApp\Core\API;

use InvalidArgumentException;
use ParkingApp\Config\APIConfig;
use ParkingApp\Core\Logger\Logger;

class ApiRequestHandler {
  private $apiId;
  private static $logger;
  private $accessToken;
  private $apiConfig;

  public function __construct($apiId) {
    self::$logger = Logger::getInstance();

    $apiConfig = APIConfig::get($apiId);
    if (!isset($apiConfig)) {
      self::$logger->error('SP_REQUEST_HANDLER', "Invalid API ID [{$apiId}, " . session_id() . "]");
      throw new InvalidArgumentException("Invalid API ID : {$apiId}");
    }

    $this->apiId = $apiId;
    $this->apiConfig = $apiConfig;
    $this->getAccessToken(); // stores in the this->accessToken also
  }

  private function init() {

  }

  /**
   * Sends a GET request to the specified API endpoint with query parameters.
   *
   * @param string $endpoint The key for the API endpoint as defined in the configuration.
   * @param array $query An associative array of query parameters in the format ['query_key' => 'query_value'].
   * @return mixed The response from the API.
   */
  public function get($endpoint, $query) {
    $path = $this->apiConfig['api_path'] . $this->apiConfig['endpoints'][$endpoint];
    $url = $this->apiConfig['host'] . $path;

    if (!empty($query) && is_array($query)) {
      // Build a RFC3986-compliant query string (values URL-encoded)
      $queryString = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
      $url .= (strpos($url, '?') === false ? '?' : '&') . $queryString;
    } elseif (!empty($query) && is_string($query)) {
      // If caller passed a pre-built query string, append it safely
      $url .= (strpos($url, '?') === false ? '?' : '&') . $query;
    }

    $token = $this->getAccessToken();

    $hmacPayload = $this->hmacHeadersForRequest($this->apiId, 'GET', $path, $token, $queryString);

    if (!empty($token)) {
      $hmacPayload['Authorization'] = 'Bearer ' . $token;
    }

    $headers = $this->mergeHeadersForCurl($hmacPayload);

    $ch  = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT        => 8,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_HTTPHEADER => $headers,
    ]);

    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if($err) self::$logger->error('SP_REQUEST_HANDLER', "API Request Sent ERROR [{$code}, {$this->apiId}, {$endpoint}, {$queryString} , {$hmacPayload['X-Signature']}]");
    else self::$logger->info('SP_REQUEST_HANDLER', "API Request Sent [{$code}, {$this->apiId}, {$endpoint}, {$queryString} , {$hmacPayload['X-Signature']}]");

    $json = json_decode($raw, true);

    $status = ($err || $code >= 400 || $raw === false || !is_array($json) ) ? false : 'success';

    return [
      'status' => $status,
      'data' => (is_array($json)) ? $json['data'] ?? [] : '',
    ];
  }

  private function getAccessToken() {
    if (!isset($this->accessToken)) {
      $this->accessToken = $_SESSION['access_token'];
    }

    return $this->accessToken ?? $_SESSION['access_token'] ?? '';
  }

  private function hmacHeadersForRequest(string $clientId, string $method, string $path, string $bearerToken, string $body = ''): array {
    $secret = $this->apiConfig['secret'];
    $appName = $this->apiConfig['app_name'];
    $method = strtoupper($method);
    $ts     = gmdate('Y-m-d\TH:i:s\Z');         // ISO8601 UTC
    $nonce  = bin2hex(random_bytes(16));        // 32-char hex
    $bhash  = hash('sha256', $body ?? '');      // body digest (hex)
    $tokenHash = hash('sha256', $bearerToken);


    // Canonical string to sign 
    $toSign = implode("\n", [$clientId, $appName, $ts, $nonce, $method, $path, $bhash, $tokenHash]);

    $sigRaw = hash_hmac('sha256', $toSign, $secret, true);
    $sigB64 = base64_encode($sigRaw);

    return [
      'X-Client-Id'      => $clientId,
      'X-App-Id'         => $appName,
      'X-Timestamp'      => $ts,
      'X-Nonce'          => $nonce,
      'X-Signature'      => $sigB64,
      'X-Signature-Alg'  => 'HMAC-SHA256',
      'X-Content-SHA256' => $bhash,
    ];
  }

  private function mergeHeadersForCurl($headersArray) {
    foreach ($headersArray as $k => $v) {
      $headers[] = $k . ': ' . $v;
    }

    return $headers;
  }
}
