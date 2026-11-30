<?php
/**
 * Block functions specific for the Gutenberg editor plugin.
 *
 * @package vk-simple-copy-block
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add Block Category
 *
 * @param array  $categories categories.
 */
add_filter(
	'block_categories_all',
	function ( $categories ) {
		foreach ( $categories as $key => $value ) {
			$keys[] = $value['slug'];
		}
		if ( ! in_array( 'vk-simple-copy-block', $keys, true ) ) {
			$categories = array_merge(
				$categories,
				array(
					array(
						'slug'  => 'vk-simple-copy-block',
						'title' => __( 'VK Simple Copy Block', 'vk-simple-copy-block' ),
						'icon'  => '',
					),
				)
			);
		}
		return $categories;
	}
);

add_action(
	'init',
	function () {
		load_plugin_textdomain( 'vk-simple-copy-block' );

		// WordPress 6.5 以下の対策
		if ( ! wp_script_is( 'react-jsx-runtime', 'registered' ) ) {
			wp_register_script(
				'react-jsx-runtime',
				VK_SIMPLE_COPY_BLOCK_DIR_URL . 'build/react-jsx-runtime/react-jsx-runtime.js',
				array( 'react' ),
				'18.3.1',
				true
			);
		}

		$blocks = array(
			'simple-copy',
			'copy-target',
			'copy-button-wrap',
			'copy-button',
		);
		foreach ( $blocks as $block ) {
			register_block_type(
				VK_SIMPLE_COPY_BLOCK_DIR_PATH . 'build/' . $block . '/'
			);
			wp_set_script_translations(
				'vk-simple-copy-block-' . $block . '-editor-script-js',
				'vk-simple-copy-block'
			);
		}
	}
);

/**
 * ブロックの設定（registerBlockType() に渡す設定）の template を、エディタが読むかをバージョンから判定する。
 * Check from the versions whether the editor reads the template in the block type settings.
 *
 * WordPress 7.2 から useInnerBlocksProps に渡す template が非推奨になり、代わりにブロックの設定の template を読むようになった。
 * 7.1 以前のエディタは設定の template を読まない。
 * Since WordPress 7.2, the template given to useInnerBlocksProps is deprecated and the editor reads the template in the block type settings instead.
 * The editor in 7.1 or earlier does not read the template in the block type settings.
 *
 * @param string      $wp_version        WordPress のバージョン / WordPress version.
 * @param string|null $gutenberg_version Gutenberg プラグインのバージョン。プラグインが無いときは null / Gutenberg plugin version, or null without the plugin.
 * @return bool 設定の template を読むなら true / True if the editor reads the template in the block type settings.
 */
function vk_simple_copy_block_is_block_type_template_supported_by_versions( $wp_version, $gutenberg_version = null ) {
	// Gutenberg プラグインが有効なときはエディタがプラグイン側に置き換わるため、WordPress ではなく Gutenberg のバージョンで判定する（設定の template に対応したのは 23.8.0 から）.
	// With the Gutenberg plugin, the editor comes from the plugin, so check its version instead (supported since 23.8.0).
	if ( is_string( $gutenberg_version ) && '' !== $gutenberg_version ) {
		return version_compare( $gutenberg_version, '23.8.0', '>=' );
	}

	// ベータ版・RC 版（7.2-beta1 など）も 7.2 として扱うため、'7.2' ではなく '7.2-alpha' と比べる.
	// Compare with '7.2-alpha' instead of '7.2' to treat beta and RC versions (such as 7.2-beta1) as 7.2.
	return version_compare( (string) $wp_version, '7.2-alpha', '>=' );
}

/**
 * 今の環境のエディタが、ブロックの設定の template を読むかを判定する。
 * Check whether the editor in the current environment reads the template in the block type settings.
 *
 * WordPress のバージョンと、Gutenberg プラグインのバージョン（GUTENBERG_VERSION 定数）を読み、
 * vk_simple_copy_block_is_block_type_template_supported_by_versions() で判定する。
 * Reads the WordPress version and the Gutenberg plugin version (GUTENBERG_VERSION constant),
 * and checks them with vk_simple_copy_block_is_block_type_template_supported_by_versions().
 *
 * @return bool 設定の template を読むなら true / True if the editor reads the template in the block type settings.
 */
function vk_simple_copy_block_is_block_type_template_supported() {
	$gutenberg_version = defined( 'GUTENBERG_VERSION' ) ? GUTENBERG_VERSION : null;
	return vk_simple_copy_block_is_block_type_template_supported_by_versions( get_bloginfo( 'version' ), $gutenberg_version );
}

/**
 * 子ブロックの初期配置（template）を使うブロックの編集用スクリプトの前に、判定結果を JS のグローバル変数として出力する。
 * Print the check result as a JS global variable before the editor scripts of the blocks that use a template.
 *
 * JS 側は src/utils/inner-blocks-template.js で window.vkSimpleCopyBlock.blockTypeTemplateSupported を読む。
 * 真偽値のまま渡すため、wp_localize_script()（値を文字列にする）ではなく wp_json_encode() を使う。
 * The JS side reads window.vkSimpleCopyBlock.blockTypeTemplateSupported in src/utils/inner-blocks-template.js.
 * Uses wp_json_encode() instead of wp_localize_script() (which converts values to strings) to keep the boolean.
 *
 * @return void
 */
