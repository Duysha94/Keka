<?php
/**
 * KEKA blocks for the editor. Blocks\Schema says what each block holds; the theme draws it
 * (template-parts/blocks/{name}.php), so the look stays in the theme and the content in the editor.
 *
 * @package Keka\Core
 */

declare( strict_types=1 );

namespace Keka\Core;

use Keka\Core\Blocks\Field;
use Keka\Core\Blocks\Plain;
use Keka\Core\Blocks\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Block registry.
 */
final class Blocks {

	/**
	 * Fields of every block for the editor script.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private static array $editor = array();

	/**
	 * The block is drawn for the editor.
	 *
	 * @var bool
	 */
	private static bool $preview = false;

	/**
	 * Hooks.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'register_blocks' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_data' ) );
		add_filter( 'block_categories_all', array( self::class, 'category' ) );
		add_filter( 'rest_request_before_callbacks', array( self::class, 'asked_by_editor' ), 10, 3 );
	}

	/**
	 * The editor asks for a block as it stands on the site: long scenes are drawn as one still view.
	 *
	 * @param mixed            $answer  Answer so far.
	 * @param mixed            $handler Handler.
	 * @param \WP_REST_Request $request Request.
	 * @phpstan-param \WP_REST_Request<array<string, mixed>> $request
	 * @return mixed
	 */
	public static function asked_by_editor( $answer, $handler, \WP_REST_Request $request ) {
		self::$preview = str_starts_with( $request->get_route(), '/wp/v2/block-renderer/keka/' );
		return $answer;
	}

	/**
	 * The KEKA block category.
	 *
	 * @param array<int, array<string, string>> $cats Categories.
	 * @return array<int, array<string, string>>
	 */
	public static function category( array $cats ): array {
		array_unshift(
			$cats,
			array(
				'slug'  => 'keka',
				'title' => 'KEKA',
			)
		);
		return $cats;
	}

	/**
	 * Register the blocks and the editor script.
	 */
	public static function register_blocks(): void {
		wp_register_script( 'keka-blocks', url( 'assets/blocks.js' ), array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-core-data', 'wp-i18n', 'wp-server-side-render' ), VERSION, true );
		wp_register_style( 'keka-blocks', url( 'assets/blocks.css' ), array(), VERSION );
		$editor = array();
		foreach ( Schema::all() as $name => $block ) {
			$attributes = array();
			foreach ( $block['fields'] as $key => [ $type, , $default ] ) {
				$attributes[ $key ] = array(
					'type'    => Field::from( $type )->attribute(),
					'default' => $default,
				);
			}
			register_block_type(
				'keka/' . $name,
				array(
					'api_version'           => '3',
					'title'                 => $block['title'],
					'category'              => 'keka',
					'icon'                  => $block['icon'],
					'attributes'            => $attributes,
					'supports'              => array(
						'html'     => false,
						'reusable' => false,
					),
					'editor_script_handles' => array( 'keka-blocks' ),
					'editor_style_handles'  => array( 'keka-blocks' ),
					'render_callback'       => static fn( array $attrs ): string => self::render( $name, $attrs ),
				)
			);
			$editor[ $name ] = array(
				'title'  => $block['title'],
				'icon'   => $block['icon'],
				'note'   => $block['note'],
				'fields' => array_map(
					static fn( array $f ): array => array(
						'type'    => $f[0],
						'label'   => $f[1],
						'columns' => $f[3] ?? array(),
					),
					$block['fields']
				),
			);
		}
		self::$editor = $editor;
	}

	/**
	 * What the blocks need in the editor: their fields and the list of collections. Asked for only there.
	 */
	public static function editor_data(): void {
		$collections = array_map(
			static fn( \WP_Post $p ): array => array(
				'value' => $p->ID,
				'label' => get_the_title( $p ),
			),
			Content::collections( true, 0, 1000 )
		);
		wp_add_inline_script(
			'keka-blocks',
			'window.kekaBlocks = ' . wp_json_encode(
				array(
					'blocks'      => self::$editor,
					'collections' => $collections,
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Values of a block, every field there and of its own type, whoever wrote them.
	 *
	 * @param string               $name  Block name without the namespace.
	 * @param array<string, mixed> $attrs Attributes.
	 * @return array<string, string|int|bool|list<int>>
	 */
	public static function values( string $name, array $attrs ): array {
		$out = array();
		foreach ( Schema::all()[ $name ]['fields'] ?? array() as $key => $field ) {
			$out[ $key ] = Field::from( $field[0] )->clean( $attrs[ $key ] ?? $field[2], $field[2] );
		}
		return $out;
	}

	/**
	 * Draw a block with the theme's template part; without one, plainly.
	 *
	 * @param string               $name  Block name without the namespace.
	 * @param array<string, mixed> $attrs Attributes.
	 */
	public static function render( string $name, array $attrs ): string {
		$attrs = self::values( $name, $attrs );
		if ( ! locate_template( 'template-parts/blocks/' . $name . '.php' ) ) {
			return Plain::render( $name, $attrs );
		}
		$attrs['preview'] = self::$preview;
		ob_start();
		get_template_part( 'template-parts/blocks/' . $name, null, $attrs );
		return (string) ob_get_clean();
	}

	/**
	 * Lines of "a | b | c" text into rows.
	 *
	 * @param string $text Text.
	 * @return array<int, string[]>
	 */
	public static function rows( string $text ): array {
		$rows  = array();
		$lines = preg_split( '/\R/', $text );
		foreach ( is_array( $lines ) ? $lines : array() as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$rows[] = array_map( 'trim', explode( '|', $line ) );
			}
		}
		return $rows;
	}
}
