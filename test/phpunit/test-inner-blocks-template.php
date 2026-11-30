<?php
/**
 * 子ブロックの初期配置（template）の出し分けに使う、バージョン判定と JS へ渡す値のテスト。
 * Tests for the version check and the value passed to JS to switch where the template is given.
 *
 * @package vk-simple-copy-block
 */

class InnerBlocksTemplateTest extends WP_UnitTestCase {

	/**
	 * テスト開始前の WordPress のバージョン（$wp_version）。
	 * WordPress version ($wp_version) before the test.
	 *
	 * @var string
	 */
	private $original_wp_version;

	/**
	 * テスト開始前の、編集用スクリプトの前に出力するインラインスクリプト（ハンドル => 値）。
	 * Inline scripts printed before the editor scripts before the test (handle => value).
	 *
	 * @var array
	 */
	private $original_before_scripts = array();

	/**
	 * テストの中で登録したブロック名の一覧。
	 * Block names registered in the test.
	 *
	 * @var array
	 */
	private $registered_block_names = array();

	/**
	 * テストで書き換える $wp_version を退避する。
	 * Back up $wp_version, which the tests overwrite.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->original_wp_version     = $GLOBALS['wp_version'];
		$this->original_before_scripts = array();
		$this->registered_block_names  = array();
	}

	/**
	 * 退避した値を元に戻し、テストの中で登録したブロックとスクリプトを消す。
	 * テストの途中で失敗しても後続のテストへ持ち越さないため、ここで戻す。
	 * Restore the backed up values, and remove the blocks and scripts registered in the test.
	 * Restore them here so that a failed test does not affect the following tests.
	 *
	 * @return void
	 */
	public function tear_down() {
		$GLOBALS['wp_version'] = $this->original_wp_version;

		// 書き換えたインラインスクリプトを元に戻す.
		// Restore the inline scripts.
		foreach ( $this->original_before_scripts as $handle => $before ) {
			wp_scripts()->add_data( $handle, 'before', $before );
		}

		// テストの中で登録したブロックと、その登録で増えたスクリプト・スタイルを消す.
		// Remove the blocks registered in the test and the scripts and styles registered with them.
		foreach ( $this->registered_block_names as $block_name ) {
			$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
			if ( ! $block_type ) {
				continue;
			}
			foreach ( array_merge( $block_type->editor_script_handles, $block_type->script_handles, $block_type->view_script_handles ) as $handle ) {
				wp_deregister_script( $handle );
			}
			foreach ( array_merge( $block_type->editor_style_handles, $block_type->style_handles ) as $handle ) {
				wp_deregister_style( $handle );
			}
			unregister_block_type( $block_name );
		}

		parent::tear_down();
	}

