<?php
/**
 * Plugin Name: DayTidy
 * Plugin URI: https://daytidy.com/
 * Description: Create offerings, schedules, and free booking flows for your WordPress site.
 * Version: 1.2.0
 * Author: Webilia
 * Author URI: https://webilia.com
 * Requires at least: 5.4
 * Tested up to: 7.1
 * Requires PHP: 7.4.0
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * Text Domain: daytidy
 * Domain Path: /i18n/languages/
 */

// No Direct Access
defined('ABSPATH') || exit;

// Auto loading
require __DIR__ . '/vendor/autoload.php';

// Bootstrap the Plugin
new DayTidy\Bootstrap();
