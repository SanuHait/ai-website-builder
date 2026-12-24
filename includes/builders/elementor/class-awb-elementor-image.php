<?php
/**
 * Elementor image widget generator.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Elementor_Image {

    public static function build(
        int $attachment_id,
        array $options = array()
    ): array {

        $attachment_id = absint( $attachment_id );

        $image_url = wp_get_attachment_image_url(
            $attachment_id,
            'full'
        );

        if ( ! $image_url ) {
            throw new InvalidArgumentException(
                'Valid WordPress image attachment required.'
            );
        }

        $defaults = array(
            'alt'   => get_post_meta(
                $attachment_id,
                '_wp_attachment_image_alt',
                true
            ),
            'align' => 'center',
            'width' => 100,
        );

        $options = wp_parse_args( $options, $defaults );

        return array(
            'id'         => self::generate_id(),
            'elType'     => 'widget',
            'widgetType' => 'image',
            'isInner'    => false,

            'settings'   => array(
                'image' => array(
                    'id'  => $attachment_id,
                    'url' => esc_url_raw( $image_url ),
                ),

                'image_size' => 'full',

                'image_custom_dimension' => array(
                    'width'  => '',
                    'height' => '',
                ),

                'align' => sanitize_text_field( $options['align'] ),

                'width' => array(
                    'unit' => '%',
                    'size' => min( 100, absint( $options['width'] ) ),
                ),
            ),

            'elements' => array(),
        );
    }

    private static function generate_id(): string {
        return substr(
            str_replace( '-', '', wp_generate_uuid4() ),
            0,
            8
        );
    }
}
