<?php
// phpcs:ignore
if (! defined('ABSPATH') ) {
    exit;
}
/**
 * Register new abilities and their categories beneath.
 *
 * @package MaxBoxy
 */


// First, register a category, or use one of the existing categories.
add_action( 'wp_abilities_api_categories_init', 'maxboxy_register_ability_category' );
/**
 * Register a custom ability category.
 *
 * @return void
 */
if (! function_exists('maxboxy_register_ability_category') ) {
    
    function maxboxy_register_ability_category() {
        wp_register_ability_category(
            'maxboxy-ai-tools',
            array(
                'label'       => __( 'MaxBoxy AI Tools', 'maxboxy' ),
                'description' => __( 'Abilities of the MaxBoxy theme that provide AI-powered functionality.', 'maxboxy' ),
            )
        );
    }

}

// Register an ability and apply it to the previously registered category.
add_action( 'wp_abilities_api_init', 'maxboxy_register_abilities' );

if (! function_exists('maxboxy_register_abilities') ) {

    function maxboxy_register_abilities() {
        if ( ! function_exists( 'wp_register_ability' ) ) {
            return;
        }

        // Register the ability to list all block patterns.
        wp_register_ability( 'maxboxy/panel-options', array(
            'label' => __( 'MaxBoxy - Get or Update MaxBoxy Panel Options', 'maxboxy' ),
            'description' => __( 'Read or update options for a specific FloatAny (float_any) or InjectAny (inject_any) panel. Provide panel_id. If panel_id is omitted, this ability lists accessible panel IDs and titles for both strains. Before updating an option, consult the official MaxBoxy documentation for its valid values: https://maxpressy.com/maxboxy/documentation/. The loading_options fields auto_loading, test_mode, and location accept only their documented values. panel_roles depends on panel_type and post_type; rotator_* options are available only when panel_roles includes role-rotator.', 'maxboxy' ),
            'category' => 'maxboxy-ai-tools',
            // WordPress 7.2 adds this argument; omit it on earlier supported versions with an empty array.
            ...( method_exists( 'WP_Ability', 'get_required_capabilities' ) ? array( 'required_capabilities' => array( 'edit_posts' ) ) : array() ),
            'execute_callback' => 'maxboxy_ability_callback_get_maxboxy_panel_options',
            'permission_callback' => function( $input ) {
                $panel_id = isset( $input['panel_id'] ) ? absint( $input['panel_id'] ) : 0;
                if ( ! $panel_id ) {
                    return current_user_can( 'edit_posts' );
                }

                $post = get_post( $panel_id );
                if ( ! $post ) {
                    return new WP_Error( 'maxboxy_invalid_panel', __( 'A valid panel ID is required.', 'maxboxy' ) );
                }

                if ( ! in_array( $post->post_type, array( 'inject_any', 'float_any' ), true ) ) {
                    // Let the callback return the specific unsupported panel type error.
                    return true;
                }

                if ( ! current_user_can( 'edit_post', $panel_id ) ) {
                    return false;
                }

                return true;
            },
            'meta' => array(
                'public'       => true,
                'show_in_rest' => true,
                'mcp'          => array(
                    'public' => true,
                ),
                'annotations'  => array(
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => true, // Idempotent describes what happens if the same ability runs more than once with the same input:
                                           // true — means repeating it has no additional effect after the first run. For example, “set the page title to About” is idempotent: running it again leaves the title as About. 
                                           // Esencially, check is it the same result (effect) each time? Idempotent does not check if the returned data is identical each time. Idempotence describes repeated calls’ effects, not whether the returned data is permanently identical.
                ),
            ),
            /**
             * JSON Schema describing the data the ability expects when it runs.
             * WordPress uses it to validate the input and to tell clients,
             * including AI tools, which arguments they can provide
             */
            'input_schema' => [
                'type'       => 'object',
                'properties' => [
                    'panel_id' => [
                        'type'        => 'integer',
                        'minimum'     => 1,
                        'description' => __( 'Optional positive ID of a FloatAny (float_any) or InjectAny (inject_any) panel. Provide it to read or update that panel. Omit it to list accessible panel IDs and titles for both strains.', 'maxboxy' ),
                    ],
                    'action' => [
                        'type'        => 'string',
                        'enum'        => [ 'read', 'update' ],
                        'default'     => 'read',
                        'description' => __( 'Read the panel options (default), or update one existing option.', 'maxboxy' ),
                    ],
                    'option_group' => [
                        'type'        => 'string',
                        'enum'        => [ '', 'loading_options', 'style_options', 'conversion_options', 'conditional_options' ],
                        'default'     => '',
                        'description' => __( 'Leave empty when reading. Required when action is update. Use loading_options for auto_loading, location, or test_mode.', 'maxboxy' ),
                    ],
                    'option_key' => [
                        'type'        => 'string',
                        'description' => __( 'Existing option key to update. Nested option objects are replaced as a whole. Required when action is update.', 'maxboxy' ),
                    ],
                    'option_value' => [
                        'type'        => [ 'string', 'number', 'integer', 'boolean', 'object', 'array', 'null' ],
                        'description' => __( 'New value for the option. Use the same shape and value type as the existing option, and consult the official MaxBoxy documentation for valid values: https://maxpressy.com/maxboxy/documentation/. Validated loading_options values: auto_loading accepts "enabled" or "disabled"; test_mode accepts the strings "0" or "1" (default "0"); location accepts "head", "top", or "bottom" for inject_any, and "left-topped", "left-centered", "left-bottomed", "center", "topped-center", "center-bottomed", "right-topped", "right-centered", or "right-bottomed" for float_any. Defaults are "top" for inject_any and "center" for float_any.', 'maxboxy' ),
                    ],
                ],
                'additionalProperties' => false,
            ],
            'output_schema' => [
                'type'       => 'object',
                'properties' => [
                    'message' => [ 'type' => 'string' ],
                    'panels' => [
                        'type' => 'object',
                        'properties' => [
                            'inject_any' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'id' => [ 'type' => 'integer' ],
                                        'title' => [ 'type' => 'string' ],
                                    ],
                                    'required' => [ 'id', 'title' ],
                                ],
                            ],
                            'float_any' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'id' => [ 'type' => 'integer' ],
                                        'title' => [ 'type' => 'string' ],
                                    ],
                                    'required' => [ 'id', 'title' ],
                                ],
                            ],
                        ],
                    ],
                    'post_type' => [ 'type' => 'string' ],
                    'loading_options' => [
                        'type'        => 'object',
                        'description' => __( 'Update these fields using option_group "loading_options".', 'maxboxy' ),
                        'properties'  => [
                            'auto_loading' => [ 'type' => 'string' ],
                            'location' => [ 'type' => 'string' ],
                            'test_mode' => [ 'type' => 'string' ],
                        ],
                        'required' => [ 'auto_loading', 'location', 'test_mode' ],
                    ],

                    'style_options' => [
                        'type' => 'object',
                        'properties' => [
                            'panel_popup_style' => [ 'type' => 'string' ],
                            'zindex' => [ 'type' => 'string' ],
                            'use_overlay' => [ 'type' => 'string' ],
                            
                            // for injectAny
                            'set_sticky' => [ 'type' => 'string' ],
                            'box_align' => [ 'type' => 'string' ],

                            'panel_type' => [ 'type' => 'string' ],
                            'panel_roles' => [
                                'type' => 'array',
                                'items' => [ 'type' => 'string' ],
                                'description' => __( 'Allowed values depend on panel_type and post_type. For closer: FloatAny supports role-hidden, role-exit, role-banish, role-hoverer, and role-rotator; InjectAny supports the same set except role-exit. For toggler, both strains support role-rotator and role-igniter.', 'maxboxy' ),
                            ],
                            'rotator_on' => [ 'type' => 'string', 'description' => __( 'Returned and editable only when panel_roles includes role-rotator.', 'maxboxy' ) ],
                            'rotator_off' => [ 'type' => 'string', 'description' => __( 'Returned and editable only when panel_roles includes role-rotator.', 'maxboxy' ) ],
                            'rotator_close_pause' => [ 'type' => 'string', 'description' => __( 'Returned and editable only when panel_roles includes role-rotator.', 'maxboxy' ) ],
                            'rotator_repeat' => [ 'type' => 'string', 'description' => __( 'Returned and editable only when panel_roles includes role-rotator.', 'maxboxy' ) ],
                            'panel_additional_lable' => [ 'type' => 'string' ],
                            'add_classes' => [ 'type' => 'string' ],
                            'panel_popup_bg' => [
                                'type' => 'object',
                                'properties' => [
                                    'background-color' => [ 'type' => 'string' ],
                                    'background-image' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'url' => [ 'type' => 'string' ],
                                            'id' => [ 'type' => 'string' ],
                                            'width' => [ 'type' => 'string' ],
                                            'height' => [ 'type' => 'string' ],
                                            'thumbnail' => [ 'type' => 'string' ],
                                            'alt' => [ 'type' => 'string' ],
                                            'title' => [ 'type' => 'string' ],
                                            'description' => [ 'type' => 'string' ],
                                        ],
                                    ],
                                    'background-position' => [ 'type' => 'string' ],
                                    'background-repeat' => [ 'type' => 'string' ],
                                    'background-attachment' => [ 'type' => 'string' ],
                                    'background-size' => [ 'type' => 'string' ],
                                ],
                            ],
                            'panel_popup_color' => [ 'type' => 'string' ],
                            'panel_shut_bg' => [ 'type' => 'string' ],
                            'panel_shut_color' => [ 'type' => 'string' ],
                            'size_1' => [
                                'type' => 'object',
                                'properties' => [ 'width' => [ 'type' => 'string' ], 'unit' => [ 'type' => 'string' ] ],
                            ],
                            'height_100' => [ 'type' => 'string' ],
                            'size_2' => [
                                'type' => 'object',
                                'properties' => [ 'width' => [ 'type' => 'string' ], 'unit' => [ 'type' => 'string' ] ],
                            ],
                            'height_100_2' => [ 'type' => 'string' ],
                            'panel_padding' => [
                                'type' => 'object',
                                'properties' => [
                                    'top' => [ 'type' => 'string' ], 'right' => [ 'type' => 'string' ],
                                    'bottom' => [ 'type' => 'string' ], 'left' => [ 'type' => 'string' ],
                                    'unit' => [ 'type' => 'string' ],
                                ],
                            ],
                            'panel_border' => [
                                'type' => 'object',
                                'properties' => [
                                    'top' => [ 'type' => 'string' ], 'right' => [ 'type' => 'string' ],
                                    'bottom' => [ 'type' => 'string' ], 'left' => [ 'type' => 'string' ],
                                    'style' => [ 'type' => 'string' ], 'color' => [ 'type' => 'string' ],
                                ],
                            ],
                            'panel_border_radius' => [
                                'type' => 'object',
                                'properties' => [
                                    'top' => [ 'type' => 'string' ], 'right' => [ 'type' => 'string' ],
                                    'bottom' => [ 'type' => 'string' ], 'left' => [ 'type' => 'string' ],
                                    'unit' => [ 'type' => 'string' ],
                                ],
                            ],
                            'unset_toggler' => [ 'type' => 'string' ],
                            'button_open_icon' => [ 'type' => 'string' ],
                            'button_open_svg' => [ 'type' => 'string' ],
                            'button_open_img' => [
                                'type' => 'object',
                                'properties' => [
                                    'url' => [ 'type' => 'string' ], 'id' => [ 'type' => 'string' ],
                                    'width' => [ 'type' => 'string' ], 'height' => [ 'type' => 'string' ],
                                    'thumbnail' => [ 'type' => 'string' ], 'alt' => [ 'type' => 'string' ],
                                    'title' => [ 'type' => 'string' ], 'description' => [ 'type' => 'string' ],
                                ],
                            ],
                            'button_close_icon' => [ 'type' => 'string' ],
                            'button_close_svg' => [ 'type' => 'string' ],
                            'button_close_img' => [
                                'type' => 'object',
                                'properties' => [
                                    'url' => [ 'type' => 'string' ], 'id' => [ 'type' => 'string' ],
                                    'width' => [ 'type' => 'string' ], 'height' => [ 'type' => 'string' ],
                                    'thumbnail' => [ 'type' => 'string' ], 'alt' => [ 'type' => 'string' ],
                                    'title' => [ 'type' => 'string' ], 'description' => [ 'type' => 'string' ],
                                ],
                            ],
                            'closer_size' => [ 'type' => 'string' ],
                            'toggler_pos' => [ 'type' => 'string' ],
                            'closer_styling' => [ 'type' => 'array', 'items' => [ 'type' => 'string' ] ],
                            'trigger_additional_message' => [ 'type' => 'string' ],
                            'trigger_margin' => [
                                'type' => 'object',
                                'properties' => [
                                    'top' => [ 'type' => 'string' ], 'right' => [ 'type' => 'string' ],
                                    'bottom' => [ 'type' => 'string' ], 'left' => [ 'type' => 'string' ],
                                    'unit' => [ 'type' => 'string' ],
                                ],
                            ],
                            'trigger_margin_unit_top' => [ 'type' => 'string' ],
                            'trigger_margin_unit_left' => [ 'type' => 'string' ],
                            'trigger_margin_unit_right' => [ 'type' => 'string' ],
                            'trigger_margin_unit_bottom' => [ 'type' => 'string' ],
                            'eliminate_margin_closer' => [ 'type' => 'string' ],
                            'trigger_anim' => [ 'type' => 'string' ],
                            'trigger_anim_echo_interval' => [ 'type' => 'string' ],                            
                        ],
                        'required' => [ 'panel_type' ],
                    ],
                    'conversion_options' => [
                        'type' => 'object',
                        'properties' => [
                            'goal' => [ 'type' => 'string' ],
                            'goal_form_submit' => [ 'type' => 'string' ],
                            'goal_click_target_attr' => [ 'type' => 'string' ],
                            'goal_attr_value' => [ 'type' => 'string' ],
                            'goal_after_banish' => [ 'type' => ['string', 'boolean', 'null'] ],
                            'track_loggedin_users' => [ 'type' => ['string', 'boolean', 'null'] ],
                        ],
                    ],
                    'conditional_options' => [
                        'type' => 'object',
                        'properties' => [
                            'set_particular_pages' => [ 'type' => 'string' ],
                            'post_types_add' => [ 'type' => 'string' ],
                            'posts_by_id' => [ 'type' => 'string' ],
                            'by_regex' => [ 'type' => 'string' ],
                            'all_archives' => [ 'type' => 'string' ],
                            'all_cats' => [ 'type' => 'string' ],
                            'all_tags' => [ 'type' => 'string' ],
                            'all_authors' => [ 'type' => 'string' ],
                            'all_dates' => [ 'type' => 'string' ],
                            'all_product_cats' => [ 'type' => 'string' ],
                            'all_product_tags' => [ 'type' => 'string' ],
                            'appear_if_elm_present' => [ 'type' => 'string' ],
                            'appear_if_elm_present_attr' => [ 'type' => 'string' ],
                            'appear_after_event' => [ 'type' => 'string' ],
                            'appear_after_time' => [ 'type' => 'string' ],
                            'appear_after_scroll' => [ 'type' => 'string' ],
                            'appear_after_elmview_attr' => [ 'type' => 'string' ],
                            'appear_after_elmview_value' => [ 'type' => 'string' ],
                            'appear_after_elmview_repeat' => [ 'type' => 'string' ],
                            'appear_on_pageviews' => [ 'type' => 'string' ],
                            'pageviews_number' => [ 'type' => 'string' ],
                            'appear_users' => [ 'type' => 'string' ],
                            'appear_for_devices' => [ 'type' => 'string' ],
                            'appear_by_referrer' => [ 'type' => 'string' ],
                            'appear_for_referrer_host' => [ 'type' => 'string' ],
                            'appear_for_referrer_url' => [ 'type' => 'string' ],
                            'appear_for_country' => [ 'type' => 'string' ],
                            'appear_for_city' => [ 'type' => 'string' ],
                            'appear_date_start' => [ 'type' => 'string' ],
                            'appear_time_start' => [ 'type' => 'string' ],
                            'appear_date_end' => [ 'type' => 'string' ],
                            'appear_time_end' => [ 'type' => 'string' ],
                            'recurring_time_start' => [ 'type' => 'string' ],
                            'recurring_time_end' => [ 'type' => 'string' ],
                        ],
                    ],
                    'splitter_info' => [ 'type' => ['string', 'null'] ],
                ],
                'description' => __( 'When panel_id is omitted, returns a message and accessible panel IDs and titles grouped under inject_any and float_any. With panel_id, the result is pulled from the various post meta fields: "auto_loading", "location" and "test_mode" are data from each post no matter the type InjectAny or FloatAny, while "post_type" is the generated post type. Further, under the "style_options" parameter is the data that is pulled from "_mb_injectany" or "_mb_floatany" post meta fields, based on which post type it is for the specified post ID. Also, other parameters are post type independent, "conversion_options" and "conditional_options", are getting the data from the meta fields "_mb_maxboxy_conversion" and "_mb_maxboxy_conditionals" respectively. "splitter_info" parameter contains information received from the "_mb_maxboxy_splitter_info" meta field if the MaxBoxy splitter Addon is active.', 'maxboxy' ),
            ],
            
        ));

        // Register an ability to read and update global MaxBoxy settings.
        wp_register_ability( 'maxboxy/global-settings', array(
            'label' => __( 'MaxBoxy - Get or Update Global Settings', 'maxboxy' ),
            'description' => __( 'Read the currently saved MaxBoxy global settings by default, or update one available option using action "update", option_key, and option_value. Availability depends on multisite status, MaxBoxy Pro licensing, conversions, and the Splitter addon.', 'maxboxy' ),
            'category' => 'maxboxy-ai-tools',
            ...( method_exists( 'WP_Ability', 'get_required_capabilities' ) ? array( 'required_capabilities' => array( 'manage_options' ) ) : array() ),
            'execute_callback' => 'maxboxy_ability_callback_global_settings',
            'permission_callback' => function() {
                return current_user_can( 'manage_options' );
            },
            'meta' => array(
                'public'       => true,
                'show_in_rest' => true,
                'mcp'          => array(
                    'public' => true,
                ),
                'annotations'  => array(
                    'readonly'    => false,
                    'destructive' => true,
                    'idempotent'  => true,
                ),
            ),
            'input_schema' => array(
                'type'       => 'object',
                'properties' => array(
                    'action' => array(
                        'type'        => 'string',
                        'enum'        => array( 'read', 'update' ),
                        'default'     => 'read',
                        'description' => __( 'Read saved settings (default), or update one available setting.', 'maxboxy' ),
                    ),
                    'option_key' => array(
                        'type'        => 'string',
                        'description' => __( 'Setting ID to update. Available IDs are enqueue_place, modal_offer, enable_functional_buttons, large_screen_break_point, remove_wpautop, uninstall_setting, enable_conversions, enable_conditionals, enable_duplicator, and enable_splitter. Some IDs are available only under the conditions described by this ability.', 'maxboxy' ),
                    ),
                    'option_value' => array(
                        'type'        => array( 'string', 'integer', 'null' ),
                        'description' => __( 'Ignored in read mode; required in update mode. enqueue_place: "overall" or "on_demand"; modal_offer: "yes" or "no"; large_screen_break_point: integer 200–3000. Toggle fields accept the strings "1" or "0"; an empty string is also accepted as the default false value. uninstall_setting is available only on single-site or the main site. enable_conversions, enable_conditionals, and enable_duplicator require an active licensed MaxBoxy Pro. enable_splitter requires conversions enabled and the MaxBoxy Splitter addon active.', 'maxboxy' ),
                    ),
                ),
                'additionalProperties' => false,
            ),
            'output_schema' => array(
                'type'       => 'object',
                'properties' => array(
                    'settings' => array(
                        'type'       => 'object',
                        'properties' => array(
                            'enqueue_place' => array(
                                'type'        => 'string',
                                'enum'        => array( 'overall', 'on_demand' ),
                                'default'     => 'overall',
                                'description' => __( 'Loading plugin files: load site-wide or only on pages where panels appear.', 'maxboxy' ),
                            ),
                            'modal_offer' => array(
                                'type'        => 'string',
                                'enum'        => array( 'yes', 'no' ),
                                'default'     => 'yes',
                                'description' => __( 'Offer starting panel patterns in a modal when starting a new panel design.', 'maxboxy' ),
                            ),
                            'enable_functional_buttons' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Enable functional buttons that can close or toggle a panel.', 'maxboxy' ),
                            ),
                            'large_screen_break_point' => array(
                                'type'        => 'integer',
                                'minimum'     => 200,
                                'maximum'     => 3000,
                                'default'     => 992,
                                'description' => __( 'Pixel width at which the site is treated as a large screen; panel size settings depend on this value.', 'maxboxy' ),
                            ),
                            'remove_wpautop' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Prevent WordPress wpautop from adding empty paragraphs. This affects the whole site.', 'maxboxy' ),
                            ),
                            'uninstall_setting' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Delete all global plugin settings from the database when MaxBoxy is deleted; omitted on multisite subsites.', 'maxboxy' ),
                            ),
                            'enable_conversions' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Enable the Conversions module, which supports panel goals and features that use browser local storage. Requires an active licensed MaxBoxy Pro.', 'maxboxy' ),
                            ),
                            'enable_conditionals' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Enable the Conditionals module. Requires an active licensed MaxBoxy Pro.', 'maxboxy' ),
                            ),
                            'enable_duplicator' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Enable the Duplicator module. Requires an active licensed MaxBoxy Pro.', 'maxboxy' ),
                            ),
                            'enable_splitter' => array(
                                'type'        => 'string',
                                'enum'        => array( '', '0', '1' ),
                                'default'     => '',
                                'description' => __( 'Enable the Splitter module. Available only when conversions are enabled and the MaxBoxy Splitter addon is active.', 'maxboxy' ),
                            ),
                        ),
                    ),
                    'updated_option' => array( 'type' => 'string' ),
                ),
                'required' => array( 'settings' ),
                'description' => __( 'Returns current settings, with each available option as a key. Conditional settings are omitted when their requirements are not met.', 'maxboxy' ),
            ),
        ));
        
        // Register the ability to list all block patterns.
        wp_register_ability( 'maxboxy/list-patterns', array(
            'label' => __( 'MaxBoxy - List Patterns', 'maxboxy' ),
            'description' => __( 'Lists MaxBoxy pattern categories by default. Set category to list patterns in that category. Set pattern_name to retrieve one pattern\'s block markup.', 'maxboxy' ),
            'category' => 'maxboxy-ai-tools',
            ...( method_exists( 'WP_Ability', 'get_required_capabilities' ) ? array( 'required_capabilities' => array( 'edit_posts' ) ) : array() ),
            'execute_callback' => 'maxboxy_ability_callback_patterns_list',
            'permission_callback' => function() {
                return current_user_can( 'edit_posts' );
            },
            'meta' => array(
                'public'       => true,
                'show_in_rest' => true,
                'mcp'          => array(
                    'public' => true,
                ),
                'annotations'  => array(
                    'readonly'    => true,
                    'destructive' => false,
                    'idempotent'  => true, // Idempotent describes what happens if the same ability runs more than once with the same input:
                                           // true — means repeating it has no additional effect after the first run. For example, “set the page title to About” is idempotent: running it again leaves the title as About. 
                                           // Esencially, check is it the same result (effect) each time? Idempotent does not check if the returned data is identical each time. Idempotence describes repeated calls’ effects, not whether the returned data is permanently identical.
                ),
            ),
            'input_schema' => [
                'type'       => 'object',
                'properties' => [
                    'categories' => [
                        'type'        => 'boolean',
                        'description' => __( 'Return the available MaxBoxy pattern categories when true. Defaults to true; ignored when category or pattern_name is provided.', 'maxboxy' ),
                        'default'     => true,
                    ],
                    'category' => [
                        'type'        => 'string',
                        'description' => __( 'Optional exact category slug. When provided, return all MaxBoxy patterns assigned to this category.', 'maxboxy' ),
                    ],
                    'pattern_name' => [
                        'type'        => 'string',
                        'description' => __( 'Optional exact pattern name, such as "maxboxy/cookies-1", to return one pattern and its content.', 'maxboxy' ),
                    ],
                ],
                'additionalProperties' => false,
            ],
            'output_schema' => [
                'type'  => 'array',
                'items' => [
                    'type'       => [ 'string', 'object' ],
                    'properties' => [
                        'name'       => [ 'type' => 'string' ],
                        'title'      => [ 'type' => 'string' ],
                        'description' => [ 'type' => 'string' ],
                        'categories' => [
                            'type'  => 'array',
                            'items' => [ 'type' => 'string' ],
                        ],
                        'content' => [ 'type' => 'string' ],
                    ],
                    'required' => [ 'name', 'title', 'description', 'categories' ],
                    'additionalProperties' => false,
                ],
                'description' => __( 'Returns category slugs by default. When category or pattern_name is provided, returns pattern objects with name, title, description, and categories. A specified pattern_name returns one pattern and its content. An unmatched category or pattern_name returns an error explaining that the input may be misspelled.', 'maxboxy' )
            ],
        ));

    } // function maxboxy_register_abilities end
} // function_exists check end



