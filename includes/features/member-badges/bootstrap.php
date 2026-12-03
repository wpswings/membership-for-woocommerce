<?php
/**
 * WPS-8536 — Member Badges on Reviews & Comments.
 *
 * Shows a membership badge next to a member's name on WooCommerce product reviews and
 * WordPress comments — classic templates (comment_author / get_comment_author_link) and
 * block themes (core/comment-author-name, woocommerce/product-review-author-name).
 *
 * @package    Membership_For_Woocommerce
 * @subpackage Membership_For_Woocommerce/includes/features/member-badges
 * @since      3.2.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Member badges feature.
 */
class Mfw_Feature_Member_Badges {

	/**
	 * Per-request badge cache: user_id => html.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Boot.
	 */
	public static function init() {

		add_filter( 'mfw_feature_settings_sections', array( __CLASS__, 'settings' ) );

		if ( ! Mfw_Feature_Helper::enabled( 'mfw_badges_enable' ) ) {
			return;
		}

		// Classic templates.
		add_filter( 'comment_author', array( __CLASS__, 'filter_comment_author' ), 20, 2 );
		add_filter( 'get_comment_author_link', array( __CLASS__, 'filter_author_link' ), 20, 3 );

		// Block themes.
		add_filter( 'render_block_core/comment-author-name', array( __CLASS__, 'filter_block' ), 20, 3 );
		add_filter( 'render_block_woocommerce/product-review-author-name', array( __CLASS__, 'filter_block' ), 20, 3 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * Settings section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function settings( $sections ) {
		$sections['member_badges'] = array(
			'title'       => __( 'Member Badges', 'membership-for-woocommerce' ),
			'description' => __( 'Show a badge next to member names on product reviews and post comments. If a member holds several plans/levels, only the highest one is shown. Expired, cancelled and paused members get no badge.', 'membership-for-woocommerce' ),
			'fields'      => array(
				array(
					'id'      => 'mfw_badges_enable',
					'type'    => 'checkbox',
					'label'   => __( 'Enable member badges', 'membership-for-woocommerce' ),
					'default' => 'no',
				),
				array(
					'id'      => 'mfw_badges_position',
					'type'    => 'select',
					'label'   => __( 'Position', 'membership-for-woocommerce' ),
					'options' => array(
						'after'  => __( 'After the name', 'membership-for-woocommerce' ),
						'before' => __( 'Before the name', 'membership-for-woocommerce' ),
					),
					'default' => 'after',
				),
				array(
					'id'      => 'mfw_badges_on_reviews',
					'type'    => 'checkbox',
					'label'   => __( 'Show on product reviews', 'membership-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'id'      => 'mfw_badges_on_comments',
					'type'    => 'checkbox',
					'label'   => __( 'Show on post comments', 'membership-for-woocommerce' ),
					'default' => 'yes',
				),
				array(
					'id'        => 'mfw_badges_plans',
					'type'      => 'per_plan',
					'label'     => __( 'Badges per plan / level', 'membership-for-woocommerce' ),
					'desc'      => __( 'Leave the label empty to show no badge for that plan. Icon: a Dashicon name (e.g. "star-filled", "awards") or an image URL.', 'membership-for-woocommerce' ),
					'subfields' => array(
						array(
							'id'    => 'label',
							'type'  => 'text',
							'label' => __( 'Badge label', 'membership-for-woocommerce' ),
						),
						array(
							'id'      => 'color',
							'type'    => 'color',
							'label'   => __( 'Color', 'membership-for-woocommerce' ),
							'default' => '#2271b1',
						),
						array(
							'id'    => 'icon',
							'type'  => 'text',
							'label' => __( 'Icon', 'membership-for-woocommerce' ),
						),
					),
				),
			),
		);
		return $sections;
	}

	/**
	 * Front-end styles (tiny, inline-flex pill that inherits the theme font).
	 */
	public static function styles() {
		wp_register_style( 'mfw-member-badges', false, array(), '3.2.0' );
		wp_enqueue_style( 'mfw-member-badges' );
		wp_add_inline_style(
			'mfw-member-badges',
			'.mfw-member-badge{display:inline-flex;align-items:center;gap:3px;margin:0 .35em;padding:1px 7px;border-radius:999px;font-size:.72em;font-weight:600;line-height:1.6;vertical-align:middle;white-space:nowrap;color:#fff;background:var(--mfw-badge,#2271b1);text-transform:none;letter-spacing:normal}'
			. '.mfw-member-badge img{width:1em;height:1em;object-fit:contain}.mfw-member-badge .dashicons{font-size:1em;width:1em;height:1em;line-height:1}'
		);
		if ( self::uses_dashicons() ) {
			wp_enqueue_style( 'dashicons' );
		}
	}

	/**
	 * Whether any badge uses a Dashicon.
	 *
	 * @return bool
	 */
	private static function uses_dashicons() {
		foreach ( (array) get_option( 'mfw_badges_plans', array() ) as $row ) {
			if ( ! empty( $row['icon'] ) && ! preg_match( '#^https?://#', $row['icon'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Badge HTML for a user ('' when none).
	 *
	 * @param int $user_id User id.
	 * @return string
	 */
	public static function badge_html( $user_id ) {

		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return '';
		}
		if ( isset( self::$cache[ $user_id ] ) ) {
			return self::$cache[ $user_id ];
		}

		$config   = (array) get_option( 'mfw_badges_plans', array() );
		$with_tag = array_keys( array_filter( $config, static fn( $row ) => ! empty( $row['label'] ) ) );
		$plan_key = $with_tag ? Mfw_Feature_Helper::get_highest_plan_key( $user_id, $with_tag ) : '';
		$html     = '';

		if ( $plan_key ) {
			$row       = $config[ $plan_key ];
			$color     = sanitize_hex_color( isset( $row['color'] ) ? $row['color'] : '' );
			$icon      = isset( $row['icon'] ) ? trim( $row['icon'] ) : '';
			$icon_html = '';
			if ( $icon && preg_match( '#^https?://#', $icon ) ) {
				$icon_html = sprintf( '<img src="%s" alt="" aria-hidden="true" />', esc_url( $icon ) );
			} elseif ( $icon ) {
				$icon_html = sprintf( '<span class="dashicons dashicons-%s" aria-hidden="true"></span>', esc_attr( sanitize_html_class( str_replace( 'dashicons-', '', $icon ) ) ) );
			}
			$html = sprintf(
				'<span class="mfw-member-badge mfw-member-badge--%1$s" style="--mfw-badge:%2$s" title="%3$s">%4$s<span class="mfw-member-badge__label">%5$s</span></span>',
				esc_attr( $plan_key ),
				esc_attr( $color ? $color : '#2271b1' ),
				esc_attr( $row['label'] ),
				$icon_html,
				esc_html( $row['label'] )
			);
		}

		/**
		 * Filters the member badge markup.
		 *
		 * @since 3.2.0
		 * @param string $html     Badge HTML ('' for none).
		 * @param int    $user_id  User id.
		 * @param string $plan_key Plan key the badge belongs to ('' for none).
		 */
		self::$cache[ $user_id ] = (string) apply_filters( 'wps_membership_badge_html', $html, $user_id, $plan_key );
		return self::$cache[ $user_id ];
	}

	/**
	 * Whether a badge should be shown for this comment in the current context.
	 *
	 * @param WP_Comment|null $comment Comment.
	 * @return bool
	 */
	private static function should_show( $comment ) {
		if ( ! $comment instanceof WP_Comment || ! $comment->user_id || is_admin() || is_feed() || wp_is_json_request() ) {
			return false;
		}
		if ( ! in_array( $comment->comment_type, array( 'comment', 'review', '' ), true ) ) {
			return false;
		}
		$is_review = 'product' === get_post_type( $comment->comment_post_ID );
		return $is_review ? Mfw_Feature_Helper::enabled( 'mfw_badges_on_reviews', 'yes' ) : Mfw_Feature_Helper::enabled( 'mfw_badges_on_comments', 'yes' );
	}

	/**
	 * Attach the badge to a name.
	 *
	 * @param string $name    Name HTML.
	 * @param int    $user_id User id.
	 * @return string
	 */
	private static function attach( $name, $user_id ) {
		$badge = self::badge_html( $user_id );
		if ( '' === $badge || false !== strpos( $name, 'mfw-member-badge' ) ) {
			return $name;
		}
		return 'before' === get_option( 'mfw_badges_position', 'after' ) ? $badge . $name : $name . $badge;
	}

	/**
	 * Classic: comment_author() display filter (used by WooCommerce review-meta.php).
	 *
	 * @param string $author     Author name.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function filter_comment_author( $author, $comment_id = 0 ) {
		$comment = get_comment( $comment_id );
		if ( ! self::should_show( $comment ) ) {
			return $author;
		}
		// Core already ran esc_html on this filter at priority 10; only trusted badge markup is added.
		return self::attach( $author, (int) $comment->user_id );
	}

	/**
	 * Classic: author link (wp_list_comments default callback).
	 *
	 * @param string $link       Link HTML.
	 * @param string $author     Author.
	 * @param int    $comment_id Comment id.
	 * @return string
	 */
	public static function filter_author_link( $link, $author = '', $comment_id = 0 ) {
		$comment = get_comment( $comment_id );
		return self::should_show( $comment ) ? self::attach( $link, (int) $comment->user_id ) : $link;
	}

	/**
	 * Block themes: append the badge inside the author-name block wrapper.
	 *
	 * @param string   $content Block HTML.
	 * @param array    $block   Parsed block.
	 * @param WP_Block $instance Block instance.
	 * @return string
	 */
	public static function filter_block( $content, $block, $instance = null ) {
		if ( '' === trim( $content ) || ! $instance instanceof WP_Block || empty( $instance->context['commentId'] ) ) {
			return $content;
		}
		$comment = get_comment( $instance->context['commentId'] );
		if ( ! self::should_show( $comment ) ) {
			return $content;
		}
		$badge = self::badge_html( (int) $comment->user_id );
		if ( '' === $badge || false !== strpos( $content, 'mfw-member-badge' ) ) {
			return $content;
		}
		if ( 'before' === get_option( 'mfw_badges_position', 'after' ) ) {
			return preg_replace( '/^(\s*<[^>]+>)/', '$1' . $badge, $content, 1 );
		}
		$pos = strrpos( $content, '</' );
		return false === $pos ? $content . $badge : substr_replace( $content, $badge, $pos, 0 );
	}
}

Mfw_Feature_Member_Badges::init();
