<?php
/**
 * Dynamic Elementor widget registry.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Widget_Registry {

   /**
     * Cached widget provider metadata.
     *
     * @var array
     */
    private array $provider_cache = array();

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

            $provider = $this->get_widget_provider( $widget );  

            $results[] = array(
                'name'           => $name,
                'title'          => $title,
                'provider'       => $provider,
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
     * Detect the provider of a registered Elementor widget.
     */
    public function get_widget_provider( $widget ): array {

        if ( ! is_object( $widget ) ) {
            return array(
                'type' => 'unknown',
                'name' => 'Unknown',
                'slug' => '',
                'class' => '',
                'file' => '',
            );
        }

        $class_name = get_class( $widget );

        if ( isset( $this->provider_cache[ $class_name ] ) ) {
            return $this->provider_cache[ $class_name ];
        }

        $reflection = new ReflectionClass( $widget );
        $file       = $reflection->getFileName();

        $provider = array(
            'type'  => 'unknown',
            'name'  => 'Unknown',
            'slug'  => '',
            'class' => $class_name,
            'file'  => $file ? wp_normalize_path( $file ) : '',
        );

        if ( ! $file ) {
            return $this->provider_cache[ $class_name ] = $provider;
        }

        $file = wp_normalize_path( $file );

        /*
        * Elementor Pro.
        */
        if (
            defined( 'ELEMENTOR_PRO_PATH' ) &&
            str_starts_with(
                $file,
                wp_normalize_path( ELEMENTOR_PRO_PATH )
            )
        ) {
            $provider['type'] = 'elementor_pro';
            $provider['name'] = 'Elementor Pro';
            $provider['slug'] = 'elementor-pro';
        }

        /*
        * Elementor Core.
        */
        elseif (
            defined( 'ELEMENTOR_PATH' ) &&
            str_starts_with(
                $file,
                wp_normalize_path( ELEMENTOR_PATH )
            )
        ) {
            $provider['type'] = 'elementor_core';
            $provider['name'] = 'Elementor';
            $provider['slug'] = 'elementor';
        }

        /*
        * Third-party plugins.
        */
        else {

            $plugin_directory = wp_normalize_path( WP_PLUGIN_DIR ) . '/';

            if ( str_starts_with( $file, $plugin_directory ) ) {

                $relative_file = substr(
                    $file,
                    strlen( $plugin_directory )
                );

                $plugin_slug = explode( '/', $relative_file )[0];

                $provider['type'] = 'third_party_plugin';
                $provider['name'] = $plugin_slug;
                $provider['slug'] = $plugin_slug;
            }

            /*
            * Must-use plugins.
            */
            elseif (
                defined( 'WPMU_PLUGIN_DIR' ) &&
                str_starts_with(
                    $file,
                    wp_normalize_path( WPMU_PLUGIN_DIR ) . '/'
                )
            ) {
                $provider['type'] = 'must_use_plugin';
                $provider['name'] = 'Must-Use Plugin';
                $provider['slug'] = 'mu-plugin';
            }

            /*
            * Theme-provided widgets.
            */
            elseif (
                defined( 'WP_CONTENT_DIR' ) &&
                str_starts_with(
                    $file,
                    wp_normalize_path( WP_CONTENT_DIR ) . '/themes/'
                )
            ) {
                $provider['type'] = 'theme';
                $provider['name'] = 'Active Theme';
                $provider['slug'] = 'theme';
            }
        }

        return $this->provider_cache[ $class_name ] = $provider;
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
