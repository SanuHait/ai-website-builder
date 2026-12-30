<?php
/**
 * Dynamically inspects Elementor widget data structures.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Widget_Structure_Inspector {

    private AWB_Widget_Registry $registry;

    /**
     * Maximum inspection depth.
     */
    private const MAX_DEPTH = 12;

    private const UI_ONLY_CONTROL_TYPES = array(
        'section',
        'tab',
        'tabs',
        'divider',
        'popover_toggle',
        'raw_html',
        'alert',
        'heading',
    );

    public function __construct( AWB_Widget_Registry $registry ) {
        $this->registry = $registry;
    }

    /**
     * Inspect a registered widget's complete control structure.
     */
    public function inspect( string $widget_name ): array {

        $schema = $this->registry->get_widget_schema(
            sanitize_key( $widget_name )
        );

        if (
            ! is_array( $schema ) ||
            isset( $schema['error'] ) ||
            ! isset( $schema['widget'], $schema['controls'] ) ||
            ! is_array( $schema['controls'] )
        ) {
            $error = is_array( $schema ) && isset( $schema['error'] )
                ? $schema['error']
                : 'Unable to inspect widget schema.';
            return array(
                'error' => $error,
                'widget' => sanitize_key( $widget_name ),
                'structures' => array(),
                'summary' => array(),
                'inspection_complete' => false,
            );
        }

        $result = array(
            'widget' => $schema['widget'],
            'inspector_version' => '1.0.0',
            'structures' => array(),
            'summary' => array(
                'total_top_level_controls' => count( $schema['controls'] ),
                'total_inspected_controls' => 0,
                'collections' => 0,
                'media_controls' => 0,
                'multiple_value_controls' => 0,
                'nested_controls' => 0,
                'complex_controls' => 0,
                'unknown_structures' => 0,
                'depth_limit_reached' => 0,
                'ui_only_controls' => 0,
            ),
            'inspection_notes' => array(
                'Structures are discovered from registered Elementor control definitions.',
                'Collection detection is based on registered control definitions.',
                'Nested control definitions are inspected recursively.',
                'Multiple-value controls are classified separately unless their control type identifies a collection.',
                'UI-only controls are retained but excluded from data structure generation.',
                'Runtime rendering behavior cannot be inferred from control definitions alone.',
                'Unknown complex structures are retained for further compatibility inspection.',
            ),
        );

        foreach ( $schema['controls'] as $control_id => $control ) {

            if ( ! is_array( $control ) ) {
                continue;
            }

            $inspection = $this->inspect_control(
                (string) $control_id,
                $control,
                0
            );

            if ( null === $inspection ) {
                continue;
            }

            $result['structures'][ $control_id ] = $inspection;

            $this->update_summary(
                $result['summary'],
                $inspection
            );
        }

        return $result;
    }

    /**
     * Inspect one control and its nested definitions.
     */
    
    private function inspect_control(
        string $control_id,
        array $control,
        int $depth
    ): ?array {

        if ( $depth >= self::MAX_DEPTH ) {
            return array(
                'id' => $control_id,
                'type' => $control['type'] ?? 'unknown',
                'classification' => 'depth_limit_reached',

                'data_structure' => array(
                    'kind' => 'unknown',
                    'known' => false,
                ),

                'fields' => array(),
                'has_nested_fields' => false,
                'inspection_complete' => false,
            );
        }

        $type = isset( $control['type'] ) && is_string( $control['type'] )
            ? $control['type']
            : 'unknown';

        $nested_fields = $this->extract_nested_fields( $control );

        /*
        * Identify the control structure.
        */
        $classification = $this->classify_control(
            $type,
            $control,
            $nested_fields
        );

        /*
        * Describe its expected data structure.
        */
        $data_structure = $this->describe_data_structure(
            $type,
            $control,
            $classification,
            $nested_fields
        );

        $inspection = array(
            'id' => $control_id,

            'label' => $control['label'] ?? $control_id,

            'type' => $type,

            'classification' => $classification,

            'data_structure' => $data_structure,

            'multiple' => $data_structure['multiple'],

            'responsive' => (
                ! empty( $control['is_responsive'] ) ||
                ! empty( $control['responsive'] )
            ),

            'has_nested_fields' => ! empty( $nested_fields ),

            'nested_fields_count' => count( $nested_fields ),

            'fields' => array(),

            'metadata' => $this->registry->safe_value( $control ),

            'inspection_complete' => true,
        );

        /*
        * Inspect every discoverable nested field recursively.
        */
        foreach ( $nested_fields as $field_key => $field ) {

            if ( ! is_array( $field ) ) {
                continue;
            }

            $field_id = $field['name']
                ?? $field['id']
                ?? $field_key;

            if (
                ! is_string( $field_id ) &&
                ! is_numeric( $field_id )
            ) {
                continue;
            }

            $field_id = (string) $field_id;

            if ( '' === $field_id ) {
                continue;
            }

            $child = $this->inspect_control(
                $field_id,
                $field,
                $depth + 1
            );

            if ( null !== $child ) {
                $inspection['fields'][ $field_id ] = $child;
            }
        }

        return $inspection;
    }


    
    /**
     * Classify a control using its registered definition.
     */
    private function classify_control(
        string $type,
        array $control,
        array $nested_fields
    ): string {

    if ( in_array( $type, self::UI_ONLY_CONTROL_TYPES, true ) ) {
        return 'ui_only';
    }

        if ( 'repeater' === $type ) {
            return 'collection';
        }

        if ( 'nested-elements-repeater' === $type ) {
            return 'nested_collection';
        }

        if ( 'gallery' === $type ) {
            return 'media_collection';
        }

        if ( ! empty( $nested_fields ) ) {
            return 'nested_structure';
        }

        if ( 'media' === $type || 'file' === $type ) {
            return 'media';
        }

        if ( 'icons' === $type || 'icon' === $type ) {
            return 'icon_configuration';
        }

        if ( ! empty( $control['multiple'] ) ) {
            return 'multiple_value';
        }

        if ( 'structure' === $type ) {
            return 'complex';
        }

        if ( 'unknown' === $type ) {
            return 'unknown';
        }

        return 'scalar_or_standard';
    }

    /**
     * Describe the expected data shape from the control definition.
     *
     * These descriptors describe the control type, not a guarantee
     * that the control can already be generated.
     */
    private function describe_data_structure(
        string $type,
        array $control,
        string $classification,
        array $nested_fields
    ): array {

        $descriptor = array(
            'kind' => 'value',
            'item_type' => null,
            'multiple' => ! empty( $control['multiple'] ),
            'fields' => array(),
            'known' => true,
        );

        switch ( $classification ) {

            case 'collection':
                $descriptor['kind'] = 'collection';
                $descriptor['item_type'] = 'object';
                $descriptor['multiple'] = true;
                break;

            case 'nested_collection':
                $descriptor['kind'] = 'collection';
                $descriptor['item_type'] = 'object';
                $descriptor['multiple'] = true;
                break;

            case 'media_collection':
                $descriptor['kind'] = 'collection';
                $descriptor['item_type'] = 'media_reference';
                $descriptor['multiple'] = true;
                break;

            case 'media':
                $descriptor['kind'] = 'reference';
                $descriptor['item_type'] = 'media_reference';
                break;

            case 'icon_configuration':
                $descriptor['kind'] = 'object';
                $descriptor['item_type'] = 'icon_configuration';
                break;

            case 'nested_structure':
                $descriptor['kind'] = 'object';

                foreach ( $nested_fields as $field_key => $field ) {
                    if ( is_array( $field ) ) {
                        $descriptor['fields'][] = (string) (
                            $field['name'] ?? $field['id'] ?? $field_key
                        );
                    }
                }
                break;

            case 'multiple_value':
                $descriptor['kind'] = 'collection';
                $descriptor['multiple'] = true;
                break;

            case 'complex':
                $descriptor['kind'] = 'complex';
                break;

            case 'unknown':
                $descriptor['kind'] = 'unknown';
                $descriptor['known'] = false;
                break;
        }

        if ( ! empty( $nested_fields ) ) {
            $field_names = array();

            foreach ( $nested_fields as $field_key => $field ) {
                if ( ! is_array( $field ) ) {
                    continue;
                }

                $field_name = (string) (
                    $field['name'] ?? $field['id'] ?? $field_key
                );

                if ( ! in_array( $field_name, $field_names, true ) ) {
                    $field_names[] = $field_name;
                }
            }

            $descriptor['fields'] = $field_names;
        }

        return $descriptor;
    }


    /**
     * Extract nested field definitions.
     */
    private function extract_nested_fields( array $control ): array {

        foreach (
            array( 'fields', 'controls', 'sub_controls' ) as $key
        ) {

            if ( ! isset( $control[ $key ] ) ) {
                continue;
            }

            $value = $control[ $key ];

            if (
                is_object( $value ) &&
                method_exists( $value, 'get_controls' )
            ) {
                $value = $value->get_controls();
            }

            if ( is_array( $value ) ) {
                return $value;
            }
        }

        return array();
    }

    /**
     * Calculate structural summary recursively.
     */
    private function update_summary(
        array &$summary,
        array $structure
    ): void {



        $summary['total_inspected_controls']++;

        $classification = $structure['classification'] ?? '';

        if ( 'depth_limit_reached' === $classification ) {
            $summary['depth_limit_reached']++;
            return;
        }

        if ( 'ui_only' === $classification ) {
            $summary['ui_only_controls']++;
        }

        if (
            in_array(
                $classification,
                array( 'collection', 'nested_collection' ),
                true
            )
        ) {
            $summary['collections']++;
        }

        if ( 'media_collection' === $classification ) {
            $summary['collections']++;
            $summary['media_controls']++;
        }

        if ( 'media' === $classification ) {
            $summary['media_controls']++;
        }

        if ( 'multiple_value' === $classification ) {
            $summary['multiple_value_controls']++;
        }

        if (
            in_array(
                $classification,
                array( 'nested_structure', 'nested_collection' ),
                true
            )
        ) {
            $summary['nested_controls']++;
        }

        if ( 'complex' === $classification ) {
            $summary['complex_controls']++;
        }

        if ( 'unknown' === $classification ) {
            $summary['unknown_structures']++;
        }

        foreach ( $structure['fields'] ?? array() as $field ) {

            if ( is_array( $field ) ) {
                $this->update_summary( $summary, $field );
            }
        }
    }
}
