<?php
/**
 * VK Swiper bootstrap integration tests.
 * VK Swiper の候補登録の統合テスト。
 *
 * @package Lightning
 */

/** VK Swiper integration tests / VK Swiper 統合テスト。 */
class Lightning_VK_Swiper_Bootstrap_Test extends WP_UnitTestCase {
	/**
	 * Verify the theme loaded its bootstrap and registered its own candidate.
	 * テーマ自身の bootstrap 読み込みと候補登録を検証する。
	 *
	 * @return void
	 */
	public function test_vk_swiper_candidates() {
		$path = dirname( __DIR__, 2 ) . '/vendor/vektor-inc/vk-swiper';

		// Inspect registration without loading the bootstrap from the test.
		// テストから読み込まず、テーマによる登録を確認する.
		$this->assertContains( realpath( $path . '/bootstrap.php' ), get_included_files() );
		$this->assertContains(
			array(
				'version' => require $path . '/src/swiper-version.php',
				'path'    => $path,
			),
			apply_filters( 'vk_swiper_candidates', array() )
		);
	}
}
