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

        /*
        * Initialize Elementor generation engine.
        */
        $control_validator = new AWB_Elementor_Control_Validator();

        $element_factory = new AWB_Elementor_Element_Factory(
            $control_validator
        );

        $generation_engine = new AWB_Elementor_Generation_Engine(
            $element_factory
        );

        /*
        * Initialize Elementor widget registry.
        */
        $widget_registry = new AWB_Widget_Registry();

        /*
        * Initialize Elementor adapter.
        */
        $elementor = new AWB_Elementor_Adapter(
            $generation_engine,
            $widget_registry
        );
        
        $widget_registry = new AWB_Widget_Registry();

        $widget_schema = new AWB_Widget_Schema(
            $widget_registry
        );

        $structure_inspector = new AWB_Widget_Structure_Inspector(
            $widget_registry
        );

        $compatibility_detector = new AWB_Widget_Compatibility_Detector(
            $structure_inspector,
            $widget_schema,
            $elementor
        );

        $tools = new AWB_Tools(
            $registry,
            $elementor,
            $widget_registry,
            $widget_schema,
            $structure_inspector,
            $compatibility_detector
        );

        $server = new AWB_MCP_Server( $tools );

        $server->register_routes();
    }

}