	/**
	 * WordPress と Gutenberg のバージョンから、設定の template を読むかを判定すること。
	 * Check whether the editor reads the template in the settings from the WordPress and Gutenberg versions.
	 *
	 * @return void
	 */
	public function test_vk_simple_copy_block_is_block_type_template_supported_by_versions() {
		// テストの配列（WordPress のバージョン・Gutenberg のバージョン => 期待値）.
		// Test cases (WordPress version, Gutenberg version => expected).
		$test_cases = array(
			array(
				'test_condition_name' => 'WordPress 6.7（対応している最低バージョン）・Gutenberg なし => false',
				'wp_version'          => '6.7',
				'gutenberg_version'   => null,
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.1・Gutenberg なし => false',
				'wp_version'          => '7.1',
				'gutenberg_version'   => null,
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.1.2（7.1 系のマイナー版）・Gutenberg なし => false',
				'wp_version'          => '7.1.2',
				'gutenberg_version'   => null,
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.2-alpha-61234-src（開発版の表記）・Gutenberg なし => true',
				'wp_version'          => '7.2-alpha-61234-src',
				'gutenberg_version'   => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.2-beta1（ベータ版）・Gutenberg なし => true',
				'wp_version'          => '7.2-beta1',
				'gutenberg_version'   => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.2-RC2（RC 版）・Gutenberg なし => true',
				'wp_version'          => '7.2-RC2',
				'gutenberg_version'   => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.2（正式版）・Gutenberg なし => true',
				'wp_version'          => '7.2',
				'gutenberg_version'   => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.3・Gutenberg なし => true',
				'wp_version'          => '7.3',
				'gutenberg_version'   => null,
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.2・Gutenberg のバージョンが空文字（Gutenberg なしの扱い） => true',
				'wp_version'          => '7.2',
				'gutenberg_version'   => '',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress のバージョンが空文字・Gutenberg なし（判定できない） => false',
				'wp_version'          => '',
				'gutenberg_version'   => null,
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.1・Gutenberg 23.7.9（対応前） => false',
				'wp_version'          => '7.1',
				'gutenberg_version'   => '23.7.9',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.2・Gutenberg 23.7.9（WordPress は対応済みでも Gutenberg のバージョンを優先） => false',
				'wp_version'          => '7.2',
				'gutenberg_version'   => '23.7.9',
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'WordPress 7.1・Gutenberg 23.8.0（WordPress は対応前でも Gutenberg のバージョンを優先） => true',
				'wp_version'          => '7.1',
				'gutenberg_version'   => '23.8.0',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.2・Gutenberg 23.8.0 => true',
				'wp_version'          => '7.2',
				'gutenberg_version'   => '23.8.0',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'WordPress 7.1・Gutenberg 24.0.0 => true',
				'wp_version'          => '7.1',
				'gutenberg_version'   => '24.0.0',
				'expected'            => true,
			),
		);

		foreach ( $test_cases as $case ) {
			// テスト関数実行.
			// Run the function.
			$actual = vk_simple_copy_block_is_block_type_template_supported_by_versions( $case['wp_version'], $case['gutenberg_version'] );

			// 期待値テスト.
			// Assert the expected value.
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * 今の環境の WordPress のバージョンから、設定の template を読むかを判定すること。
	 * Check whether the editor reads the template in the settings from the WordPress version in the current environment.
	 *
	 * @return void
	 */
	public function test_vk_simple_copy_block_is_block_type_template_supported() {
		// Gutenberg プラグインが有効な環境では、WordPress のバージョンを差し替えても判定が変わらないため対象外.
		// Skip with the Gutenberg plugin, because changing the WordPress version does not change the result.
		if ( defined( 'GUTENBERG_VERSION' ) ) {
			$this->markTestSkipped( 'Gutenberg プラグインが有効なため対象外 / Skipped because the Gutenberg plugin is active.' );
		}

		// テストの配列（WordPress のバージョン => 期待値）.
		// Test cases (WordPress version => expected).
		$test_cases = array(
			array(
				'test_condition_name' => '7.1 => false',
				'wp_version'          => '7.1',
				'expected'            => false,
			),
			array(
				'test_condition_name' => '7.2-RC2（RC 版） => true',
				'wp_version'          => '7.2-RC2',
				'expected'            => true,
			),
			array(
				'test_condition_name' => '7.2 => true',
				'wp_version'          => '7.2',
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'バージョンが空文字（判定できない） => false',
				'wp_version'          => '',
				'expected'            => false,
			),
		);

		foreach ( $test_cases as $case ) {
			// get_bloginfo( 'version' ) が返すバージョンを差し替える.
			// Replace the version returned by get_bloginfo( 'version' ).
			$GLOBALS['wp_version'] = $case['wp_version'];

			// テスト関数実行.
			// Run the function.
			$actual = vk_simple_copy_block_is_block_type_template_supported();

			// 期待値テスト.
			// Assert the expected value.
			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * Simple Copy・Copy Button Wrap ブロックの編集用スクリプトの前に、判定結果が出力されること。
	 * The check result is printed before the editor scripts of the Simple Copy and Copy Button Wrap blocks.
	 *
	 * @return void
	 */
	public function test_vk_simple_copy_block_add_block_type_template_script() {
		// Gutenberg プラグインが有効な環境では、WordPress のバージョンを差し替えても判定が変わらないため対象外.
		// Skip with the Gutenberg plugin, because changing the WordPress version does not change the result.
		if ( defined( 'GUTENBERG_VERSION' ) ) {
			$this->markTestSkipped( 'Gutenberg プラグインが有効なため対象外 / Skipped because the Gutenberg plugin is active.' );
		}

		// 対象のブロックの編集用スクリプトのハンドルを集める.
		// build/ が無くブロックが登録されていないとき（CI など）は、src/ の block.json から登録する.
		// Collect the editor script handles of the target blocks.
		// When the blocks are not registered because build/ does not exist (e.g. CI), register them from block.json in src/.
		$handles = array();
		foreach ( array( 'simple-copy', 'copy-button-wrap' ) as $block_slug ) {
			$block_name = 'vk-simple-copy-block/' . $block_slug;
			$block_type = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
			if ( ! $block_type ) {
				$block_type                     = register_block_type( VK_SIMPLE_COPY_BLOCK_DIR_PATH . 'src/' . $block_slug );
				$this->registered_block_names[] = $block_name;
			}
			$this->assertNotEmpty( $block_type->editor_script_handles, $block_name . ' の編集用スクリプトが登録されていない / The editor script is not registered.' );
			$handles = array_merge( $handles, $block_type->editor_script_handles );
		}

		// 書き換える前のインラインスクリプトを退避する.
		// Back up the inline scripts before overwriting them.
		foreach ( $handles as $handle ) {
			$this->original_before_scripts[ $handle ] = wp_scripts()->get_data( $handle, 'before' );
		}

		// テストの配列（WordPress のバージョン => 編集用スクリプトの前に出力される値）.
		// Test cases (WordPress version => script printed before the editor scripts).
		$test_cases = array(
			array(
				'test_condition_name' => '7.1 => false を出力',
				'wp_version'          => '7.1',
				'expected'            => 'window.vkSimpleCopyBlock = Object.assign( window.vkSimpleCopyBlock || {}, {"blockTypeTemplateSupported":false} );',
			),
			array(
				'test_condition_name' => '7.2-RC2（RC 版） => true を出力',
				'wp_version'          => '7.2-RC2',
				'expected'            => 'window.vkSimpleCopyBlock = Object.assign( window.vkSimpleCopyBlock || {}, {"blockTypeTemplateSupported":true} );',
			),
			array(
				'test_condition_name' => '7.2 => true を出力',
				'wp_version'          => '7.2',
				'expected'            => 'window.vkSimpleCopyBlock = Object.assign( window.vkSimpleCopyBlock || {}, {"blockTypeTemplateSupported":true} );',
			),
			array(
				'test_condition_name' => 'バージョンが空文字（判定できない） => false を出力',
				'wp_version'          => '',
				'expected'            => 'window.vkSimpleCopyBlock = Object.assign( window.vkSimpleCopyBlock || {}, {"blockTypeTemplateSupported":false} );',
			),
		);

		foreach ( $test_cases as $case ) {
			// バージョンを差し替え、前のケースで付けたインラインスクリプトを空にする.
			// Replace the version and clear the inline scripts added in the previous case.
			$GLOBALS['wp_version'] = $case['wp_version'];
			foreach ( $handles as $handle ) {
				wp_scripts()->add_data( $handle, 'before', array() );
			}

			// テスト関数実行.
			// Run the function.
			vk_simple_copy_block_add_block_type_template_script();

			// 2 つのブロックの編集用スクリプトそれぞれに、前に出力するスクリプトとして 1 件だけ付くことを確認する.
			// get_inline_script_data() は WordPress のバージョンによって sourceURL のコメントを足すため、登録された値そのものを比べる.
			// Assert that exactly one script is attached before each editor script of the two blocks.
			// Compare the registered value itself, because get_inline_script_data() appends a sourceURL comment depending on the WordPress version.
			foreach ( $handles as $handle ) {
				$actual = wp_scripts()->get_data( $handle, 'before' );
				$this->assertSame( array( $case['expected'] ), $actual, $case['test_condition_name'] . ' / ' . $handle );
			}
		}
	}
}
