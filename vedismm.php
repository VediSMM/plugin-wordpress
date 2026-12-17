<?php
/**
 * Plugin Name: VediSMM
 * Plugin URI: https://vedismm.ru/
 * Description: Create a VediSMM draft from a WordPress post or page. Choose networks and publishing time in VediSMM.
 * Version: 1.4.0
 * Author: VediSMM
 * License: MIT
 * Text Domain: vedismm
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('VEDISMM_FILE', __FILE__);
define('VEDISMM_VERSION', '1.4.0');

spl_autoload_register(static function (string $class): void {
    $prefix = 'VediSMM\\WordPress\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $path = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

VediSMM\WordPress\WordPress\Plugin::boot();
