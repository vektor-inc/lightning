<?php
/**
 * ウィジェット設定の保存と出力の回帰テスト。
 *
 * @package Lightning
 */

/** ウィジェットの安全性を確認する。 */
class Lightning_Widget_Security_Test extends WP_UnitTestCase {

	/**
	 * 元の利用者 ID。
	 *
	 * @var int
	 */
	private $previous_user_id;
	/**
	 * 元の投稿一覧の状態。
	 *
	 * @var mixed
	 */
	private $previous_widget_global;
	/**
	 * 投稿一覧の状態が定義済みか。
	 *
	 * @var bool
	 */
	private $had_widget_global;

	/**
	 * HTML を無制限に保存できない利用者を用意する。
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->previous_user_id       = get_current_user_id();
		$this->had_widget_global      = array_key_exists( 'is_contentsarea_posts_widget', $GLOBALS );
		$this->previous_widget_global = $GLOBALS['is_contentsarea_posts_widget'] ?? null;
		$user                         = self::factory()->user->create_and_get( array( 'role' => 'administrator' ) );
		$user->add_cap( 'unfiltered_html', false );
		wp_set_current_user( $user->ID );
		$this->assertFalse( current_user_can( 'unfiltered_html' ) );
	}

	/**
	 * 利用者と投稿一覧のグローバル状態を戻す。
	 *
	 * @return void
	 */
	public function tear_down() {
		wp_set_current_user( $this->previous_user_id );
		if ( $this->had_widget_global ) {
			$GLOBALS['is_contentsarea_posts_widget'] = $this->previous_widget_global;
		} else {
			unset( $GLOBALS['is_contentsarea_posts_widget'] );
		}
		parent::tear_down();
	}

	/**
	 * Full Wide Title の各項目が保存時に整えられることを確認する。
	 *
	 * @return void
	 */
	public function test_update_full_wide_title() {
		$widget = new LTG_Theme_Full_Wide_Title();
		$input  = array(
			'media_image_id'     => '12',
			'title_bg_color'     => '#abcdef',
			'title_font_color'   => '#123" onmouseover="alert(1)',
			'title_shadow_color' => '#000" onmouseover="alert(1)',
			'title_shadow_use'   => 'true',
			'bg_parallax'        => 'true',
			'title'              => '<i class="fa fa-star"></i>Title<script>alert(1)</script>',
			'text'               => '<b>Caption</b><img src=x onerror="alert(1)">',
			'margin_top'         => '0;',
			'margin_bottom'      => '40px',
		);
		$saved  = $widget->update( $input, array( 'retained' => 'keep' ) );
		$this->assertSame( 'keep', $saved['retained'] );
		$this->assertSame( 12, $saved['media_image_id'] );
		$this->assertSame( '#abcdef', $saved['title_bg_color'] );
		foreach ( array( 'title_font_color', 'title_shadow_color' ) as $key ) {
			$this->assertEmpty( $saved[ $key ] );
		}
		$this->assertStringContainsString( '<i class="fa fa-star"></i>Title', $saved['title'] );
		$this->assertStringNotContainsString( '<script', $saved['title'] );
		$this->assertStringNotContainsString( 'onerror', $saved['text'] );
		$this->assertTrue( $saved['title_shadow_use'] );
		$this->assertTrue( $saved['bg_parallax'] );
		$this->assertSame( '40px', $saved['margin_bottom'] );
	}

	/**
	 * 投稿一覧の保存値を整え、許可された見出しの HTML は残す。
	 *
	 * @return void
	 */
	public function test_update_post_list() {
		$widget = new WP_Widget_ltg_post_list();
		$input  = array(
			'format'    => '1" onmouseover="alert(1)',
			'count'     => '5" onmouseover="alert(1)',
			'label'     => '<i class="fa fa-star"></i>News<script>alert(1)</script>',
			'post_type' => 'post',
			'terms'     => '1,a2',
			'more_url'  => 'javascript:alert(1)',
			'more_text' => '<i class="fa fa-arrow-right"></i>More<script>alert(1)</script>',
		);
		$saved  = $widget->update( $input, array( 'retained' => 'keep' ) );
		$this->assertSame( 'keep', $saved['retained'] );
		$this->assertSame( '0', $saved['format'] );
		$this->assertSame( 5, $saved['count'] );
		$this->assertStringContainsString( '<i class="fa fa-star"></i>News', $saved['label'] );
		$this->assertStringNotContainsString( '<script', $saved['label'] );
		$this->assertStringContainsString( '<i class="fa fa-arrow-right"></i>More', $saved['more_text'] );
		$this->assertStringNotContainsString( '<script', $saved['more_text'] );
		$this->assertSame( '', $saved['more_url'] );
		$this->assertSame( '1,2', $saved['terms'] );
		foreach ( array( '0', '1' ) as $format ) {
			$input['format'] = $format;
			$this->assertSame( $format, $widget->update( $input, array() )['format'] );
		}
	}

