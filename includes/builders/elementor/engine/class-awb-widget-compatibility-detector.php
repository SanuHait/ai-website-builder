<?php
/**
 * Evaluates Elementor widget generation compatibility.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Widget_Compatibility_Detector {

    private AWB_Widget_Structure_Inspector $inspector;

    private AWB_Widget_Schema $schema;

    private AWB_Elementor_Adapter $adapter;

    public function __construct(
        AWB_Widget_Structure_Inspector $inspector,
        AWB_Widget_Schema $schema,
        AWB_Elementor_Adapter $adapter
    ) {
        $this->inspector = $inspector;
        $this->schema    = $schema;
        $this->adapter   = $adapter;
    }

    /**
     * Evaluate a registered Elementor widget.
     */
    public function inspect( string $widget_name ): array {

        $widget_name = sanitize_key( $widget_name );

        if ( '' === $widget_name ) {
            return $this->error_response(
                'A valid widget name is required.'
            );
        }

        /*
         * Normalize the widget schema first.
         */
        $schema = $this->schema->normalize( $widget_name );

        if ( isset( $schema['error'] ) ) {
            return $this->error_response(
                $schema['error'],
                $widget_name
            );
        }

        /*
         * Inspect the widget's actual control structures.
         */
        $inspection = $this->inspector->inspect(
            $widget_name
        );

        if ( isset( $inspection['error'] ) ) {
            return $this->error_response(
                $inspection['error'],
                $widget_name
            );
        }

        /*
         * Get verified generation capabilities.
         */
        if ( ! method_exists(
            $this->adapter,
            'get_generation_capabilities'
        ) ) {
            return $this->error_response(
                'Elementor generation capabilities are unavailable.',
                $widget_name
            );
        }

        $capabilities = $this->adapter->get_generation_capabilities(
            $widget_name
        );

        /*
         * Collect all inspected controls recursively.
         */
        $controls = array();

        foreach ( $inspection['structures'] as $structure ) {
            $this->collect_controls(
                $structure,
                $controls
            );
        }

        $supported_controls   = array();
        $unsupported_controls = array();
        $review_controls      = array();

        $supported_types = $capabilities['supported_control_types']
            ?? array();

        if ( ! is_array( $supported_types ) ) {
            $supported_types = array();
        }

        foreach ( $controls as $control ) {

            $type = $control['type'] ?? 'unknown';

            $classification = $control['classification'] ?? 'unknown';

            if ( 'depth_limit_reached' === $classification ) {
                $review_controls[] = $control;
                continue;
            }

            if ( 'unknown' === $classification ) {
                $review_controls[] = $control;
                continue;
            }

            if ( in_array( $type, $supported_types, true ) ) {
                $supported_controls[] = $control;
                continue;
            }

            $unsupported_controls[] = $control;
        }

        /*
         * Check whether the widget itself has a verified
         * generation implementation.
         */
        $widget_generation = ! empty(
            $capabilities['widget_generation']
        );

        $supported_widgets = $capabilities['supported_widget_types']
            ?? array();

        if ( ! is_array( $supported_widgets ) ) {
            $supported_widgets = array();
        }

        $widget_registered_for_generation = in_array(
            $widget_name,
            $supported_widgets,
            true
        );

        /*
         * Determine compatibility conservatively.
         */
        $compatibility = 'unsupported';

        $generation_supported = false;

        $reasons = array();

        if ( ! $widget_generation ) {

            $reasons[] = 'Native Elementor widget generation is not implemented by the adapter.';

        } elseif ( ! $widget_registered_for_generation ) {

            $reasons[] = 'No verified generation implementation is registered for this widget.';

        } elseif ( ! empty( $review_controls ) ) {

            $compatibility = 'needs_review';

            $reasons[] = 'Some control structures require further inspection.';

        } elseif ( ! empty( $unsupported_controls ) ) {

            $compatibility = 'partially_supported';

            $generation_supported = false;

            $reasons[] = 'Some controls do not have verified generation support.';

        } else {

            $compatibility = 'supported';

            $generation_supported = true;

            $reasons[] = 'All inspected controls have verified generation support.';
        }

        if (
            empty( $inspection['summary']['depth_limit_reached'] ) &&
            empty( $inspection['summary']['unknown_structures'] )
        ) {
            $inspection_complete = true;
        } else {
            $inspection_complete = false;
        }

        return array(
            'widget' => $inspection['widget'],

            'compatibility' => $compatibility,

            'generation_supported' => $generation_supported,

            'inspection_complete' => $inspection_complete,

            'summary' => array(
                'total_controls' => count( $controls ),
                'supported_controls' => count( $supported_controls ),
                'unsupported_controls' => count( $unsupported_controls ),
                'review_controls' => count( $review_controls ),
            ),

            'supported_features' => $supported_controls,

            'limitations' => $unsupported_controls,

            'warnings' => $review_controls,

            'reasons' => $reasons,

            'detector_version' => '1.0.0',
        );
    }

    /**
     * Assess widget compatibility using an actual validation report.
     */
    public function assess_validation_report( array $report ): array {

        $review_required = $report['review_required'] ?? array();

        if ( ! is_array( $review_required ) ) {
            return array(
                'status'  => 'invalid_report',
                'message' => 'Validation report has an invalid structure.',
            );
        }

        if ( ! empty( $review_required ) ) {
            return array(
                'status'          => 'needs_review',
                'review_required' => $review_required,
            );
        }

        return array(
            'status'          => 'validated',
            'review_required' => array(),
        );
    }

    /**
     * Collect inspected controls recursively.
     */
    private function collect_controls(
        array $structure,
        array &$controls
    ): void {

        $controls[] = array(
            'id' => $structure['id'] ?? '',
            'type' => $structure['type'] ?? 'unknown',
            'classification' => $structure['classification'] ?? 'unknown',
        );

        foreach ( $structure['fields'] ?? array() as $field ) {

            if ( is_array( $field ) ) {
                $this->collect_controls(
                    $field,
                    $controls
                );
            }
        }
    }

    /**
     * Return a consistent error response.
     */
    private function error_response(
        string $message,
        string $widget_name = ''
    ): array {

        return array(
            'error' => true,
            'widget_name' => $widget_name,
            'message' => $message,
            'compatibility' => 'needs_review',
            'generation_supported' => false,
        );
    }
}
