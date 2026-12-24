<?php
/**
 * Normalizes Elementor widget schemas for AI agents.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Widget_Schema {

    private AWB_Widget_Registry $registry;

    private AWB_Control_Normalizer $control_normalizer;

    private const UI_ONLY_TYPES = array(
        'section',
        'tab',
        'tabs',
        'divider',
        'heading',
        'raw_html',
        'alert',
        'popover_toggle',
    );

    public function __construct( AWB_Widget_Registry $registry ) {

        $this->registry = $registry;

        $this->control_normalizer = new AWB_Control_Normalizer(
            $registry
        );
    }

    /**
     * Normalize a widget's complete control schema.
     */
    public function normalize( string $widget_name ): array {

        $raw_schema = $this->registry->get_widget_schema(
            sanitize_key( $widget_name )
        );

        if (
            ! is_array( $raw_schema ) ||
            empty( $raw_schema['widget'] ) ||
            ! isset( $raw_schema['controls'] ) ||
            ! is_array( $raw_schema['controls'] )
        ) {
            return array(
                'error' => 'Invalid or unavailable Elementor widget schema.',
                'widget_name' => sanitize_key( $widget_name ),
            );
        }

        $groups = array(
            'content'  => array(),
            'style'    => array(),
            'advanced' => array(),
            'other'    => array(),
        );

        $current_group   = 'other';
        $current_section = null;

        $stats = array(
            'registered_controls' => count(
                $raw_schema['controls']
            ),
            'normalized_controls' => 0,
            'nested_controls'     => 0,
            'ui_only_controls'    => 0,
            'invalid_controls'    => 0,
            'unknown_types'       => 0,
        );

        foreach ( $raw_schema['controls'] as $control_id => $control ) {

            if ( ! is_array( $control ) ) {
                $stats['invalid_controls']++;
                continue;
            }

            $type = $control['type'] ?? 'unknown';

            /*
             * Track Elementor section boundaries.
             */
            if ( 'section' === $type ) {

                $current_section = (string) $control_id;

                $current_group = $this->resolve_group(
                    $control['tab'] ?? null,
                    $current_group
                );

                continue;
            }

            /*
             * Skip editor-only controls.
             */
            if ( in_array( $type, self::UI_ONLY_TYPES, true ) ) {
                $stats['ui_only_controls']++;
                continue;
            }

            /*
             * Prefer actual Elementor tab metadata.
             */
            $group = $this->resolve_group(
                $control['tab'] ?? null,
                $current_group
            );

            if ( ! isset( $groups[ $group ] ) ) {
                $groups[ $group ] = array();
            }

            $normalized = $this->control_normalizer->normalize(
                (string) $control_id,
                $control,
                $current_section
            );

            $groups[ $group ][ $control_id ] = $normalized;

            $control_stats = $this->count_control_tree(
                $normalized
            );

            $stats['normalized_controls'] += $control_stats['total'];
            $stats['nested_controls']     += $control_stats['nested'];
            $stats['unknown_types']       += $control_stats['unknown'];
        }

        return array(
            'widget' => $raw_schema['widget'],

            'schema_version' => '2.1.0',

            'groups' => $groups,

            'statistics' => $stats,

            'generation_notes' => array(
                'Widget controls are discovered dynamically from Elementor.',
                'Nested control definitions are normalized recursively.',
                'Original Elementor control IDs must be used as settings keys.',
                'Conditions and selectors are preserved for generation.',
                'Responsive configuration is preserved separately from responsive support.',
                'Unknown control types are retained and must not be silently discarded.',
                'Generation compatibility must be evaluated separately.',
                'Nested values must follow the original Elementor control structure.',
            ),
        );
    }

    /**
     * Resolve a logical group from Elementor tab metadata.
     */
    private function resolve_group( $tab, string $fallback ): string {

        if ( ! is_string( $tab ) || '' === trim( $tab ) ) {
            return $fallback;
        }

        $tab = sanitize_key( $tab );

        return '' !== $tab ? $tab : $fallback;
    }

    /**
     * Count controls recursively.
     */
    private function count_control_tree( array $control ): array {

        $stats = array(
            'total'   => 1,
            'nested'  => 0,
            'unknown' => (
                'unknown' === ( $control['type'] ?? 'unknown' )
            ) ? 1 : 0,
        );

        if ( ! empty( $control['fields'] ) && is_array( $control['fields'] ) ) {

            foreach ( $control['fields'] as $field ) {

                if ( ! is_array( $field ) ) {
                    continue;
                }

                $child_stats = $this->count_control_tree( $field );

                $stats['total']   += $child_stats['total'];
                $stats['nested']  += $child_stats['total'];
                $stats['unknown'] += $child_stats['unknown'];
            }
        }

        return $stats;
    }
}
