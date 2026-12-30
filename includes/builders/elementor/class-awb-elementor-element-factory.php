<?php
/**
 * Dynamically builds native Elementor element data.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Elementor_Element_Factory {

    /**
     * Maximum supported element nesting depth.
     */
    private const MAX_DEPTH = 20;

    /**
     * Build an Elementor element from a generic definition.
     *
     * Widget definition:
     * array(
     *     'type'        => 'widget',
     *     'widget_type' => 'heading',
     *     'settings'    => array(),
     *     'elements'    => array(),
     * )
     *
     * Container definition:
     * array(
     *     'type'     => 'container',
     *     'settings' => array(),
     *     'elements' => array(),
     * )
     */
    public function create_element(
        array $definition,
        int $depth = 0
    ): array {

        if ( $depth >= self::MAX_DEPTH ) {
            throw new InvalidArgumentException(
                'Maximum Elementor element nesting depth exceeded.'
            );
        }

        $type = isset( $definition['type'] )
            ? sanitize_key( $definition['type'] )
            : '';

        if ( ! in_array( $type, array( 'widget', 'container' ), true ) ) {
            throw new InvalidArgumentException(
                'Invalid Elementor element type.'
            );
        }

        $settings = $definition['settings'] ?? array();

        if ( ! is_array( $settings ) ) {
            throw new InvalidArgumentException(
                'Element settings must be an array.'
            );
        }

        $children = $definition['elements'] ?? array();

        if ( ! is_array( $children ) ) {
            throw new InvalidArgumentException(
                'Element children must be an array.'
            );
        }

        $element = array(
            'id'       => $this->generate_element_id(),
            'elType'   => $type,
            'settings' => $settings,
            'elements' => array(),
        );

        if ( 'widget' === $type ) {

            $widget_type = isset( $definition['widget_type'] )
                ? sanitize_key( $definition['widget_type'] )
                : '';

            if ( '' === $widget_type ) {
                throw new InvalidArgumentException(
                    'Widget type is required.'
                );
            }

            $widget = $this->get_registered_widget( $widget_type );

            if ( ! $widget ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Elementor widget "%s" is not registered.',
                        $widget_type
                    )
                );
            }

            $this->validate_widget_settings(
                $widget,
                $settings,
                $widget_type
            );

            $element['widgetType'] = $widget_type;
        }

        foreach ( $children as $child ) {

            if ( ! is_array( $child ) ) {
                throw new InvalidArgumentException(
                    'Each child element must be an array.'
                );
            }

            $element['elements'][] = $this->create_element(
                $child,
                $depth + 1
            );
        }

        return $element;
    }

    /**
     * Retrieve a registered Elementor widget.
     */
    private function get_registered_widget( string $widget_type ) {

        if (
            ! class_exists( '\Elementor\Plugin' ) ||
            ! isset( \Elementor\Plugin::$instance->widgets_manager )
        ) {
            throw new RuntimeException(
                'Elementor widget manager is unavailable.'
            );
        }

        return \Elementor\Plugin::$instance
            ->widgets_manager
            ->get_widget_types( $widget_type );
    }

    /**
     * Validate supplied settings against registered widget controls.
     *
     * This validates setting names, not every possible value format.
     * Detailed control-value validation belongs to the generation engine.
     */
    private function validate_widget_settings(
        $widget,
        array $settings,
        string $widget_type
    ): void {

        $controls = $widget->get_controls();

        if ( ! is_array( $controls ) ) {
            throw new RuntimeException(
                sprintf(
                    'Unable to retrieve controls for widget "%s".',
                    $widget_type
                )
            );
        }

        foreach ( $settings as $setting_id => $value ) {

            if (
                ! is_string( $setting_id ) ||
                ! array_key_exists( $setting_id, $controls )
            ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Unknown setting "%s" for Elementor widget "%s".',
                        (string) $setting_id,
                        $widget_type
                    )
                );
            }
        }
    }

    /**
     * Generate a unique Elementor element ID.
     */
    private function generate_element_id(): string {

        if ( class_exists( '\Elementor\Utils' ) ) {
            return \Elementor\Utils::generate_random_string();
        }

        return strtolower(
            wp_generate_password( 7, false, false )
        );
    }
}
