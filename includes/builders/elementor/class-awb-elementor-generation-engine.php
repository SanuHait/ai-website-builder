<?php
/**
 * Coordinates dynamic Elementor page generation.
 *
 * @package AIWebsiteBuilder
 */

defined( 'ABSPATH' ) || exit;

final class AWB_Elementor_Generation_Engine {

    private AWB_Elementor_Element_Factory $factory;

    /**
     * Maximum number of root elements in one generation request.
     */
    private const MAX_ROOT_ELEMENTS = 500;

    public function __construct(
        AWB_Elementor_Element_Factory $factory
    ) {
        $this->factory = $factory;
    }

    /**
     * Generate native Elementor element data from a page definition.
     *
     * Expected structure:
     *
     * array(
     *     'elements' => array(
     *         array(
     *             'type'        => 'widget',
     *             'widget_type' => 'heading',
     *             'settings'    => array(),
     *         ),
     *     ),
     * )
     */
    public function generate( array $page_definition ): array {

        if (
            ! isset( $page_definition['elements'] ) ||
            ! is_array( $page_definition['elements'] )
        ) {
            throw new InvalidArgumentException(
                'A valid elements array is required.'
            );
        }

        $definitions = $page_definition['elements'];

        if ( empty( $definitions ) ) {
            throw new InvalidArgumentException(
                'At least one Elementor element is required.'
            );
        }

        if ( count( $definitions ) > self::MAX_ROOT_ELEMENTS ) {
            throw new InvalidArgumentException(
                'The page contains too many root elements.'
            );
        }

        $elements = array();

        foreach ( $definitions as $definition ) {

            if ( ! is_array( $definition ) ) {
                throw new InvalidArgumentException(
                    'Every Elementor element definition must be an array.'
                );
            }

            $elements[] = $this->factory->create_element(
                $definition
            );
        }

        $validation_reports = $this->factory->get_validation_reports();

        return array(
            'elements' => $elements,

            'summary'  => array(
                'root_elements' => count( $elements ),
                'generated'     => true,
            ),

            'validation' => array(
                'status' => empty( $validation_reports )
                    ? 'validated'
                    : 'review_required',

                'review_required' => $validation_reports,
            ),
        );
    }
}
