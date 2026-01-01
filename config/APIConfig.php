<?php

namespace ParkingApp\Config;

class APIConfig {
  public static function get(string $key, $default = null) {
    // Use EnvClass to get the API configuration
    $apiConfig = EnvClass::get('API')[$key];
    $apiConfig['app_name'] = EnvClass::get('APP_NAME');
    return $apiConfig;
  }
}
