		<?php
/**
 * Plugin Name: AI Abilities Demo
 * Description: Registers a demo ability for the WordPress Abilities API.
 * Version: 0.1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register a category (required: every ability must belong to a category).
 */
add_action( 'wp_abilities_api_categories_init', function () {
	if ( ! function_exists( 'wp_register_ability_category' ) ) {
		return;
	}

	wp_register_ability_category(
		'ai-workshop',
		array(
			'label'       => __( 'AI Workshop', 'ai-abilities-demo' ),
			'description' => __( 'Abilities used in the WordPress + AI workshop.', 'ai-abilities-demo' ),
		)
	);
} );

/**
 * Register the ability.
 */
add_action( 'wp_abilities_api_init', function () {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	wp_register_ability(
		'ai-abilities-demo/create-draft-post',
		array(
			'label'       => __( 'Create Draft Post', 'ai-abilities-demo' ),
			'description' => __( 'Creates a draft post from a title and content.', 'ai-abilities-demo' ),
			'category'    => 'ai-workshop',

			'input_schema'  => array(
				'type'       => 'object',
				'properties' => array(
					'title' => array(
						'type'        => 'string',
						'description' => __( 'Post title', 'ai-abilities-demo' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'Post content', 'ai-abilities-demo' ),
					),
				),
				'required' => array( 'title', 'content' ),
			),

			'output_schema' => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'Created post ID', 'ai-abilities-demo' ),
					),
				),
				'required' => array( 'post_id' ),
			),

			'execute_callback' => function ( $input ) {
				$post_id = wp_insert_post(
					array(
						'post_title'   => sanitize_text_field( $input['title'] ),
						'post_content' => wp_kses_post( $input['content'] ),
						'post_status'  => 'draft',
						'post_type'    => 'post',
					),
					true
				);

				if ( is_wp_error( $post_id ) ) {
					return array( 'post_id' => 0 );
				}

				return array( 'post_id' => (int) $post_id );
			},

			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},

			'meta' => array(
			
				'show_in_rest' => true,
				
				// Expose via MCP-based ability discovery (some MCP adapters only list abilities marked public here).
				'mcp' => array(
					'public' => true,
					'type'   => 'tool',
				),
			),
		)
	);

	wp_register_ability(
		'ai-abilities-demo/update-post',
		array(
			'label'       => __( 'Update Post', 'ai-abilities-demo' ),
			'description' => __( 'Updates an existing post by ID. Provide post_id and optionally title and/or content.', 'ai-abilities-demo' ),
			'category'    => 'ai-workshop',

			'input_schema'  => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the post to update', 'ai-abilities-demo' ),
					),
					'title' => array(
						'type'        => 'string',
						'description' => __( 'New post title (optional)', 'ai-abilities-demo' ),
					),
					'content' => array(
						'type'        => 'string',
						'description' => __( 'New post content (optional)', 'ai-abilities-demo' ),
					),
				),
				'required' => array( 'post_id' ),
			),

			'output_schema' => array(
				'type'       => 'object',
				'properties' => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'Updated post ID', 'ai-abilities-demo' ),
					),
					'success' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the update succeeded', 'ai-abilities-demo' ),
					),
				),
				'required' => array( 'post_id', 'success' ),
			),

			'execute_callback' => function ( $input ) {
				$post_id = (int) $input['post_id'];

				if ( ! get_post( $post_id ) ) {
					return array( 'post_id' => $post_id, 'success' => false );
				}

				$post_data = array( 'ID' => $post_id );

				if ( isset( $input['title'] ) ) {
					$post_data['post_title'] = sanitize_text_field( $input['title'] );
				}

				if ( isset( $input['content'] ) ) {
					$post_data['post_content'] = wp_kses_post( $input['content'] );
				}

				$result = wp_update_post( $post_data, true );

				if ( is_wp_error( $result ) ) {
					return array( 'post_id' => $post_id, 'success' => false );
				}

				return array( 'post_id' => $post_id, 'success' => true );
			},

			'permission_callback' => function () {
				return current_user_can( 'edit_posts' );
			},

			'meta' => array(
				'show_in_rest' => true,
				'mcp' => array(
					'public' => true,
					'type'   => 'tool',
				),
			),
		)
	);
} );

