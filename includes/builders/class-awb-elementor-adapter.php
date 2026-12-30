<?php
/**
 * Elementor native page generation adapter.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Elementor_Adapter {

    private AWB_Elementor_Generation_Engine $generation_engine;

    public function __construct(
        AWB_Elementor_Generation_Engine $generation_engine
    ) {
        $this->generation_engine = $generation_engine;
    }

    /**
     * Check Elementor availability.
     */
    public function is_available(): bool {

        return class_exists( '\Elementor\Plugin' )
            && did_action( 'elementor/loaded' );
    }

    /**
     * Create a native Elementor page.
     */
    public function create_page( array $data ): array {

        if ( ! $this->is_available() ) {
            throw new RuntimeException(
                'Elementor is not active.'
            );
        }

        $title = sanitize_text_field(
            $data['title'] ?? ''
        );

        if ( '' === $title ) {
            throw new InvalidArgumentException(
                'Page title is required.'
            );
        }

        /*
         * Hero content.
         */
        $heading = sanitize_text_field(
            $data['heading'] ?? 'Build Something Extraordinary.'
        );

        $description = sanitize_textarea_field(
            $data['description'] ?? 'We create beautiful digital experiences for modern businesses.'
        );

        $button_text = sanitize_text_field(
            $data['button_text'] ?? 'Get Started'
        );

        $button_url = esc_url_raw(
            $data['button_url'] ?? ''
        );

        /*
         * Generate native Elementor widgets.
         */
        // $heading_widget = AWB_Elementor_Heading::build(
        //     $heading,
        //     array(
        //         'tag'         => 'h1',
        //         'align'       => 'center',
        //         'color'       => '#FFFFFF',
        //         'font_size'   => 48,
        //         'font_weight' => '700',
        //         'line_height' => 1.15,
        //     )
        // );

        // $text_widget = AWB_Elementor_Text::build(
        //     '<p>' . esc_html( $description ) . '</p>',
        //     array(
        //         'align' => 'center',
        //         'color' => '#D1C8E8',
        //     )
        // );

        // $button_widget = AWB_Elementor_Button::build(
        //     $button_text,
        //     $button_url,
        //     array(
        //         'align'         => 'center',
        //         'background'    => '#8055F5',
        //         'text_color'    => '#FFFFFF',
        //         'border_radius' => 8,
        //         'padding_x'     => 28,
        //         'padding_y'     => 14,
        //     )
        // );

        /*
         * Generate the hero container.
         */
        // $hero = AWB_Elementor_Container::build(
        //     array(
        //         'content_width'   => 'boxed',
        //         'width'           => array(
        //             'unit' => '%',
        //             'size' => 100,
        //         ),

        //         'min_height'      => array(
        //             'unit' => 'px',
        //             'size' => 560,
        //         ),

        //         'flex_direction'  => 'column',
        //         'justify_content' => 'center',
        //         'align_items'     => 'center',

        //         'padding'         => array(
        //             'unit'      => 'px',
        //             'top'       => '100',
        //             'right'     => '24',
        //             'bottom'    => '100',
        //             'left'      => '24',
        //             'isLinked'  => false,
        //         ),

        //         'background_background' => 'classic',
        //         'background_color'      => '#171329',
        //     ),
        //     array(
        //         $heading_widget,
        //         $text_widget,
        //         $button_widget,
        //     )
        // );

        /*
         * Create WordPress draft.
         */
        $page_id = wp_insert_post(
            array(
                'post_type'    => 'page',
                'post_status'  => 'draft',
                'post_title'   => $title,
                'post_content' => '',
            ),
            true
        );

        if ( is_wp_error( $page_id ) ) {
            throw new RuntimeException(
                $page_id->get_error_message()
            );
        }

        try {

            /*
             * Hide the theme's default page title.
             * Keep the normal theme header and footer.
             */
            update_post_meta(
                $page_id,
                '_elementor_page_settings',
                array(
                    'hide_title' => 'yes',
                )
            );

            update_post_meta(
                $page_id,
                '_elementor_edit_mode',
                'builder'
            );

            /*
             * Initialize the Elementor document.
             */
            $document = \Elementor\Plugin::$instance
                ->documents
                ->get( $page_id );

            if ( ! $document ) {
                throw new RuntimeException(
                    'Unable to initialize Elementor document.'
                );
            }

            /*
            * Generate Elementor element tree.
            */
            $generated = $this->generation_engine->generate(
                array(
                    'elements' => $data['elements'] ?? array(),
                )
            );

            $elements = $generated['elements'];

            /*
            * Save native Elementor elements.
            */
            $saved = $document->save(
                array(
                    'elements' => $elements,
                    'settings' => array(),
                )
            );

            if ( false === $saved ) {
                throw new RuntimeException(
                    'Elementor document could not be saved.'
                );
            }

            return array(
                'page_id'     => (int) $page_id,
                'title'       => get_the_title( $page_id ),
                'status'      => 'draft',
                'builder'     => 'elementor',
                'version'     => ELEMENTOR_VERSION,
                'edit_url'    => get_edit_post_link(
                    $page_id,
                    'raw'
                ),
                'preview_url' => get_preview_post_link(
                    $page_id
                ),
                'message' => 'Elementor page draft and content generated successfully.',
                'elements_generated' => count( $elements ),
            );

        } catch ( Throwable $error ) {

            wp_delete_post( $page_id, true );

            throw $error;
        }
    }
    /**
     * Return verified Elementor generation capabilities.
     */
    public function get_generation_capabilities(): array {

        return array(
            'page_creation' => true,

            'document_initialization' => true,

            /*
            * Native widget generation is not yet enabled.
            */
            'widget_generation' => false,

            'supported_widget_types' => array(),

            'supported_control_types' => array(),
        );
    }

}
