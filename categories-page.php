<?php
/**
 * Plugin Name: Categories Page
 * Plugin URI: https://wordpress.org/plugins/categories-page/
 * Description: Displays a table listing of all Categories registered on your website. Shortcode.
 * Version: 1.3.1
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Mervin Praison
 * Author URI: https://mer.vin
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: categories-page
 * Domain Path: /lang
 *
 * @package Categories Page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CATEGORIES_PAGE_VERSION', '1.3.1' );

/**
 * Main Categories Page plugin class.
 */
class CategoriesPage {
	/**
	 * Plugin version (kept for backwards compatibility).
	 *
	 * @var string
	 */
	const version = CATEGORIES_PAGE_VERSION;

	/**
	 * Whether sortable table initialization script has been attached.
	 *
	 * @var bool
	 */
	private static $init_table = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'version_upgrade' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_shortcode( 'get_categories', array( $this, 'shortcode' ) );
		add_filter( 'widget_display_callback', array( $this, 'widget_display' ), 10, 3 );
		add_filter( 'widget_update_callback', array( $this, 'widget_update' ), 10, 4 );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'filter_plugin_actions' ) );
		add_action( 'parse_request', array( $this, 'parse_request' ) );
	}

	/**
	 * Sanitizes and stores custom Tag Cloud widget fields on save.
	 *
	 * @param array     $instance     Current widget instance settings.
	 * @param array     $new_instance New widget instance settings.
	 * @param array     $old_instance Previous widget instance settings.
	 * @param WP_Widget $widget       Current widget instance.
	 * @return array
	 */
	public static function widget_update( $instance, $new_instance, $old_instance, $widget ) {
		if ( isset( $widget->id_base ) && 'tag_cloud' === $widget->id_base && isset( $instance['taxonomy'] ) && 'post_tag' === $instance['taxonomy'] ) {
			if ( isset( $new_instance['tags_page_url'] ) ) {
				$instance['tags_page_url'] = esc_url_raw( $new_instance['tags_page_url'] );
			}
			if ( isset( $new_instance['tags_page_caption'] ) ) {
				$instance['tags_page_caption'] = sanitize_text_field( $new_instance['tags_page_caption'] );
			}
		}
		return $instance;
	}

	/**
	 * Registers and enqueues frontend styles and scripts.
	 */
	public function enqueue_scripts() {
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';

		wp_register_style( 'categories-page', plugins_url( "/css/tags-page{$suffix}.css", __FILE__ ), array(), CATEGORIES_PAGE_VERSION );
		wp_enqueue_style( 'categories-page' );

		wp_register_script( 'webtoolkit.sortabletable', plugins_url( "/js/webtoolkit.sortabletable{$suffix}.js", __FILE__ ), array( 'jquery' ), CATEGORIES_PAGE_VERSION, true );
	}

	/**
	 * Enqueues admin assets on widgets.php.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function admin_enqueue_scripts( $hook ) {
		if ( 'widgets.php' !== $hook ) {
			return;
		}
		$suffix = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ? '' : '.min';
		wp_enqueue_style( 'categories-page-admin', plugins_url( "/css/admin{$suffix}.css", __FILE__ ), array(), CATEGORIES_PAGE_VERSION );
		wp_enqueue_script( 'categories-page-admin', plugins_url( "/js/admin{$suffix}.js", __FILE__ ), array( 'jquery', 'wplink' ), CATEGORIES_PAGE_VERSION, true );
		wp_enqueue_style( 'editor-buttons' );
		require_once ABSPATH . WPINC . '/class-wp-editor.php';
		add_action( 'admin_footer', array( $this, 'wp_link_dialog_footer' ) );
	}

	/**
	 * Outputs the WordPress link dialog markup in the admin footer.
	 */
	public function wp_link_dialog_footer() {
		_WP_Editors::wp_link_dialog();
	}

	/**
	 * Appends the "all tags" link to Tag Cloud widget output when configured.
	 *
	 * @param array     $instance Widget instance settings.
	 * @param WP_Widget $widget   Widget object.
	 * @param array     $args     Widget display arguments.
	 * @return array|false
	 */
	public function widget_display( $instance, $widget, $args ) {
		if (
			! isset( $widget->id_base ) ||
			'tag_cloud' !== $widget->id_base ||
			empty( $instance['taxonomy'] ) ||
			'post_tag' !== $instance['taxonomy'] ||
			empty( $instance['tags_page_url'] ) ||
			empty( $instance['tags_page_caption'] )
		) {
			return $instance;
		}

		$args['after_widget'] = sprintf(
			'<a href="%s" class="all-tags-link">%s</a>',
			esc_url( $instance['tags_page_url'] ),
			esc_html( $instance['tags_page_caption'] )
		) . $args['after_widget'];

		$widget->widget( $args, $instance );
		return false;
	}

	/**
	 * Renders the [get_categories] shortcode table.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Escaped HTML markup.
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'pagesize' => 0,
			),
			$atts,
			'get_categories'
		);

		$pagesize      = absint( $atts['pagesize'] );
		$tag_caption   = __( 'Tag', 'categories-page' );
		$count_caption = __( 'Count', 'categories-page' );

		$ret = sprintf(
			'<table class="tags_table">
				<thead>
					<tr>
						<th class="tags_table_column_tag_caption">%1$s</th>
						<th class="tags_table_column_count_caption">%2$s</th>
					</tr>
				</thead>
				<tbody>',
			esc_html( $tag_caption ),
			esc_html( $count_caption )
		);

		$tags       = get_categories();
		$tags       = is_array( $tags ) ? array_values( $tags ) : array();
		$total_tags = count( $tags );
		$start      = 0;
		$end        = $total_tags;
		$match      = array();

		if ( $total_tags > 0 ) {
			/* translators: %s: category name */
			$view_link = __( 'View all posts in %s', 'categories-page' );

			if ( $pagesize >= 1 ) {
				$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
				if ( '' !== $request_uri && preg_match( '#^(.+)/page/(\d+)#i', $request_uri, $match ) ) {
					$page_num = max( 1, absint( $match[2] ) );
					$start    = ( $page_num - 1 ) * $pagesize;
					if ( $start >= $total_tags ) {
						$start = (int) ( floor( ( $total_tags - 1 ) / $pagesize ) * $pagesize );
					}
				}
				$end = min( $total_tags, $start + $pagesize );
			}

			for ( $i = $start; $i < $end; $i++ ) {
				$tag  = $tags[ $i ];
				$ret .= sprintf(
					'<tr>
						<td class="tags_table_column_tag"><a href="%3$s" title="%4$s">%1$s</a></td>
						<td class="tags_table_column_count">%2$d</td>
					</tr>',
					esc_html( $tag->name ),
					(int) $tag->count,
					esc_url( get_category_link( $tag->term_id ) ),
					esc_attr( sprintf( $view_link, $tag->name ) )
				);
			}
		}

		$ret .= sprintf(
			'</tbody>
				<tfoot>
					<tr>
						<th class="tags_table_column_tag_caption">%1$s</th>
						<th class="tags_table_column_count_caption">%2$s</th>
					</tr>
				</tfoot>
			</table>',
			esc_html( $tag_caption ),
			esc_html( $count_caption )
		);

		if ( $pagesize >= 1 && $total_tags > 0 && ( $start > 0 || $end < $total_tags ) ) {
			$page       = (int) ceil( $end / $pagesize );
			$page_count = (int) ceil( $total_tags / $pagesize );
			$ret       .= '<div class="categories-page-pagination">';
			/* translators: 1: current page number, 2: total number of pages */
			$label  = sprintf( __( 'Page %1$s of %2$s', 'categories-page' ), $page, $page_count );
			$ret   .= '<span>' . esc_html( $label ) . '</span>';
			$pstart = $page <= 3 ? 1 : $page - 2;
			$pend   = $page + 3 >= $page_count ? $page_count : $page + 2;

			if ( empty( $match ) ) {
				$base_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
				$base_uri = rtrim( $base_uri, '/' );
				$match    = array( 1 => $base_uri );
			}

			if ( $pstart > 1 ) {
				$ret .= sprintf( '<a href="%1$s" class="first-page">1</a> &hellip; ', esc_url( $match[1] ) );
			}
			for ( $i = $pstart; $i <= $pend; $i++ ) {
				if ( $page === $i ) {
					$ret .= sprintf( '<span class="current-page">%1$d</span>', $i );
				} else {
					$ret .= sprintf( '<a href="%1$s/page/%2$d">%2$d</a>', esc_url( $match[1] ), $i );
				}
			}
			if ( $pend < $page_count ) {
				$ret .= sprintf( ' &hellip; <a href="%1$s/page/%2$d" class="last-page">%2$d</a>', esc_url( $match[1] ), $page_count );
			}
			$ret .= '</div>';
		}

		wp_enqueue_script( 'webtoolkit.sortabletable' );
		if ( ! self::$init_table ) {
			wp_add_inline_script(
				'webtoolkit.sortabletable',
				'jQuery(document).ready(function($){$(".tags_table").each(function(){SortableTable(this);});});'
			);
			self::$init_table = true;
		}

		return $ret;
	}

	/**
	 * Handles plugin option upgrades across versions.
	 */
	public function version_upgrade() {
		$registered_version = get_option( 'tags_page_version', '0' );
		if ( version_compare( $registered_version, CATEGORIES_PAGE_VERSION, '<' ) ) {
			if ( false !== get_option( 'tags_page_options' ) ) {
				update_option( 'tags_page_display_options_moved', true );
			}
			if ( version_compare( $registered_version, '1.1', '<' ) ) {
				$widget_tag_cloud_option = get_option( 'widget_tag_cloud', '' );
				if ( is_array( $widget_tag_cloud_option ) ) {
					foreach ( $widget_tag_cloud_option as &$tag_cloud ) {
						if ( is_array( $tag_cloud ) && isset( $tag_cloud['taxonomy'] ) && 'post_tag' === $tag_cloud['taxonomy'] ) {
							if ( ! isset( $tag_cloud['tags_page_caption'] ) ) {
								$tag_cloud['tags_page_caption'] = __( '(all tags)', 'categories-page' );
							}
							$tags_page_options = get_option( 'tags_page_options', '' );
							if ( is_array( $tags_page_options ) && isset( $tags_page_options['tags_page_url'] ) && ! isset( $tag_cloud['tags_page_url'] ) ) {
								$tag_cloud['tags_page_url'] = $tags_page_options['tags_page_url'];
							}
						}
					}
					unset( $tag_cloud );
				}
				update_option( 'widget_tag_cloud', $widget_tag_cloud_option );
				delete_option( 'tags_page_options' );
			}
			update_option( 'tags_page_version', CATEGORIES_PAGE_VERSION );
		}
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_pointers_header' ) );
	}

	/**
	 * Adds Settings link to the plugin action links.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function filter_plugin_actions( $links ) {
		// translators: Settings link text.
		array_unshift( $links, sprintf( '<a href="%1$s">%2$s</a>', esc_url( admin_url( 'widgets.php' ) ), esc_html__( 'Settings', 'categories-page' ) ) );
		return $links;
	}

	/**
	 * Enqueues admin pointers when active.
	 */
	public function admin_pointers_header() {
		if ( ! $this->admin_pointers_check() ) {
			return;
		}

		wp_enqueue_script( 'wp-pointer' );
		wp_enqueue_style( 'wp-pointer' );

		$admin_pointers = $this->admin_pointers();
		$inline_js      = '(function($){';
		foreach ( $admin_pointers as $pointer => $array ) {
			if ( ! empty( $array['active'] ) ) {
				$inline_js .= sprintf(
					'$(%1$s).pointer({content:%2$s,position:{edge:%3$s,align:%4$s},close:function(){$.post(ajaxurl,{pointer:%5$s,action:"dismiss-wp-pointer"});}}).pointer("open");',
					wp_json_encode( $array['anchor_id'] ),
					wp_json_encode( wp_kses_post( $array['content'] ) ),
					wp_json_encode( $array['edge'] ),
					wp_json_encode( $array['align'] ),
					wp_json_encode( $pointer )
				);
			}
		}
		$inline_js .= '})(jQuery);';

		wp_add_inline_script( 'wp-pointer', $inline_js );
	}

	/**
	 * Checks whether any admin pointers are active.
	 *
	 * @return bool
	 */
	private function admin_pointers_check() {
		$admin_pointers = $this->admin_pointers();
		foreach ( $admin_pointers as $array ) {
			if ( ! empty( $array['active'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Returns admin pointer definitions.
	 *
	 * @return array
	 */
	private function admin_pointers() {
		$result    = array();
		$dismissed = explode( ',', (string) get_user_meta( get_current_user_id(), 'dismissed_wp_pointers', true ) );
		$version   = '1_0';
		$prefix    = 'tags_page_admin_pointers' . $version . '_';

		if ( get_option( 'tags_page_display_options_moved' ) ) {
			$new_pointer_content  = '<h3>' . esc_html__( 'Tags Page settings moved', 'categories-page' ) . '</h3>';
			$new_pointer_content .= '<p>' . esc_html__( 'Tags Page settings are moved directly into Tag Cloud widget options, please check Appearance -> Widgets. There is also new option for link caption.', 'categories-page' ) . '</p>';

			$result[ $prefix . 'options_moved' ] = array(
				'content'   => $new_pointer_content,
				'anchor_id' => '#menu-appearance',
				'edge'      => 'left',
				'align'     => 'left',
				'active'    => ( ! in_array( $prefix . 'options_moved', $dismissed, true ) ),
			);
		}

		return $result;
	}

	/**
	 * Generates a virtual All-Tags page if requested and no real page exists.
	 *
	 * @param WP $wp Current WordPress environment instance.
	 */
	public function parse_request( $wp ) {
		$page = '';
		if ( ! empty( $wp->query_vars['pagename'] ) ) {
			$page = (string) $wp->query_vars['pagename'];
		} elseif ( ! empty( $wp->query_vars['category_name'] ) ) {
			$page = (string) $wp->query_vars['category_name'];
		}

		if ( '' === $page ) {
			return;
		}

		$home = get_option( 'home' );
		if ( false === $home ) {
			return;
		}

		$tags_page_url           = '';
		$url_check               = false;
		$widget_tag_cloud_option = get_option( 'widget_tag_cloud', '' );

		if ( is_array( $widget_tag_cloud_option ) ) {
			foreach ( $widget_tag_cloud_option as $tag_cloud ) {
				if ( is_array( $tag_cloud ) && isset( $tag_cloud['taxonomy'] ) && 'post_tag' === $tag_cloud['taxonomy'] && ! empty( $tag_cloud['tags_page_url'] ) ) {
					$candidate = (string) $tag_cloud['tags_page_url'];
					if ( 0 === strpos( $candidate, $home ) ) {
						$candidate = substr( $candidate, strlen( $home ) );
					}
					$candidate = trim( $candidate, '/' );
					if ( '' !== $candidate && preg_match( '#^' . preg_quote( $candidate, '#' ) . '$#', $page ) ) {
						$tags_page_url = $candidate;
						$url_check     = true;
						break;
					}
				}
			}
		}

		if ( ! $url_check ) {
			return;
		}

		$existing = get_posts(
			array(
				'name'           => $tags_page_url,
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $existing ) ) {
			return;
		}

		add_action( 'template_redirect', array( $this, 'virtual_page_template' ) );
		add_filter( 'the_posts', array( $this, 'virtual_page_content' ) );
		remove_filter( 'the_content', 'wpautop' );
	}

	/**
	 * Injects a virtual page post object for the All-Tags route.
	 *
	 * @param array $posts Current posts array.
	 * @return array
	 */
	public function virtual_page_content( $posts ) {
		global $wp, $wp_query;

		$p                        = new stdClass();
		$p->ID                    = -1;
		$p->post_author           = 1;
		$p->post_date             = current_time( 'mysql' );
		$p->post_date_gmt         = current_time( 'mysql', true );
		$p->post_content          = '[get_categories]';
		$p->post_title            = __( 'All Tags', 'categories-page' );
		$p->post_excerpt          = '';
		$p->post_status           = 'publish';
		$p->ping_status           = 'closed';
		$p->post_password         = '';
		$p->post_name             = __( 'all-categories', 'categories-page' );
		$p->to_ping               = '';
		$p->pinged                = '';
		$p->modified              = $p->post_date;
		$p->modified_gmt          = $p->post_date_gmt;
		$p->post_content_filtered = '';
		$p->post_parent           = 0;
		$p->guid                  = home_url( '/' . $p->post_name );
		$p->menu_order            = 0;
		$p->post_type             = 'page';
		$p->post_mime_type        = '';
		$p->comment_status        = 'closed';
		$p->comment_count         = 0;
		$p->filter                = 'raw';
		$p->ancestors             = array();

		$wp_query->is_page     = true;
		$wp_query->is_singular = true;
		$wp_query->is_home     = false;
		$wp_query->is_archive  = false;
		$wp_query->is_category = false;
		unset( $wp_query->query['error'] );
		$wp->query                     = array();
		$wp_query->query_vars['error'] = '';
		$wp_query->is_404              = false;

		$wp_query->current_post      = $p->ID;
		$wp_query->found_posts       = 1;
		$wp_query->post_count        = 1;
		$wp_query->comment_count     = 0;
		$wp_query->current_comment   = null;
		$wp_query->post              = $p;
		$wp_query->posts             = array( $p );
		$wp_query->queried_object    = $p;
		$wp_query->queried_object_id = $p->ID;

		return array( $p );
	}

	/**
	 * Renders the virtual page template.
	 */
	public function virtual_page_template() {
		get_template_part( 'page', 'categories-page' );
		exit;
	}
}

$wp_CategoriesPage = new CategoriesPage();
