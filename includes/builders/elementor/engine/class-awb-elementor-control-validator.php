<?php
/**
 * Validates values supplied for Elementor controls.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Elementor_Control_Validator {
    private const MAX_DEPTH = 12;

    /**
     * Tracks controls that require further validation.
     *
     * @var array
     */
    private array $review_required = array();

    /**
     * Retrieve controls that require further validation.
     */
    public function get_review_required(): array {
        return $this->review_required;
    }

    /**
     * Reset validation report before validating a widget.
     */
    public function reset_validation_report(): void {
        $this->review_required = array();
    }

    /**
     * Get the current validation report.
     */
    public function get_validation_report(): array {

        return array(
            'status' => empty( $this->review_required )
                ? 'validated'
                : 'review_required',

            'review_required' => $this->review_required,
        );
    }

    /**
     * Validate a supplied value against an Elementor control.
     */
    public function validate(
        string $control_id,
        array $control,
        $value,
        int $depth = 0
    ): void {


       if ( $depth >= self::MAX_DEPTH ) {
            throw new InvalidArgumentException(
                'Maximum Elementor control validation depth exceeded.'
            );
        }

        $type = $control['type'] ?? 'unknown';

        if ( ! is_string( $type ) || '' === $type ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid control type for "%s".',
                    $control_id
                )
            );
        }

        switch ( $type ) {

            case 'text':
            case 'textarea':
            case 'hidden':
            case 'code':
                $this->validate_text( $control_id, $value );
                break;

            case 'number':
                $this->validate_number( $control_id, $value );
                break;

            case 'switcher':
                $this->validate_switcher( $control_id, $value );
                break;

            case 'select':
            case 'choose':
                $this->validate_options(
                    $control_id,
                    $control,
                    $value
                );
                break;

            case 'url':
                $this->validate_url( $control_id, $value );
                break;

            case 'repeater':
                $this->validate_repeater(
                    $control_id,
                    $control,
                    $value,
                    $depth
                );
                break;

            case 'media':
                $this->validate_media( $control_id, $value );
                break;

            case 'image_dimensions':
                $this->validate_image_dimensions( $control_id, $value );
                break;

            case 'gallery':
                $this->validate_gallery( $control_id, $value );
                break;

            case 'icon':
            case 'icons':
                if ( ! is_array( $value ) ) {
                    throw new InvalidArgumentException(
                        sprintf(
                            'Control "%s" requires an array value.',
                            $control_id
                        )
                    );
                }
                break;

            default:
                $fields = $this->get_nested_control_fields( $control );

                if ( ! empty( $fields ) && is_array( $value ) ) {
                    $this->validate_nested_fields(
                        $control_id,
                        $fields,
                        $value,
                        $depth
                    );
                } else {
                    $this->review_required[] = array(
                        'control_id' => $control_id,
                        'type'       => $type,
                    );
                }
                break;
        }
    }

    private function validate_text(
        string $control_id,
        $value
    ): void {

        if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Control "%s" requires a text value.',
                    $control_id
                )
            );
        }
    }

    private function validate_number(
        string $control_id,
        $value
    ): void {

        if ( ! is_numeric( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Control "%s" requires a numeric value.',
                    $control_id
                )
            );
        }
    }

    private function validate_switcher(
        string $control_id,
        $value
    ): void {

        if (
            ! in_array(
                $value,
                array( 'yes', 'no', true, false, 1, 0, '1', '0' ),
                true
            )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Control "%s" requires a valid switcher value.',
                    $control_id
                )
            );
        }
    }

    private function validate_options(
        string $control_id,
        array $control,
        $value
    ): void {

        $options = $control['options'] ?? array();

        if ( ! is_array( $options ) || empty( $options ) ) {
            return;
        }

        if ( ! array_key_exists( $value, $options ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Invalid option supplied for control "%s".',
                    $control_id
                )
            );
        }
    }

    private function validate_url(
        string $control_id,
        $value
    ): void {

        if (
            ! is_array( $value ) ||
            ! isset( $value['url'] ) ||
            ! is_string( $value['url'] )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Control "%s" requires a valid URL structure.',
                    $control_id
                )
            );
        }
    }

    /**
     * Validate Elementor media control values.
     */
    private function validate_media(
        string $control_id,
        $value
    ): void {

        if ( ! is_array( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Media control "%s" requires an array value.',
                    $control_id
                )
            );
        }

        if ( empty( $value ) ) {
            return;
        }

        // Validate attachment ID.
        if (
            isset( $value['id'] ) &&
            '' !== $value['id'] &&
            ! is_numeric( $value['id'] )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Media control "%s" requires a valid attachment ID.',
                    $control_id
                )
            );
        }

        // Validate media URL.
        if (
            isset( $value['url'] ) &&
            ! is_string( $value['url'] )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Media control "%s" requires a valid URL.',
                    $control_id
                )
            );
        }

        // Validate image size.
        if (
            isset( $value['size'] ) &&
            ! is_string( $value['size'] )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Media control "%s" requires a valid image size.',
                    $control_id
                )
            );
        }

        if (
            empty( $value['id'] ) &&
            empty( $value['url'] )
        ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Media control "%s" requires an attachment ID or URL.',
                    $control_id
                )
            );
        }
    }

    /**
     * Validate Elementor image dimension control values.
     */
    private function validate_image_dimensions(
        string $control_id,
        $value
    ): void {

        if ( ! is_array( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Image dimensions control "%s" requires an array value.',
                    $control_id
                )
            );
        }

        $allowed_dimensions = array( 'width', 'height' );

        foreach ( $value as $dimension => $dimension_value ) {

            if ( ! in_array( $dimension, $allowed_dimensions, true ) ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Unknown dimension "%s" in control "%s".',
                        (string) $dimension,
                        $control_id
                    )
                );
            }

            if (
                '' !== $dimension_value &&
                (
                    ! is_numeric( $dimension_value ) ||
                    (float) $dimension_value < 0
                )
            ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Dimension "%s" in control "%s" must be a non-negative number.',
                        $dimension,
                        $control_id
                    )
                );
            }
        }
    }

    /**
     * Validate Elementor gallery control values.
     */
    private function validate_gallery(
        string $control_id,
        $value
    ): void {

        if ( ! is_array( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Gallery control "%s" requires an array value.',
                    $control_id
                )
            );
        }

        foreach ( $value as $index => $image ) {

            if (
                ! is_array( $image ) ||
                ! isset( $image['id'] ) ||
                ! is_numeric( $image['id'] )
            ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Gallery control "%s" contains an invalid image at index %s.',
                        $control_id,
                        (string) $index
                    )
                );
            }
        }
    }

    /**
     * Retrieve nested field definitions from an Elementor control.
     */
    private function get_nested_control_fields( array $control ): array {

        foreach ( array( 'fields', 'controls', 'sub_controls' ) as $key ) {

            if (
                isset( $control[ $key ] ) &&
                is_array( $control[ $key ] ) &&
                ! empty( $control[ $key ] )
            ) {
                return $control[ $key ];
            }
        }

        return array();
    }

    /**
     * Validate nested Elementor control fields.
     */
    private function validate_nested_fields(
        string $control_id,
        array $fields,
        array $values,
        int $depth
    ): void {

        foreach ( $values as $field_id => $field_value ) {

            if (
                ! is_string( $field_id ) ||
                ! array_key_exists( $field_id, $fields )
            ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Unknown field "%s" in control "%s".',
                        (string) $field_id,
                        $control_id
                    )
                );
            }

            $this->validate(
                $control_id . '.' . $field_id,
                $fields[ $field_id ],
                $field_value,
                $depth + 1
            );
        }
    }

    /**
     * Validate Elementor repeater values.
     */
    private function validate_repeater(
        string $control_id,
        array $control,
        $value,
        int $depth
    ): void {

        if ( ! is_array( $value ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Repeater control "%s" requires an array value.',
                    $control_id
                )
            );
        }

        $fields = $control['fields'] ?? array();

        if ( ! is_array( $fields ) || empty( $fields ) ) {
            throw new InvalidArgumentException(
                sprintf(
                    'Repeater control "%s" has no registered field definitions.',
                    $control_id
                )
            );
        }

        foreach ( $value as $index => $item ) {

            if ( ! is_array( $item ) ) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Repeater "%s" item %s must be an array.',
                        $control_id,
                        (string) $index
                    )
                );
            }

            $this->validate_nested_fields(
                $control_id,
                $fields,
                $item,
                $depth
            );
        }
    }
}
