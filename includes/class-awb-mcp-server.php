<?php
/** Minimal MCP JSON-RPC server over the WordPress REST API. */
defined( 'ABSPATH' ) || exit;

final class AWB_MCP_Server {
    private const NAMESPACE = 'awb-mcp/v1';
    private const PROTOCOL_VERSION = '2025-11-25';
    private AWB_Tools $tools;

    public function __construct( AWB_Tools $tools ) {
        $this->tools = $tools;
    }

    public function register_routes(): void {
        add_action( 'rest_api_init', function () {
            register_rest_route(
                self::NAMESPACE,
                '/mcp',
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'handle_request' ),
                    'permission_callback' => array( $this, 'permissions_check' ),
                )
            );
        } );
    }

    public function permissions_check( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() || ! current_user_can( 'edit_pages' ) ) {
            return new WP_Error( 'awb_forbidden', 'Authentication with an account that can edit pages is required.', array( 'status' => 401 ) );
        }

        // Reject cross-origin browser requests. Native MCP clients may omit Origin.
        $origin = $request->get_header( 'origin' );
        if ( $origin ) {
            $origin_host = wp_parse_url( $origin, PHP_URL_HOST );
            $site_host   = wp_parse_url( home_url(), PHP_URL_HOST );
            if ( ! $origin_host || ! $site_host || strtolower( $origin_host ) !== strtolower( $site_host ) ) {
                return new WP_Error( 'awb_invalid_origin', 'Cross-origin MCP requests are not allowed.', array( 'status' => 403 ) );
            }
        }

        return true;
    }

    public function handle_request( WP_REST_Request $request ): WP_REST_Response {
        $payload = $request->get_json_params();
        if ( ! is_array( $payload ) || empty( $payload['jsonrpc'] ) || '2.0' !== $payload['jsonrpc'] || empty( $payload['method'] ) ) {
            return new WP_REST_Response( $this->error_response( null, -32600, 'Invalid JSON-RPC request.' ), 400 );
        }

        $id     = $payload['id'] ?? null;
        $method = sanitize_text_field( $payload['method'] );
        $params = isset( $payload['params'] ) && is_array( $payload['params'] ) ? $payload['params'] : array();

        // Notifications do not receive a JSON-RPC response.
        if ( str_starts_with( $method, 'notifications/' ) ) {
            return new WP_REST_Response( null, 202 );
        }

        try {
            switch ( $method ) {
                case 'initialize':
                    $result = array(
                        'protocolVersion' => self::PROTOCOL_VERSION,
                        'capabilities'    => array( 'tools' => array( 'listChanged' => false ) ),
                        'serverInfo'      => array( 'name' => 'ai-website-builder', 'version' => AWB_VERSION ),
                        'instructions' => 'Use get_available_builders to inspect supported builders. Use create_elementor_page to generate native editable Elementor pages when Elementor is active. All generated pages are saved as drafts.',
                    );
                    break;

                case 'ping':
                    $result = new stdClass();
                    break;

                case 'tools/list':
                    $result = array( 'tools' => $this->tools->definitions() );
                    break;

                case 'tools/call':
                    $tool_name = isset( $params['name'] ) ? sanitize_key( $params['name'] ) : '';
                    $arguments = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
                    $data      = $this->tools->call( $tool_name, $arguments );
                    $result    = array(
                        'content' => array(
                            array( 'type' => 'text', 'text' => wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ),
                        ),
                        'structuredContent' => $data,
                        'isError' => false,
                    );
                    break;

                default:
                    return new WP_REST_Response( $this->error_response( $id, -32601, 'Method not found: ' . $method ), 200 );
            }

            return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ), 200 );
        } catch ( Throwable $error ) {
            if ( 'tools/call' === $method ) {
                $result = array(
                    'content' => array( array( 'type' => 'text', 'text' => $error->getMessage() ) ),
                    'isError' => true,
                );
                return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ), 200 );
            }
            return new WP_REST_Response( $this->error_response( $id, -32603, 'Internal server error.' ), 200 );
        }
    }

    private function error_response( $id, int $code, string $message ): array {
        return array(
            'jsonrpc' => '2.0',
            'id'      => $id,
            'error'   => array( 'code' => $code, 'message' => $message ),
        );
    }
}