// This is the callback that runs when the ability is executed.
if (! function_exists('maxboxy_ability_callback_get_maxboxy_panel_options') ) {
    function maxboxy_ability_callback_get_maxboxy_panel_options( $input ) {
        $input = is_array( $input ) ? $input : array();
        $id = isset( $input['panel_id'] ) ? absint( $input['panel_id'] ) : 0;
        if ( ! $id ) {
            $panels = array(
                'inject_any' => array(),
                'float_any'  => array(),
            );

            foreach ( array_keys( $panels ) as $panel_type ) {
                $items = get_posts(
                    array(
                        'post_type'      => $panel_type,
                        'post_status'    => 'any',
                        'posts_per_page' => -1,
                        'orderby'        => 'title',
                        'order'          => 'ASC',
                    )
                );

                foreach ( $items as $panel ) {
                    if ( current_user_can( 'edit_post', $panel->ID ) ) {
                        $panels[ $panel_type ][] = array(
                            'id'    => (int) $panel->ID,
                            'title' => get_the_title( $panel->ID ),
                        );
                    }
                }
            }

            return array(
                'message' => __( 'This ability can read and update a specific FloatAny or InjectAny panel. Provide one of the panel IDs below as panel_id.', 'maxboxy' ),
                'panels'  => $panels,
            );
        }

        $post = get_post( $id );

        if ( ! $post ) {
            return new WP_Error( 'maxboxy_invalid_panel', __( 'The post ID is invalid.', 'maxboxy' ) );
        }

        $post_type = get_post_type( $id );
        $post_meta_key = 'inject_any' === $post_type ? '_mb_injectany' : ( 'float_any' === $post_type ? '_mb_floatany' : '' );
        if ( '' === $post_meta_key ) {
            return new WP_Error( 'maxboxy_invalid_panel_type', __( 'The post must be a FloatAny or InjectAny panel.', 'maxboxy' ) );
        }

        $action = isset( $input['action'] ) && is_string( $input['action'] ) ? $input['action'] : 'read';
        if ( ! in_array( $action, array( 'read', 'update' ), true ) ) {
            return new WP_Error( 'maxboxy_invalid_action', __( 'Action must be "read" or "update".', 'maxboxy' ) );
        }

        $get_allowed_panel_roles = static function( $panel_type, $post_type ) {
            if ( 'toggler' === $panel_type ) {
                return array( 'role-rotator', 'role-igniter' );
            }

            if ( 'closer' === $panel_type && 'float_any' === $post_type ) {
                return array( 'role-hidden', 'role-exit', 'role-banish', 'role-hoverer', 'role-rotator' );
            }

            if ( 'closer' === $panel_type && 'inject_any' === $post_type ) {
                return array( 'role-hidden', 'role-banish', 'role-hoverer', 'role-rotator' );
            }

            return array();
        };

        if ( 'update' === $action ) {
            foreach ( array( 'option_group', 'option_key', 'option_value' ) as $required_input ) {
                if ( ! array_key_exists( $required_input, $input ) ) {
                    return new WP_Error( 'maxboxy_missing_update_input', __( 'Updating an option requires option_group, option_key, and option_value.', 'maxboxy' ) );
                }
            }

            $group = is_string( $input['option_group'] ) ? $input['option_group'] : '';
            $key = is_string( $input['option_key'] ) ? $input['option_key'] : '';

            if ( '' === $key ) {
                return new WP_Error( 'maxboxy_invalid_option_key', __( 'A non-empty option_key is required.', 'maxboxy' ) );
            }

            if ( 'loading_options' === $group ) {
                $allowed_loading_options = array( 'auto_loading', 'location', 'test_mode' );
                if ( ! in_array( $key, $allowed_loading_options, true ) ) {
                    return new WP_Error( 'maxboxy_invalid_option_key', __( 'That post option cannot be updated.', 'maxboxy' ) );
                }

                $new_value = $input['option_value'];
                if ( 'auto_loading' === $key && ! in_array( $new_value, array( 'enabled', 'disabled' ), true ) ) {
                    return new WP_Error(
                        'maxboxy_invalid_auto_loading_value',
                        __( 'The auto_loading option accepts only "enabled" or "disabled". See https://maxpressy.com/maxboxy/documentation/ for MaxBoxy loading settings.', 'maxboxy' )
                    );
                }
                if ( 'test_mode' === $key && ! in_array( $new_value, array( '0', '1' ), true ) ) {
                    return new WP_Error(
                        'maxboxy_invalid_test_mode_value',
                        __( 'The test_mode option accepts only the strings "0" or "1". The default is "0".', 'maxboxy' )
                    );
                }
                if ( 'location' === $key ) {
                    $allowed_locations = 'inject_any' === $post_type
                        ? array( 'head', 'top', 'bottom' )
                        : array( 'left-topped', 'left-centered', 'left-bottomed', 'center', 'topped-center', 'center-bottomed', 'right-topped', 'right-centered', 'right-bottomed' );

                    if ( ! in_array( $new_value, $allowed_locations, true ) ) {
                        return new WP_Error(
                            'maxboxy_invalid_location_value',
                            __( 'inject_any panels accept location values "head", "top", or "bottom" (default: "top"). float_any panels accept "left-topped", "left-centered", "left-bottomed", "center", "topped-center", "center-bottomed", "right-topped", "right-centered", or "right-bottomed" (default: "center").', 'maxboxy' )
                        );
                    }
                }

                $existing_values = get_post_meta( $id, $key, false );
                if ( ! empty( $existing_values ) && get_post_meta( $id, $key, true ) === $new_value ) {
                    // The requested value is already stored; WordPress returns false for no-op updates.
                } elseif ( false === update_post_meta( $id, $key, $new_value ) ) {
                    return new WP_Error( 'maxboxy_option_update_failed', __( 'The panel option could not be updated.', 'maxboxy' ) );
                }
            } elseif ( in_array( $group, array( 'style_options', 'conversion_options', 'conditional_options' ), true ) ) {
                if ( 'style_options' === $group ) {
                    $meta_key = $post_meta_key;
                } elseif ( 'conversion_options' === $group ) {
                    $meta_key = '_mb_maxboxy_conversion';
                } else {
                    $meta_key = '_mb_maxboxy_conditionals';
                }

                $stored = get_post_meta( $id, $meta_key, true );
                if ( ! is_array( $stored ) || ! isset( $stored['box_options'] ) || ! is_array( $stored['box_options'] ) ) {
                    return new WP_Error( 'maxboxy_options_not_found', __( 'The requested option group was not found for this panel.', 'maxboxy' ) );
                }
                if ( ! array_key_exists( $key, $stored['box_options'] ) ) {
                    return new WP_Error( 'maxboxy_invalid_option_key', __( 'Only existing options in the selected group can be updated.', 'maxboxy' ) );
                }

                $new_value = $input['option_value'];
                $current_options = $stored['box_options'];
                $current_panel_type = isset( $current_options['panel_type'] ) && is_string( $current_options['panel_type'] )
                    ? $current_options['panel_type']
                    : '';
                $allowed_roles = $get_allowed_panel_roles( $current_panel_type, $post_type );

                if ( 'panel_type' === $key && ( ! is_string( $new_value ) || ! in_array( $new_value, array( 'closer', 'toggler' ), true ) ) ) {
                    return new WP_Error( 'maxboxy_invalid_panel_type_value', __( 'The panel_type option accepts only "closer" or "toggler".', 'maxboxy' ) );
                }

                if ( 'panel_roles' === $key ) {
                    if ( ! is_array( $new_value ) ) {
                        return new WP_Error( 'maxboxy_invalid_panel_roles_value', __( 'The panel_roles option must be an array of valid role values for this panel type and post type.', 'maxboxy' ) );
                    }

                    foreach ( $new_value as $role ) {
                        if ( ! is_string( $role ) || ! in_array( $role, $allowed_roles, true ) ) {
                            return new WP_Error( 'maxboxy_invalid_panel_roles_value', __( 'One or more panel_roles values are not allowed for this panel type and post type.', 'maxboxy' ) );
                        }
                    }

                    $new_value = array_values( array_unique( $new_value ) );
                }

                if ( str_starts_with( $key, 'rotator_' ) ) {
                    $current_roles = isset( $current_options['panel_roles'] ) && is_array( $current_options['panel_roles'] )
                        ? $current_options['panel_roles']
                        : array();
                    $current_roles = array_filter(
                        $current_roles,
                        static function( $role ) use ( $allowed_roles ) {
                            return is_string( $role ) && in_array( $role, $allowed_roles, true );
                        }
                    );

                    if ( ! in_array( 'role-rotator', $current_roles, true ) ) {
                        return new WP_Error( 'maxboxy_rotator_role_required', __( 'Rotator options can be updated only when panel_roles includes "role-rotator".', 'maxboxy' ) );
                    }
                }

                $stored['box_options'][ $key ] = $new_value;
                if ( false === update_post_meta( $id, $meta_key, $stored ) ) {
                    $latest = get_post_meta( $id, $meta_key, true );
                    if ( ! is_array( $latest ) || ! isset( $latest['box_options'] ) || ! is_array( $latest['box_options'] ) || ! array_key_exists( $key, $latest['box_options'] ) || $latest['box_options'][ $key ] !== $new_value ) {
                        return new WP_Error( 'maxboxy_option_update_failed', __( 'The panel option could not be updated.', 'maxboxy' ) );
                    }
                }
            } else {
                return new WP_Error( 'maxboxy_invalid_option_group', __( 'Select a supported option group.', 'maxboxy' ) );
            }
        }

        $panel_options = get_post_meta( $id, $post_meta_key, true );
        $panel_options = is_array( $panel_options ) ? $panel_options : array();
        if ( ! isset( $panel_options['box_options'] ) || ! is_array( $panel_options['box_options'] ) ) {
            return new WP_Error( 'maxboxy_options_not_found', __( 'No MaxBoxy panel options were found for this post ID.', 'maxboxy' ) );
        }

        $conversion_meta = get_post_meta( $id, '_mb_maxboxy_conversion', true );
        $conditional_meta = get_post_meta( $id, '_mb_maxboxy_conditionals', true );
        $conversion_options = is_array( $conversion_meta ) && isset( $conversion_meta['box_options'] ) && is_array( $conversion_meta['box_options'] ) ? $conversion_meta['box_options'] : array();
        $conditional_options = is_array( $conditional_meta ) && isset( $conditional_meta['box_options'] ) && is_array( $conditional_meta['box_options'] ) ? $conditional_meta['box_options'] : array();

        $style_options = $panel_options['box_options'];
        $current_panel_type = isset( $style_options['panel_type'] ) && is_string( $style_options['panel_type'] )
            ? $style_options['panel_type']
            : '';
        $allowed_roles = $get_allowed_panel_roles( $current_panel_type, $post_type );
        if ( array_key_exists( 'panel_roles', $style_options ) ) {
            $panel_roles = is_array( $style_options['panel_roles'] ) ? $style_options['panel_roles'] : array();
            $style_options['panel_roles'] = array_values(
                array_filter(
                    $panel_roles,
                    static function( $role ) use ( $allowed_roles ) {
                        return is_string( $role ) && in_array( $role, $allowed_roles, true );
                    }
                )
            );
        }

        $active_roles = isset( $style_options['panel_roles'] ) && is_array( $style_options['panel_roles'] )
            ? $style_options['panel_roles']
            : array();
        if ( ! in_array( 'role-rotator', $active_roles, true ) ) {
            foreach ( array_keys( $style_options ) as $option_key ) {
                if ( is_string( $option_key ) && str_starts_with( $option_key, 'rotator_' ) ) {
                    unset( $style_options[ $option_key ] );
                }
            }
        }

        $result = array(
            'post_type' => $post_type,
            'loading_options' => array(
                'auto_loading' => get_post_meta( $id, 'auto_loading', true ),
                'location' => get_post_meta( $id, 'location', true ),
                'test_mode' => get_post_meta( $id, 'test_mode', true ),
            ),
            'style_options' => $style_options,
            'conversion_options' => $conversion_options,
            'conditional_options' => $conditional_options,
        );

        if ( class_exists( 'Max_Boxy_Splitter' ) ) {
            $splitter_meta = get_post_meta( $id, '_mb_maxboxy_splitter_info', true );
            if ( is_array( $splitter_meta ) && isset( $splitter_meta['is_splitted_from'] ) ) {
                $result['splitter_info'] = $splitter_meta['is_splitted_from'];
            }
        }

        return $result;
    }
}


