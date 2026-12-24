<?php
/** MCP tool definitions and execution. */
defined( 'ABSPATH' ) || exit;

final class AWB_Tools {
    private AWB_Builder_Registry $registry;

    private AWB_Elementor_Adapter $elementor;

    private AWB_Widget_Registry $widget_registry;

    private AWB_Widget_Schema $widget_schema;

    private AWB_Widget_Structure_Inspector $structure_inspector;

    public function __construct(
        AWB_Builder_Registry $registry,
        AWB_Elementor_Adapter $elementor,
        AWB_Widget_Registry $widget_registry,
        AWB_Widget_Schema $widget_schema,
        AWB_Widget_Structure_Inspector $structure_inspector
    ) {
        $this->registry  = $registry;
        $this->elementor = $elementor;
        $this->widget_registry = $widget_registry;
        $this->widget_schema = $widget_schema;
        $this->structure_inspector  = $structure_inspector;
    }

    public function definitions(): array {
        return array(
            array(
                'name'        => 'get_site_info',
                'description' => 'Get basic information about this WordPress website and the current connected account.',
                'inputSchema' => array( 'type' => 'object', 'properties' => (object) array(), 'additionalProperties' => false ),
            ),
            array(
                'name'        => 'get_available_builders',
                'description' => 'Detect which supported page builders are installed and available. Detection does not mean generation support is implemented yet.',
                'inputSchema' => array( 'type' => 'object', 'properties' => (object) array(), 'additionalProperties' => false ),
            ),
            array(
                'name'        => 'create_page_draft',
                'description' => 'Create a WordPress page as a draft. The supplied content is sanitized HTML; this initial tool does not yet create native page-builder layouts.',
                'inputSchema' => array(
                    'type'                 => 'object',
                    'properties'           => array(
                        'title'   => array( 'type' => 'string', 'description' => 'The page title.' ),
                        'content' => array( 'type' => 'string', 'description' => 'Optional page body content in HTML.' ),
                    ),
                    'required'             => array( 'title' ),
                    'additionalProperties' => false,
                ),
            ),

            array(
                'name'        => 'create_elementor_page',

                'description' => 'Create a native Elementor page with editable containers, heading, text editor and button widgets.',

                'inputSchema' => array(
                    'type'       => 'object',

                    'properties' => array(

                        'title' => array(
                            'type'        => 'string',
                            'description' => 'WordPress page title.',
                        ),

                        'heading' => array(
                            'type'        => 'string',
                            'description' => 'Hero heading.',
                        ),

                        'description' => array(
                            'type'        => 'string',
                            'description' => 'Hero description.',
                        ),

                        'button_text' => array(
                            'type'        => 'string',
                            'description' => 'Hero button label.',
                        ),

                        'button_url' => array(
                            'type'        => 'string',
                            'description' => 'Hero button destination URL.',
                        ),
                    ),

                    'required' => array( 'title' ),

                    'additionalProperties' => false,
                ),
            ),

            array(
                'name' => 'get_elementor_widgets',

                'description' => 'Discover all registered Elementor widgets and their metadata.',

                'inputSchema' => array(
                    'type' => 'object',

                    'properties' => array(
                        'search' => array(
                            'type' => 'string',
                            'description' => 'Optional widget name or keyword filter.',
                        ),

                        'limit' => array(
                            'type' => 'integer',
                            'description' => 'Maximum number of widgets to return.',
                        ),
                    ),

                    'additionalProperties' => false,
                ),
            ),

            array(
                'name' => 'get_elementor_widget_schema',

                'description' => 'Retrieve all available controls and settings for an Elementor widget.',

                'inputSchema' => array(
                    'type' => 'object',

                    'properties' => array(
                        'widget_name' => array(
                            'type' => 'string',
                            'description' => 'Elementor widget identifier, such as button or heading.',
                        ),
                    ),

                    'required' => array('widget_name'),

                    'additionalProperties' => false,
                ),
            ),

            array(
                'name' => 'get_elementor_widget_structure',

                'description' => 'Inspect the registered control structures of an Elementor widget, including collections, media controls, nested fields and complex data structures.',

                'inputSchema' => array(
                    'type' => 'object',

                    'properties' => array(
                        'widget_name' => array(
                            'type' => 'string',
                            'description' => 'Registered Elementor widget identifier, such as image-carousel or heading.',
                        ),
                    ),

                    'required' => array( 'widget_name' ),

                    'additionalProperties' => false,
                ),
            ),


        );
    }

    public function call( string $name, array $arguments ) {
        switch ( $name ) {
            case 'get_site_info':
                return array(
                    'site_name'    => get_bloginfo( 'name' ),
                    'site_url'     => home_url( '/' ),
                    'wp_version'   => get_bloginfo( 'version' ),
                    'php_version'  => PHP_VERSION,
                    'plugin'       => array( 'name' => 'AI Website Builder', 'version' => AWB_VERSION ),
                    'current_user' => wp_get_current_user()->user_login,
                );

            case 'get_available_builders':
                return array( 'builders' => $this->registry->get_available_builders() );

            case 'create_page_draft':
                $title = isset( $arguments['title'] ) ? sanitize_text_field( $arguments['title'] ) : '';
                if ( '' === $title ) {
                    throw new InvalidArgumentException( 'A non-empty page title is required.' );
                }

                $content = isset( $arguments['content'] ) ? wp_kses_post( $arguments['content'] ) : '';
                $page_id = wp_insert_post(
                    array(
                        'post_type'    => 'page',
                        'post_status'  => 'draft',
                        'post_title'   => $title,
                        'post_content' => $content,
                    ),
                    true
                );

                if ( is_wp_error( $page_id ) ) {
                    throw new RuntimeException( $page_id->get_error_message() );
                }

                return array(
                    'page_id'    => (int) $page_id,
                    'title'      => get_the_title( $page_id ),
                    'status'     => 'draft',
                    'edit_url'   => get_edit_post_link( $page_id, 'raw' ),
                    'preview_url'=> get_preview_post_link( $page_id ),
                    'notice'     => 'Created as a WordPress draft. Native page-builder generation is a later milestone.',
                );

            case 'create_elementor_page':

                if ( ! $this->elementor->is_available() ) {
                    throw new RuntimeException(
                        'Elementor is not installed or activated.'
                    );
                }

                return $this->elementor->create_page(
                    $arguments
                );

            case 'get_elementor_widgets':

                if ( ! $this->elementor->is_available() ) {
                    throw new RuntimeException(
                        'Elementor is not active.'
                    );
                }

                return $this->widget_registry->get_widgets(
                    sanitize_text_field(
                        $arguments['search'] ?? ''
                    ),
                    min(
                        500,
                        max( 1, absint( $arguments['limit'] ?? 100 ) )
                    )
                );


            case 'get_elementor_widget_schema':

                if ( ! $this->elementor->is_available() ) {
                    throw new RuntimeException(
                        'Elementor is not active.'
                    );
                }

                return $this->widget_schema->normalize(
                    sanitize_key(
                        $arguments['widget_name'] ?? ''
                    )
                );


            case 'get_elementor_widget_structure':

                if ( ! $this->elementor->is_available() ) {
                    throw new RuntimeException(
                        'Elementor is not active.'
                    );
                }

                $widget_name = sanitize_key(
                    $arguments['widget_name'] ?? ''
                );

                if ( '' === $widget_name ) {
                    throw new InvalidArgumentException(
                        'A valid widget name is required.'
                    );
                }

                return $this->structure_inspector->inspect(
                    $widget_name
                );

        }

        throw new InvalidArgumentException( 'Unknown tool: ' . $name );
    }
}
