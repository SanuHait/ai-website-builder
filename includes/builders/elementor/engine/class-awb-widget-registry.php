<?php
/**
 * Dynamic Elementor widget registry.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Widget_Registry {

    /**
     * Retrieve Elementor's registered widgets.
     */
    private function get_registered_widgets(): array {

        if (
            ! class_exists( '\Elementor\Plugin' ) ||
            ! did_action( 'elementor/loaded' )
        ) {
            return array();
        }

        $manager = \Elementor\Plugin::$instance->widgets_manager ?? null;

        if ( ! $manager || ! method_exists( $manager, 'get_widget_types' ) ) {
            return array();
        }

        $widgets = $manager->get_widget_types();

        return is_array( $widgets ) ? $widgets : array();
    }

    /**
     * Get registered widget metadata.
     */
    public function get_widgets(
        string $search = '',
        int $limit = 100
    ): array {

        $widgets = $this->get_registered_widgets();

        $results = array();

        $search = strtolower( trim( $search ) );

        $limit = max( 1, min( 1000, $limit ) );

        foreach ( $widgets as $widget ) {

            if (
                ! is_object( $widget ) ||
                ! method_exists( $widget, 'get_name' )
            ) {
                continue;
            }

            $name = $widget->get_name();

            $title = method_exists( $widget, 'get_title' )
                ? wp_strip_all_tags( $widget->get_title() )
                : $name;

            $categories = method_exists( $widget, 'get_categories' )
                ? $widget->get_categories()
                : array();

            $keywords = method_exists( $widget, 'get_keywords' )
                ? $widget->get_keywords()
                : array();

            $categories = is_array( $categories ) ? $categories : array();
            $keywords   = is_array( $keywords ) ? $keywords : array();

            if ( $search ) {

                $haystack = strtolower(
                    $name . ' ' .
                    $title . ' ' .
                    implode( ' ', $keywords ) . ' ' .
                    implode( ' ', $categories )
                );

                if ( false === strpos( $haystack, $search ) ) {
                    continue;
                }
            }

            $controls = $this->get_widget_controls( $widget );

            $results[] = array(
                'name'           => $name,
                'title'          => $title,
                'categories'     => array_values( $categories ),
                'keywords'       => array_values( $keywords ),
                'controls_count' => count( $controls ),
            );

            if ( count( $results ) >= $limit ) {
                break;
            }
        }

        return array(
            'total_registered' => count( $widgets ),
            'returned'         => count( $results ),
            'widgets'          => $results,
        );
    }

    /**
     * Retrieve widget control definitions.
     */
    public function get_widget_controls( $widget ): array {

        if (
            ! is_object( $widget ) ||
            ! method_exists( $widget, 'get_controls' )
        ) {
            return array();
        }

        $controls = $widget->get_controls();

        return is_array( $controls ) ? $controls : array();
    }

    /**
     * Retrieve one widget's complete control schema.
     */
    public function get_widget_schema( string $widget_name ): array {

        $widgets = $this->get_registered_widgets();

        if ( ! isset( $widgets[ $widget_name ] ) ) {
            throw new InvalidArgumentException(
                'Elementor widget not found: ' . $widget_name
            );
        }

        $widget = $widgets[ $widget_name ];

        $controls = $this->get_widget_controls( $widget );

        $schema = array();

        foreach ( $controls as $control_id => $control ) {

            if ( ! is_array( $control ) ) {
                continue;
            }

            $schema[ $control_id ] = $this->safe_value( $control );
        }

        return array(
            'widget' => array(
                'name' => method_exists( $widget, 'get_name' )
                    ? $widget->get_name()
                    : $widget_name,

                'title' => method_exists( $widget, 'get_title' )
                    ? wp_strip_all_tags( $widget->get_title() )
                    : $widget_name,

                'categories' => method_exists( $widget, 'get_categories' )
                    ? $widget->get_categories()
                    : array(),

                'keywords' => method_exists( $widget, 'get_keywords' )
                    ? $widget->get_keywords()
                    : array(),
            ),

            'controls' => $schema,
        );
    }

    /**
     * Convert values into JSON-safe data.
     *
     * Handles nested arrays dynamically and avoids serializing
     * arbitrary objects, closures or resources.
     */
    public function safe_value( $value, int $depth = 0 ) {

        if ( $depth > 20 ) {
            return null;
        }

        if ( null === $value || is_scalar( $value ) ) {
            return $value;
        }

        if ( is_array( $value ) ) {

            $result = array();

            foreach ( $value as $key => $item ) {

                if (
                    is_object( $item ) ||
                    is_resource( $item ) ||
                    is_callable( $item )
                ) {
                    continue;
                }

                $result[ $key ] = $this->safe_value(
                    $item,
                    $depth + 1
                );
            }

            return $result;
        }

        return null;
    }
    /**
     * Find registered widgets containing repeater controls.
     */
    public function find_widgets_with_repeaters(): array {

        $widgets = $this->get_registered_widgets();
        $results = array();

        foreach ( $widgets as $widget ) {

            if (
                ! is_object( $widget ) ||
                ! method_exists( $widget, 'get_name' )
            ) {
                continue;
            }

            $controls = $this->get_widget_controls( $widget );

            $repeaters = array();

            foreach ( $controls as $control_id => $control ) {

                if (
                    ! is_array( $control ) ||
                    ( $control['type'] ?? '' ) !== 'repeater'
                ) {
                    continue;
                }

                $repeaters[] = array(
                    'control_id' => $control_id,
                    'label'      => $control['label'] ?? $control_id,
                    'fields'     => array_keys(
                        is_array( $control['fields'] ?? null )
                            ? $control['fields']
                            : array()
                    ),
                );
            }

            if ( ! empty( $repeaters ) ) {

                $results[] = array(
                    'widget_name' => $widget->get_name(),
                    'widget_title' => method_exists( $widget, 'get_title' )
                        ? wp_strip_all_tags( $widget->get_title() )
                        : $widget->get_name(),
                    'repeaters' => $repeaters,
                );
            }
        }

        return $results;
    }
}