// Callback for reading or updating global MaxBoxy settings.
if ( ! function_exists( 'maxboxy_ability_callback_global_settings' ) ) {
    function maxboxy_ability_callback_global_settings( $input = array() ) {
        $input = is_array( $input ) ? $input : array();
        $action = isset( $input['action'] ) && is_string( $input['action'] ) ? $input['action'] : 'read';

        if ( ! in_array( $action, array( 'read', 'update' ), true ) ) {
            return new WP_Error( 'maxboxy_invalid_action', __( 'Action must be "read" or "update".', 'maxboxy' ) );
        }

        $stored_options = get_option( '_maxboxy_options', array() );
        $stored_options = is_array( $stored_options ) ? $stored_options : array();
        $pro_active = class_exists( 'Max_Boxy_Pro' ) && Max_Boxy_Pro::getLicense() !== '';

        $get_available_keys = static function( $options ) use ( $pro_active ) {
            $available = array(
                'enqueue_place',
                'modal_offer',
                'enable_functional_buttons',
                'large_screen_break_point',
                'remove_wpautop',
            );

            if ( ! is_multisite() || is_main_site() ) {
                $available[] = 'uninstall_setting';
            }

            if ( $pro_active ) {
                $available[] = 'enable_conversions';
                $available[] = 'enable_conditionals';
                $available[] = 'enable_duplicator';
            }

            if ( ! empty( $options['enable_conversions'] ) && class_exists( 'Max_Boxy_Splitter' ) ) {
                $available[] = 'enable_splitter';
            }

            return $available;
        };

        $available_keys = $get_available_keys( $stored_options );

        if ( 'update' === $action ) {
            if ( ! isset( $input['option_key'] ) || ! is_string( $input['option_key'] ) || ! array_key_exists( 'option_value', $input ) ) {
                return new WP_Error( 'maxboxy_missing_update_input', __( 'Updating a setting requires option_key and option_value.', 'maxboxy' ) );
            }

            $key = $input['option_key'];
            $value = $input['option_value'];

            if ( ! in_array( $key, $available_keys, true ) ) {
                return new WP_Error( 'maxboxy_unavailable_global_option', __( 'That global setting is invalid or is unavailable under the current site and addon conditions.', 'maxboxy' ) );
            }

            $valid_value = false;
            if ( 'enqueue_place' === $key ) {
                $valid_value = is_string( $value ) && in_array( $value, array( 'overall', 'on_demand' ), true );
            } elseif ( 'modal_offer' === $key ) {
                $valid_value = is_string( $value ) && in_array( $value, array( 'yes', 'no' ), true );
            } elseif ( 'large_screen_break_point' === $key ) {
                $valid_value = is_int( $value ) && $value >= 200 && $value <= 3000;
            } elseif ( in_array( $key, array( 'enable_functional_buttons', 'remove_wpautop', 'uninstall_setting', 'enable_conversions', 'enable_conditionals', 'enable_duplicator', 'enable_splitter' ), true ) ) {
                $valid_value = is_string( $value ) && in_array( $value, array( '', '0', '1' ), true );
            }

            if ( ! $valid_value ) {
                return new WP_Error( 'maxboxy_invalid_global_option_value', __( 'The value is not valid for the selected global setting. Check the setting description for its accepted values and range.', 'maxboxy' ) );
            }

            $stored_options[ $key ] = $value;
            update_option( '_maxboxy_options', $stored_options );

            $latest_options = get_option( '_maxboxy_options', array() );
            if ( ! is_array( $latest_options ) || ! array_key_exists( $key, $latest_options ) || $latest_options[ $key ] !== $value ) {
                return new WP_Error( 'maxboxy_global_option_update_failed', __( 'The global setting could not be updated.', 'maxboxy' ) );
            }

            $stored_options = $latest_options;
            $available_keys = $get_available_keys( $stored_options );
        }

        $defaults = array(
            'enqueue_place'              => 'overall',
            'modal_offer'                => 'yes',
            'enable_functional_buttons'  => '',
            'large_screen_break_point'   => 992,
            'remove_wpautop'             => '',
            'uninstall_setting'          => '',
            'enable_conversions'         => '',
            'enable_conditionals'        => '',
            'enable_duplicator'          => '',
            'enable_splitter'            => '',
        );

        $settings = array();
        foreach ( $available_keys as $option ) {
            $settings[ $option ] = array_key_exists( $option, $stored_options )
                ? $stored_options[ $option ]
                : $defaults[ $option ];
        }

        $result = array(
            'settings' => $settings,
        );

        if ( 'update' === $action ) {
            $result['updated_option'] = $key;
        }

        return $result;
    }
}