function vk_simple_copy_block_add_block_type_template_script() {
	// JS へ渡す判定結果のスクリプトを組み立てる.
	// Build the script that passes the check result to JS.
	$script = sprintf(
		'window.vkSimpleCopyBlock = Object.assign( window.vkSimpleCopyBlock || {}, %s );',
		wp_json_encode(
			array(
				'blockTypeTemplateSupported' => vk_simple_copy_block_is_block_type_template_supported(),
			)
		)
	);

	$block_names = array(
		'vk-simple-copy-block/simple-copy',
		'vk-simple-copy-block/copy-button-wrap',
	);
	foreach ( $block_names as $block_name ) {
		$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		// 登録されていないブロック（build/ が無いときなど）は飛ばす.
		// Skip blocks that are not registered (e.g. when build/ does not exist).
		if ( ! $block_type ) {
			continue;
		}
		// 実際に登録された編集用スクリプトのハンドルに付ける.
		// Attach to the handles of the editor scripts actually registered.
		foreach ( $block_type->editor_script_handles as $handle ) {
			wp_add_inline_script( $handle, $script, 'before' );
		}
	}
}
// ブロックの登録（上の init の優先度 10）より後に動かすため、優先度を 11 にする（10 以下にしないこと）.
// Run after the blocks are registered in the init action above (priority 10). Do not lower this priority to 10 or less.
add_action( 'init', 'vk_simple_copy_block_add_block_type_template_script', 11 );



/**
 * Register Inner Copy block.
 *
 * @param string $block_content block_content.
 * @param array  $block block.
 * @return string
 */
function vk_simple_copy_block_render( $block_content, $block ) {
	$block_id = isset( $block['attrs']['blockId'] ) ? $block['attrs']['blockId'] : '';
	if ( empty( $block_id ) ) {
		return $block_content;
	}

	$array = vk_simple_copy_block_get_copy_target_block_contents();
	if ( empty( $array ) ) {
		return $block_content;
	}

	if ( ! empty( $array[ $block_id ] ) ) {
		$raw_block_content = vk_simple_copy_block_decode_pattern_content( $array[ $block_id ] );
		$block_content     = str_replace( '<input type="hidden"/>', '<input type="hidden" value="' . rawurlencode( wp_json_encode( $raw_block_content ) ) . '" />', $block_content );
		return $block_content;
	}

	// $array に対象の blockId が存在しない場合も、加工前の $block_content をそのまま返す。
	// これを忘れると null が返り、フィルタ経由でブロックの出力自体が空になってしまう。
	// Also return the original $block_content when the target blockId does not exist in $array.
	// Without this, the function returns null, which would empty out the block output via the filter.
	return $block_content;
}
add_filter( 'render_block_vk-simple-copy-block/simple-copy', 'vk_simple_copy_block_render', 10, 2 );

/**
 * Get_the_contentからblock_idとinner_textの配列を作る
 *
 * @return array
 */
function vk_simple_copy_block_get_copy_target_block_contents() {
	$pattern = '@
	<!--\s*wp:vk-simple-copy-block/simple-copy\s*{"blockId":"(?<block_id>[a-z0-9-]+)"(.*?)}\s*-->\s*
	<div\s*class="wp-block-vk-simple-copy-block-simple-copy(.*?)"><!--\s*wp:vk-simple-copy-block/copy-target(.*?)-->\s*
	<div\s*class="wp-block-vk-simple-copy-block-copy-target(.*?)"(.*?)>(?<inner_text>[\s\S]*?)</div>\s*
	<!--\s*/wp:vk-simple-copy-block/copy-target\s*-->\s*\s*
	<!--\s*wp:vk-simple-copy-block/copy-button-wrap(.*?)-->\s*
	<div(.*?)class="wp-block-vk-simple-copy-block-copy-button-wrap(.*?)"><!--\s*wp:vk-simple-copy-block/copy-button(.*?)-->\s*
	.+?\s*
	<!--\s*/wp:vk-simple-copy-block/copy-button\s*--></div>\s*
	<!--\s*/wp:vk-simple-copy-block/copy-button-wrap\s*--></div>\s*
	<!--\s*/wp:vk-simple-copy-block/simple-copy\s*-->
	@x';

	$content = get_the_content();
	preg_match_all( $pattern, $content, $matches, PREG_SET_ORDER );
	$array = array();
	foreach ( $matches as $match ) {
		$add_array = array(
			$match['block_id'] => $match['inner_text'],
		);
		$array     = array_merge( $array, $add_array );
	}
	return $array;
}

/**
 * Process post content, replacing broken encoding & removing refs.
 *
 * @see https://github.com/WordPress/pattern-directory/blob/5847378beaafbeea1d34a5715f4e66f5b2ec9155/public_html/wp-content/plugins/pattern-directory/includes/pattern-post-type.php#L807-L820
 *
 * Some image URLs have &s, which are double-encoded and sanitized to become malformed,
 * for example, `https://img.rawpixel.com/s3fs-private/rawpixel_images/website_content/a010-markuss-0964.jpg?w=1200\u0026amp;h=1200\u0026amp;fit=clip\u0026amp;crop=default\u0026amp;dpr=1\u0026amp;q=75\u0026amp;vib=3\u0026amp;con=3\u0026amp;usm=15\u0026amp;cs=srgb\u0026amp;bg=F4F4F3\u0026amp;ixlib=js-2.2.1\u0026amp;s=7d494bd5db8acc2a34321c15ed18ace5`.
 *
 * @param string $content The raw post content.
 *
 * @return string
 */
function vk_simple_copy_block_decode_pattern_content( $content ) {
	// Sometimes the initial `\` is missing, so look for both versions.
	$content = str_replace( array( '\u0026amp;', 'u0026amp;' ), '&', $content );
	// Remove `ref` from all content.
	$content = preg_replace( '/"ref":\d+,?/', '', $content );
	return $content;
}
