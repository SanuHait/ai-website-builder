<?php
/**
 * Recursively normalizes Elementor control definitions.
 *
 * Works with Elementor Core, Pro and registered third-party controls.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Control_Normalizer {

    private AWB_Widget_Registry $registry;

    /**
     * Editor-only control types.
     */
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

    /**
     * Maximum nested-control depth.
     */
    private const MAX_DEPTH = 12;

    public function __construct( AWB_Widget_Registry $registry ) {
        $this->registry = $registry;
    }

    /**
     * Normalize a control and all discoverable nested controls.
     */
    public function normalize(
        string $control_id,
        array $control,
        ?string $section = null,
        int $depth = 0
    ): array {

        $type = isset( $control['type'] ) && is_string( $control['type'] )
            ? $control['type']
            : 'unknown';

        $normalized = array(
            'id'       => $control_id,
            'label' => isset( $control['label'] ) && is_scalar( $control['label'] )
                ? (string) $control['label']
                : $control_id,
            'type'     => $type,

            /*
             * Normalizable means its definition was inspected.
             * It does not mean generation is implemented.
             */
            'normalizable' => true,

            'generation_supported' => null,

            'default' => $this->safe_value(
                $control['default'] ?? null
            ),

            'options' => $this->safe_value(
                $control['options'] ?? null
            ),

            'description' => isset( $control['description'] ) && is_scalar( $control['description'] )
                ? (string) $control['description']
                : '',

            'tab' => $this->safe_value(
                $control['tab'] ?? null
            ),

            'section' => $section,

            /*
             * Conditions and selectors are useful to the future
             * Widget Factory and must remain available.
             */
            'conditions' => array(
                'condition' => $this->safe_value(
                    $control['condition'] ?? null
                ),
                'conditions' => $this->safe_value(
                    $control['conditions'] ?? null
                ),
            ),

            'selectors' => $this->safe_value(
                $control['selectors'] ?? null
            ),

            /*
             * Preserve both responsive configuration and the
             * explicit responsive flag.
             */
            'responsive' => array(
                'enabled' => ! empty( $control['is_responsive'] )
                    || ! empty( $control['responsive'] ),
                'is_responsive' => ! empty(
                    $control['is_responsive']
                ),
                'configuration' => $this->safe_value(
                    $control['responsive'] ?? array()
                ),
            ),

            /*
             * Dynamic tag metadata is retained without assuming
             * that every control supports dynamic tags.
             */
            'dynamic' => array(
                'available' => ! empty( $control['dynamic'] ),
                'configuration' => $this->safe_value(
                    $control['dynamic'] ?? null
                ),
            ),

            /*
             * Nested fields are discovered dynamically.
             */
            'fields' => array(),

            'nested' => false,

            'depth' => $depth,

            /*
             * Keep the complete JSON-safe original definition.
             */
            'metadata' => $this->safe_value( $control ),
        );

        /*
         * Do not recurse indefinitely if an addon registers
         * an unexpectedly deep control definition.
         */
        if ( $depth >= self::MAX_DEPTH ) {
            $normalized['nested_truncated'] = true;
            return $normalized;
        }

        $nested_fields = $this->extract_nested_fields( $control );

        if ( empty( $nested_fields ) ) {
            return $normalized;
        }

        $normalized['nested'] = true;

        foreach ( $nested_fields as $field_key => $field ) {

            if ( ! is_array( $field ) ) {
                continue;
            }

            $nested_type = $field['type'] ?? 'unknown';

            if ( in_array( $nested_type, self::UI_ONLY_TYPES, true ) ) {
                continue;
            }

            /*
             * Elementor commonly uses "name" for repeater field IDs.
             * Fall back to "id", then to the original array key.
             */
            $nested_id = $field['name']
                ?? $field['id']
                ?? $field_key;

            if ( ! is_string( $nested_id ) && ! is_numeric( $nested_id ) ) {
                continue;
            }

            $nested_id = (string) $nested_id;

            if ( '' === $nested_id ) {
                continue;
            }

            $normalized['fields'][ $nested_id ] = $this->normalize(
                $nested_id,
                $field,
                $section,
                $depth + 1
            );
        }

        return $normalized;
    }

    /**
     * Find nested control definitions.
     *
     * Elementor repeaters commonly expose their definitions
     * through "fields". The other keys support compatible
     * nested structures registered by addons.
     */
    private function extract_nested_fields( array $control ): array {

        $nested_keys = array(
            'fields',
            'controls',
            'sub_controls',
        );

        foreach ( $nested_keys as $key ) {

            if ( ! isset( $control[ $key ] ) ) {
                continue;
            }

            $value = $control[ $key ];

            /*
             * Some integrations may expose a controls object.
             * Only call the known control retrieval method.
             */
            if (
                is_object( $value ) &&
                method_exists( $value, 'get_controls' )
            ) {
                $value = $value->get_controls();
            }

            if ( is_array( $value ) && ! empty( $value ) ) {
                return $value;
            }
        }

        return array();
    }

    /**
     * Convert values into JSON-safe data.
     */
    private function safe_value( $value ) {

        return $this->registry->safe_value( $value );
    }
}
