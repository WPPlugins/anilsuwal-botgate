<?php
/**
 * llms.txt generator.
 *
 * @package BotGate
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds, caches and serves /llms.txt.
 */
class BotGate_Llms {

	const QUERY_VAR   = 'botgate_llms';
	const REWRITE     = '^llms\.txt$';
	const CACHE_KEY   = 'botgate_llms_cache';
	const CACHE_TTL   = DAY_IN_SECONDS;
	const MAX_PER_CAT = 50;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rule' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 99 );
		add_filter( 'query_vars', array( __CLASS__, 'add_query_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 1 );

		// Regenerate when content changes.
		add_action( 'save_post', array( __CLASS__, 'flush_cache_for_post' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'trashed_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'flush_cache' ) );
		add_action( 'edited_term', array( __CLASS__, 'flush_cache' ) );
		add_action( 'delete_term', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_blogname', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_blogdescription', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_permalink_structure', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_' . BotGate::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Adds the /llms.txt rewrite rule.
	 */
	public static function add_rewrite_rule() {
		add_rewrite_rule( self::REWRITE, 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Removes the rewrite rule from the current request, before a flush on deactivation.
	 */
	public static function remove_rewrite_rule() {
		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite && isset( $wp_rewrite->extra_rules_top[ self::REWRITE ] ) ) {
			unset( $wp_rewrite->extra_rules_top[ self::REWRITE ] );
		}
	}

	/**
	 * Flushes rewrite rules once if ours is missing (plugin updates, network activation).
	 */
	public static function maybe_flush_rewrite_rules() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return;
		}
		$rules = get_option( 'rewrite_rules' );
		if ( is_array( $rules ) && ! isset( $rules[ self::REWRITE ] ) ) {
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Registers the query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function add_query_var( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Public URL of llms.txt.
	 *
	 * @return string
	 */
	public static function get_url() {
		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			return add_query_arg( self::QUERY_VAR, '1', home_url( '/' ) );
		}
		return home_url( '/llms.txt' );
	}

	/**
	 * Outputs llms.txt.
	 */
	public static function serve() {
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );

		// Plain text built from sanitized settings and published content; HTML escaping would corrupt the Markdown.
		echo self::get_content(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Cached llms.txt content.
	 *
	 * @return string
	 */
	public static function get_content() {
		$content = get_transient( self::CACHE_KEY );
		if ( false === $content ) {
			$settings = BotGate::get_settings();
			$content  = self::build( $settings['llms'] );
			set_transient( self::CACHE_KEY, $content, self::CACHE_TTL );
		}
		return (string) $content;
	}

	/**
	 * Clears the cache.
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Clears the cache on post save, skipping revisions and autosaves.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function flush_cache_for_post( $post_id ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		self::flush_cache();
	}

	/**
	 * Builds the llms.txt Markdown.
	 *
	 * Only published, public, non password-protected content is ever included.
	 *
	 * @param array $llms llms settings: site_name, description, pages, categories, posts_per_category.
	 * @return string
	 */
	public static function build( array $llms ) {
		// The file is public, so its headings use the site language, not the previewing admin's.
		$switched = switch_to_locale( get_locale() );
		$labels   = array(
			'pages'    => __( 'Pages', 'anilsuwal-botgate' ),
			'no_title' => __( '(no title)', 'anilsuwal-botgate' ),
		);
		if ( $switched ) {
			restore_previous_locale();
		}

		$site_name = isset( $llms['site_name'] ) ? trim( (string) $llms['site_name'] ) : '';
		if ( '' === $site_name ) {
			$site_name = (string) get_bloginfo( 'name' );
		}
		$description = isset( $llms['description'] ) ? trim( (string) $llms['description'] ) : '';
		if ( '' === $description ) {
			$description = (string) get_bloginfo( 'description' );
		}

		$out   = array();
		$out[] = '# ' . self::clean_line( $site_name );
		$out[] = '';

		$description = self::clean_line( $description );
		if ( '' !== $description ) {
			$out[] = '> ' . $description;
			$out[] = '';
		}

		$page_ids = isset( $llms['pages'] ) ? array_filter( array_map( 'absint', (array) $llms['pages'] ) ) : array();
		if ( $page_ids ) {
			$pages = get_posts(
				array(
					'post_type'        => 'page',
					'post_status'      => 'publish',
					'has_password'     => false,
					'include'          => $page_ids,
					'orderby'          => 'menu_order title',
					'order'            => 'ASC',
					'numberposts'      => count( $page_ids ),
					'suppress_filters' => false,
				)
			);
			$lines = self::link_lines( $pages, $labels['no_title'] );
			if ( $lines ) {
				$out[] = '## ' . $labels['pages'];
				$out[] = '';
				$out   = array_merge( $out, $lines );
				$out[] = '';
			}
		}

		$per_cat = isset( $llms['posts_per_category'] ) ? absint( $llms['posts_per_category'] ) : 10;
		$per_cat = max( 1, min( self::MAX_PER_CAT, $per_cat ) );

		$cat_ids = isset( $llms['categories'] ) ? array_filter( array_map( 'absint', (array) $llms['categories'] ) ) : array();
		foreach ( $cat_ids as $cat_id ) {
			$term = get_term( $cat_id, 'category' );
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$posts = get_posts(
				array(
					'post_type'        => 'post',
					'post_status'      => 'publish',
					'has_password'     => false,
					'cat'              => $cat_id,
					'numberposts'      => $per_cat,
					'orderby'          => 'date',
					'order'            => 'DESC',
					'suppress_filters' => false,
				)
			);
			$lines = self::link_lines( $posts, $labels['no_title'] );
			if ( ! $lines ) {
				continue;
			}
			$out[] = '## ' . self::clean_line( $term->name );
			$out[] = '';
			$out   = array_merge( $out, $lines );
			$out[] = '';
		}

		$content = rtrim( implode( "\n", $out ) ) . "\n";

		/**
		 * Filters the generated llms.txt content.
		 *
		 * @param string $content Markdown.
		 * @param array  $llms    llms settings used.
		 */
		return (string) apply_filters( 'botgate_llms_content', $content, $llms );
	}

	/**
	 * Markdown list lines for posts, re-checking the privacy rules on each one.
	 *
	 * @param WP_Post[] $posts    Posts.
	 * @param string    $no_title Fallback title.
	 * @return string[]
	 */
	private static function link_lines( $posts, $no_title ) {
		$lines = array();
		foreach ( (array) $posts as $post ) {
			if ( ! self::is_public( $post ) ) {
				continue;
			}
			$title = self::clean_line( get_the_title( $post ) );
			if ( '' === $title ) {
				$title = $no_title;
			}
			$url  = esc_url_raw( get_permalink( $post ) );
			$line = '- [' . self::escape_link_text( $title ) . '](' . str_replace( array( '(', ')' ), array( '%28', '%29' ), $url ) . ')';

			$excerpt = self::clean_line( $post->post_excerpt );
			if ( '' !== $excerpt ) {
				$line .= ': ' . $excerpt;
			}
			$lines[] = $line;
		}
		return $lines;
	}

	/**
	 * Privacy safeguard: published, public, no password.
	 *
	 * @param mixed $post Post.
	 * @return bool
	 */
	public static function is_public( $post ) {
		return $post instanceof WP_Post
			&& 'publish' === $post->post_status
			&& '' === (string) $post->post_password
			&& is_post_publicly_viewable( $post );
	}

	/**
	 * Single line of plain text: no tags, no entities, no line breaks.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function clean_line( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Escapes brackets in Markdown link text.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function escape_link_text( $text ) {
		return str_replace( array( '\\', '[', ']' ), array( '\\\\', '\\[', '\\]' ), $text );
	}

	/**
	 * Handles the admin AJAX preview.
	 */
	public static function ajax_preview() {
		check_ajax_referer( 'botgate_llms_preview', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'anilsuwal-botgate' ) ), 403 );
		}

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
		$llms = array(
			'site_name'          => isset( $_POST['site_name'] ) ? sanitize_text_field( wp_unslash( $_POST['site_name'] ) ) : '',
			'description'        => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
			'pages'              => isset( $_POST['pages'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['pages'] ) ) : array(),
			'categories'         => isset( $_POST['categories'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['categories'] ) ) : array(),
			'posts_per_category' => isset( $_POST['posts_per_category'] ) ? absint( $_POST['posts_per_category'] ) : 10,
		);
		// phpcs:enable

		wp_send_json_success( array( 'content' => self::build( $llms ) ) );
	}
}
