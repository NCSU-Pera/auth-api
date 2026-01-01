<?php

namespace ParkingApp\Config;

class DatabaseConfig {
  public static function get(string $key, $default = null) {
    // Use EnvClass to get the database configuration
    return EnvClass::get('database')[$key] ?? $default;
  }
}