	/**
	 * テンプレート名に使う投稿タイプからパスの文字を取り除く。
	 *
	 * @return void
	 */
	public function test_update_post_list_post_type() {
		$widget = new WP_Widget_ltg_post_list();
		$cases  = array(
			'post'         => 'post',
			'my_cpt'       => 'my_cpt',
			'my-cpt'       => 'my-cpt',
			'../my_cpt'    => 'my_cpt',
			'my/cpt'       => 'mycpt',
			'my..cpt'      => 'mycpt',
			'../../my-cpt' => 'my-cpt',
			''             => 'post',
			'../..'        => 'post',
		);
		// 不正なパス文字の除去と正しい投稿タイプ名の保持を確認する.
		foreach ( $cases as $post_type => $expected ) {
			$saved = $widget->update( array( 'post_type' => $post_type ), array() );
			$this->assertSame( $expected, $saved['post_type'], 'post_type: ' . $post_type );
		}
	}

	/**
	 * 保存済みの投稿タイプを整えて検索とテンプレート選択に使う。
	 *
	 * @return void
	 */
	public function test_widget_post_list_post_type() {
		$widget = new WP_Widget_ltg_post_list();
		$cases  = array(
			'post'      => 'post',
			'my_cpt'    => 'my_cpt',
			'my-cpt'    => 'my-cpt',
			'../evil'   => 'evil',
			'post/../x' => 'postx',
			'../..'     => 'post',
			''          => 'post',
		);
		foreach ( $cases as $post_type => $expected ) {
			if ( 'post' !== $expected ) {
				register_post_type( $expected, array( 'public' => true ) );
			}
			$post_id = self::factory()->post->create( array( 'post_type' => $expected ) );
			$queried = array();
			$parts   = array();
			// クエリと実際のテンプレート候補を記録する.
			$query_callback = function ( $query ) use ( &$queried ) {
				$queried[] = $query->get( 'post_type' );
			};
			$part_callback  = function ( $slug, $name, $templates ) use ( &$parts ) {
				if ( 'template-parts/post/loop' === $slug ) {
					$parts[] = array( $name, $templates );
				}
			};
			add_action( 'pre_get_posts', $query_callback );
			add_action( 'get_template_part', $part_callback, 10, 3 );
			try {
				// 保存時の整形を通さず DB に入った値を再現する.
				update_option(
					$widget->option_name,
					array(
						2 => array(
							'post_type' => $post_type,
							'format'    => '0',
						),
					)
				);
				$stored = get_option( $widget->option_name );
				$this->render_widget( $widget, $stored[2] );
				$this->assertSame( $expected, $queried[0], '投稿タイプの検索値: ' . $post_type );
				$this->assertNotEmpty( $parts, 'テンプレート選択: ' . $post_type );
				$this->assertSame( array( $expected, array( 'template-parts/post/loop-' . $expected . '.php', 'template-parts/post/loop.php' ) ), $parts[0] );
			} finally {
				remove_action( 'pre_get_posts', $query_callback );
				remove_action( 'get_template_part', $part_callback );
				wp_delete_post( $post_id, true );
				if ( 'post' !== $expected ) {
					unregister_post_type( $expected );
				}
			}
		}
	}

	/**
	 * 余白の保存と出力で追加の CSS 宣言を除き、既存の単位を保つ。
	 *
	 * @return void
	 */
	public function test_widget_full_wide_title_margins() {
		$widget = new LTG_Theme_Full_Wide_Title();
		$cases  = array(
			'0;'                                   => '0',
			'40px'                                 => '40px',
			'2em;'                                 => '2em',
			' 40px; '                              => '40px',
			'0;background:url(//example.com/x)'    => '0',
			'2em; background:url(//example.com/x)' => '2em',
		);
		foreach ( $cases as $value => $expected ) {
			$instance = array(
				'margin_top'    => $value,
				'margin_bottom' => $value,
			);
			$saved    = $widget->update( $instance, array() );
			$this->assertSame( $expected, $saved['margin_top'] );
			$this->assertSame( $expected, $saved['margin_bottom'] );
			// 再保存前の値と整形済みの値の両方で、実際の style 属性を確認する.
			foreach ( array( $instance, $saved ) as $settings ) {
				$html = $this->render_widget( $widget, $settings );
				$this->assertStringContainsString( 'style="margin-top:' . $expected . ';margin-bottom:' . $expected . ';"', $html, '余白の出力: ' . $value );
				$this->assertStringNotContainsString( 'background', $html );
			}
		}
	}

