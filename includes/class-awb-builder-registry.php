<?php
/** Detects supported page builders. */
defined( 'ABSPATH' ) || exit;

final class AWB_Builder_Registry {
    public function get_available_builders(): array {

        $elementor_available = (
            class_exists( '\Elementor\Plugin' )
            && did_action( 'elementor/loaded' )
        );

        $builders = array(

            'elementor' => array(
                'name'      => 'Elementor',
                'available' => $elementor_available,
                'status'    => $elementor_available
                    ? 'native_generation'
                    : 'not_installed',
                'version'   => $elementor_available
                    ? ELEMENTOR_VERSION
                    : null,
            ),

            'divi' => array(
                'name'      => 'Divi',
                'available' => defined( 'ET_BUILDER_PLUGIN_VERSION' )
                    || class_exists( 'ET_Builder_Element' )
                    || function_exists( 'et_setup_theme' ),
                'status'    => 'detection_only',
            ),

            'wpbakery' => array(
                'name'      => 'WPBakery Page Builder',
                'available' => class_exists( 'Vc_Manager' )
                    || function_exists( 'vc_map' ),
                'status'    => 'detection_only',
            ),
        );

        return apply_filters( 'awb_available_builders', $builders );
    }
}
