<?php
/** Main plugin bootstrap. */
defined( 'ABSPATH' ) || exit;

final class AWB_Plugin {
    private static ?AWB_Plugin $instance = null;

    public static function instance(): AWB_Plugin {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void {

        $registry = new AWB_Builder_Registry();

        $elementor = new AWB_Elementor_Adapter();

        $widget_registry = new AWB_Widget_Registry();

        $widget_schema = new AWB_Widget_Schema(
            $widget_registry
        );

        $structure_inspector = new AWB_Widget_Structure_Inspector(
            $widget_registry
        );

        $tools = new AWB_Tools(
            $registry,
            $elementor,
            $widget_registry,
            $widget_schema,
            $structure_inspector
        );

        $server = new AWB_MCP_Server( $tools );

        $server->register_routes();
    }
}