	/**
	 * 保存処理を通さない不正値も、表示時に属性やタグへ抜け出せない。
	 *
	 * @return void
	 */
	public function test_widget() {
		$cases = array(
			array(
				'test_condition_name' => 'Full Wide Title の色と見出しを安全に表示する',
				'widget'              => new LTG_Theme_Full_Wide_Title(),
				'instance'            => array(
					'title'              => 'Title<script>alert(1)</script>',
					'text'               => 'Caption<img src=x onerror="alert(1)">',
					'title_font_color'   => '#123" onmouseover="alert(1)',
					'title_shadow_use'   => true,
					'title_shadow_color' => '#000" onfocus="alert(1)',
				),
			),
			array(
				'test_condition_name' => '投稿一覧の表示形式と見出しを安全に表示する',
				'widget'              => new WP_Widget_ltg_post_list(),
				'instance'            => array(
					'format'    => '1" onmouseover="alert(1)',
					'label'     => 'News<script>alert(1)</script><i onfocus="alert(1)"></i>',
					'more_url'  => 'javascript:alert(1)',
					'more_text' => '<script>alert(1)</script>More',
				),
			),
		);
		foreach ( $cases as $case ) {
			// 保存処理を迂回して DB に入れた値を表示する.
			update_option( $case['widget']->option_name, array( 2 => $case['instance'] ) );
			$stored = get_option( $case['widget']->option_name );
			$html   = $this->render_widget( $case['widget'], $stored[2] );
			$this->assertStringNotContainsString( '<script', $html );
			$this->assertStringNotContainsString( 'javascript:', $html );
			// DOM で実際の属性を調べ、エンティティ化された文字列と区別する.
			$document        = new DOMDocument();
			$previous_errors = libxml_use_internal_errors( true );
			try {
				$document->loadHTML( $html );
			} finally {
				libxml_clear_errors();
				libxml_use_internal_errors( $previous_errors );
			}
			$xpath = new DOMXPath( $document );
			$this->assertSame( 0, $xpath->query( '//@onmouseover | //@onfocus | //@onerror' )->length, $case['test_condition_name'] );
		}
	}

	/**
	 * 正しい保存済み設定と再保存後の設定が、期待する HTML を出す。
	 *
	 * @return void
	 */
	public function test_widget_valid_settings() {
		$cases = array(
			array(
				'test_condition_name' => 'Full Wide Title の色と見出しを安全に表示する',
				'widget'              => new LTG_Theme_Full_Wide_Title(),
				'instance'            => array(
					'title'              => '<i class="fa fa-star"></i>Title',
					'text'               => '<b>Caption</b>',
					'title_font_color'   => '#abc',
					'title_shadow_use'   => true,
					'title_shadow_color' => '#123456',
					'title_bg_color'     => '#ffffff',
					'media_image_id'     => '',
					'margin_top'         => '0;',
					'margin_bottom'      => '40px',
					'bg_parallax'        => false,
				),
				// 追加宣言を除くため末尾のセミコロンも整え、二重の区切りを出力しない.
				'expected'            => '<div class="widget_ltg_full_wide_title_outer" style="background: #ffffff;margin-top:0;margin-bottom:40px;"><h2 class="widget_ltg_full_wide_title_title" style="color:#abc;text-shadow:0 0 0.3em #123456"><i class="fa fa-star"></i>Title</h2><p style="color:#abc;text-shadow:0 0 0.3em #123456" class="widget_ltg_full_wide_title_caption"><b>Caption</b></p></div>',
			),
			array(
				'test_condition_name' => '投稿一覧の表示形式と見出しを安全に表示する',
				'widget'              => new WP_Widget_ltg_post_list(),
				'instance'            => array(
					'format'    => '1',
					'count'     => '5',
					'label'     => '<i class="fa fa-star"></i>News',
					'post_type' => 'post',
					'terms'     => '',
					'more_url'  => 'https://example.org/news/',
					'more_text' => '<i class="fa fa-arrow-right"></i>More',
				),
				'expected'            => '<div class="pt_1"><h3><i class="fa fa-star"></i>News</h3><div class="text-right" style="margin-top:1em;"><a href="https://example.org/news/" class="btn btn-default btn-xs"><i class="fa fa-arrow-right"></i>More</a></div></div>',
			),
		);
		foreach ( $cases as $case ) {
			$this->assertSame( $case['expected'], $this->render_widget( $case['widget'], $case['instance'] ), $case['test_condition_name'] );
			$saved = $case['widget']->update( $case['instance'], array() );
			$this->assertSame( $case['expected'], $this->render_widget( $case['widget'], $saved ), $case['test_condition_name'] );
		}
	}

	/**
	 * 管理フォームでも保存済みの不正値から属性へ抜け出せない。
	 *
	 * @return void
	 */
	public function test_form() {
		$widget = new WP_Widget_ltg_post_list();
		ob_start();
		$widget->form(
			array(
				'label' => '"><script>alert(1)</script>',
				'count' => '5" onmouseover="alert(1)',
			)
		);
		$html = ob_get_clean();
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '" onmouseover="', $html );
	}

	/**
	 * ウィジェットを共通のラッパーで描画する。
	 *
	 * @param WP_Widget $widget 対象ウィジェット.
	 * @param array     $instance 保存済み設定.
	 * @return string 出力 HTML。
	 */
	private function render_widget( $widget, $instance ) {
		ob_start();
		$widget->widget(
			array(
				'before_widget' => '',
				'after_widget'  => '',
				'before_title'  => '<h3>',
				'after_title'   => '</h3>',
			),
			$instance
		);
		return ob_get_clean();
	}
}