// This is the callback that runs when the ability is executed.
if (! function_exists('maxboxy_ability_callback_patterns_list') ) {
    function maxboxy_ability_callback_patterns_list( $input = array() ) {

        $input = is_array( $input ) ? $input : array();
        $list_categories = ! array_key_exists( 'categories', $input ) || ! empty( $input['categories'] );
        $category = isset( $input['category'] ) && is_string( $input['category'] ) ? trim( $input['category'] ) : '';
        $pattern_name = isset( $input['pattern_name'] ) && is_string( $input['pattern_name'] ) ? trim( $input['pattern_name'] ) : '';
 
        $registry = WP_Block_Patterns_Registry::get_instance();
        $all_patterns = $registry->get_all_registered();

        $maxboxy_patterns = array();
        foreach ( $all_patterns as $pattern ) {
            $name = isset( $pattern['name'] ) && is_string( $pattern['name'] ) ? $pattern['name'] : '';

            if ( ! str_starts_with( $name, 'maxboxy/' ) ) {
                continue;
            }

            $maxboxy_patterns[] = $pattern;
        }

        if ( '' === $pattern_name && '' === $category && $list_categories ) {
            $categories = array();

            foreach ( $maxboxy_patterns as $pattern ) {
                $pattern_categories = isset( $pattern['categories'] ) && is_array( $pattern['categories'] )
                    ? $pattern['categories']
                    : array();

                foreach ( $pattern_categories as $pattern_category ) {
                    if ( is_string( $pattern_category ) && '' !== $pattern_category ) {
                        $categories[ $pattern_category ] = true;
                    }
                }
            }

            $output = array_keys( $categories );
            sort( $output, SORT_NATURAL | SORT_FLAG_CASE );

            return $output;
        }

        $output = array();
        foreach ( $maxboxy_patterns as $pattern ) {
            $name = $pattern['name'];

            if ( '' !== $pattern_name && $name !== $pattern_name ) {
                continue;
            }

            $pattern_categories = isset( $pattern['categories'] ) && is_array( $pattern['categories'] )
                ? array_values( array_filter( $pattern['categories'], 'is_string' ) )
                : array();

            if ( '' !== $category && ! in_array( $category, $pattern_categories, true ) ) {
                continue;
            }

            $item = array(
                'name'        => $name,
                'title'       => isset( $pattern['title'] ) ? $pattern['title'] : '',
                'description' => isset( $pattern['description'] ) ? $pattern['description'] : '',
                'categories'  => $pattern_categories,
            );

            if (! empty($pattern_name) && isset( $pattern['content'] ) ) {
                $item['content'] = $pattern['content'];
            }

            $output[] = $item;
        }

        usort( $output, static function ( $a, $b ) {
            return strcmp( $a['name'], $b['name'] );
        } );

        if ( empty( $output ) && '' !== $pattern_name ) {
            if ( '' !== $category ) {
                return new WP_Error(
                    'maxboxy_pattern_not_found',
                    sprintf(
                        __( 'No pattern named "%1$s" was found in category "%2$s". The result is empty; check both values for misspellings.', 'maxboxy' ),
                        $pattern_name,
                        $category
                    )
                );
            }

            return new WP_Error(
                'maxboxy_pattern_not_found',
                sprintf(
                    __( 'No pattern named "%s" was found. The result is empty; check the pattern name for a misspelling, or list patterns in a category to see valid names.', 'maxboxy' ),
                    $pattern_name
                )
            );
        }

        if ( empty( $output ) && '' !== $category ) {
            return new WP_Error(
                'maxboxy_pattern_category_not_found',
                sprintf(
                    __( 'No MaxBoxy patterns were found in category "%s". The result is empty; check the category slug for a misspelling, or request the available categories.', 'maxboxy' ),
                    $category
                )
            );
        }

        return $output;

    }
}
