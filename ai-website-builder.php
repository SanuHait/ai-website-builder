<?php
/**
 * Plugin Name: AI Website Builder
 * Description: MCP-powered foundation for building and editing WordPress websites with AI agents.
 * Version: 0.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: AI Website Builder
 * Text Domain: ai-website-builder
 */

defined( 'ABSPATH' ) || exit;

define( 'AWB_VERSION', '0.1.0' );
define( 'AWB_FILE', __FILE__ );
define( 'AWB_PATH', plugin_dir_path( __FILE__ ) );
define( 'AWB_URL', plugin_dir_url( __FILE__ ) );

require_once AWB_PATH . 'includes/class-awb-builder-registry.php';
require_once AWB_PATH . 'includes/class-awb-tools.php';
require_once AWB_PATH . 'includes/class-awb-mcp-server.php';
require_once AWB_PATH . 'includes/class-awb-plugin.php';

// Elementor component classes.
// require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-container.php';
// require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-heading.php';
// require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-text.php';
// require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-button.php';
// require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-image.php';

// Elementor adapter.
require_once AWB_PATH . 'includes/builders/class-awb-elementor-adapter.php';
require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-element-factory.php';
require_once AWB_PATH . 'includes/builders/elementor/class-awb-elementor-generation-engine.php';

// Elementor engine classes.
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-widget-registry.php';
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-control-normalizer.php';
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-widget-schema.php';
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-widget-structure-inspector.php';
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-widget-compatibility-detector.php';
require_once AWB_PATH . 'includes/builders/elementor/engine/class-awb-elementor-control-validator.php';

add_action( 'plugins_loaded', static function () {
    AWB_Plugin::instance()->init();
} );
