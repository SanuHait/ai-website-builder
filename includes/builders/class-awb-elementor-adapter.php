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
        AWB_Elementor_Generation_Engine $generation_engine,
        AWB_Widget_Registry $widget_registry
    ) {
        $this->generation_engine = $generation_engine;
        $this->widget_registry  = $widget_registry;
    }

    private AWB_Widget_Registry $widget_registry;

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
                'page_id'            => (int) $page_id,
                'title'              => get_the_title( $page_id ),
                'status'             => 'draft',
                'builder'            => 'elementor',
                'version'            => ELEMENTOR_VERSION,
                'edit_url'           => get_edit_post_link( $page_id, 'raw' ),
                'preview_url'        => get_preview_post_link( $page_id ),
                'message'            => 'Elementor page draft and content generated successfully.',
                'elements_generated' => count( $elements ),
                'validation'         => $generated['validation'],
            );

        } catch ( Throwable $error ) {

            wp_delete_post( $page_id, true );

            throw $error;
        }
    }
    /**
     * Return Elementor generation capabilities.
     */
    public function get_generation_capabilities(
        string $widget_name = ''
    ): array {

        $capabilities = array(
            'elementor_available' => $this->is_available(),

            'page_creation' => true,

            'document_initialization' => true,

            'widget_generation' => false,

            'supported_widget_types' => array(),

            'supported_control_types' => array(),

            'widget_registered' => false,

            'provider' => null,

            'widget_name' => $widget_name,
        );

        if ( ! $this->is_available() || '' === $widget_name ) {
            return $capabilities;
        }

        try {

            $schema = $this->widget_registry->get_widget_schema(
                sanitize_key( $widget_name )
            );

            $capabilities['widget_registered'] = true;

            /*
            * Resolve the actual registered widget provider.
            */
            $provider = $this->widget_registry->get_widget_provider(
                \Elementor\Plugin::$instance
                    ->widgets_manager
                    ->get_widget_types()[ sanitize_key( $widget_name ) ]
            );

            $capabilities['provider'] = $provider;

        } catch ( Throwable $error ) {

            $capabilities['widget_registered'] = false;

            $capabilities['registration_error'] = $error->getMessage();
        }

        return $capabilities;
    }
}
