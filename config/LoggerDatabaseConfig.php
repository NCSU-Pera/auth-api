<?php

namespace ParkingApp\Config;

class LoggerDatabaseConfig {
  public static function all(): array {
    // Use EnvClass to get the entire LOGGER_DATABASE configuration
    $payload = EnvClass::get('LOGGER_DATABASE', []);
    $payload['ENV_NAME'] = EnvClass::get('ENV_NAME', 'local');
    return $payload;
  }
}
