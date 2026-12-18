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

	const QUERY_VAR      = 'botgate_llms';
	const LANG_VAR       = 'botgate_llms_lang';
	const REWRITE        = '^llms\.txt$';
	const REWRITE_LANG   = '^([a-z]{2,3}(?:-[a-z0-9]{2,8})?)/llms\.txt$';
	const CACHE_KEY      = 'botgate_llms_cache';
	const CACHE_TTL      = DAY_IN_SECONDS;
	const MAX_PER_CAT    = 50;
	const MAX_LINKS      = 50;
	const MAX_EXCLUDE    = 200;
	const MAX_TITLE      = 100;
	const SECTION_FORMAT = '/^(?:pages|archives|category-[0-9]+|type-[a-z0-9_-]+)$/';

	/**
	 * SEO plugin fields that hold a meta description, checked in order:
	 * Yoast SEO, Rank Math, All in One SEO, SEOPress.
	 */
	const SEO_DESCRIPTION_KEYS = array( '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' );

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
		add_rewrite_rule( self::REWRITE_LANG, 'index.php?' . self::QUERY_VAR . '=1&' . self::LANG_VAR . '=$matches[1]', 'top' );
	}

	/**
	 * Removes the rewrite rule from the current request, before a flush on deactivation.
	 */
	public static function remove_rewrite_rule() {
		global $wp_rewrite;
		if ( $wp_rewrite instanceof WP_Rewrite ) {
			unset( $wp_rewrite->extra_rules_top[ self::REWRITE ], $wp_rewrite->extra_rules_top[ self::REWRITE_LANG ] );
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
		if ( is_array( $rules ) && ( ! isset( $rules[ self::REWRITE ] ) || ! isset( $rules[ self::REWRITE_LANG ] ) ) ) {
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
		$vars[] = self::LANG_VAR;
		return $vars;
	}

	/**
	 * Public URL of llms.txt.
	 *
	 * @param string $lang Language code for a language's own file, or '' for /llms.txt.
	 * @return string
	 */
	public static function get_url( $lang = '' ) {
		$plain = '' === (string) get_option( 'permalink_structure' );
		if ( '' === $lang ) {
			return $plain ? add_query_arg( self::QUERY_VAR, '1', home_url( '/' ) ) : home_url( '/llms.txt' );
		}

		// The raw option: multilingual plugins add the current language to home_url().
		$home = untrailingslashit( (string) get_option( 'home' ) );
		if ( $plain ) {
			return add_query_arg(
				array(
					self::QUERY_VAR => '1',
					self::LANG_VAR  => $lang,
				),
				$home . '/'
			);
		}
		return $home . '/' . $lang . '/llms.txt';
	}

	/**
	 * Languages that get their own llms.txt: none unless the setting is on and
	 * Polylang or WPML is active.
	 *
	 * @param array|null $llms llms settings, or null to load them.
	 * @return array Code => [ 'name', 'locale' ], the default language first.
	 */
	public static function get_languages( $llms = null ) {
		if ( null === $llms ) {
			$settings = BotGate::get_settings();
			$llms     = $settings['llms'];
		}
		return empty( $llms['languages'] ) ? array() : BotGate_Multilingual::get_languages();
	}

	/**
	 * Outputs llms.txt, or a 404 for a language without its own file.
	 */
	public static function serve() {
		if ( ! get_query_var( self::QUERY_VAR ) ) {
			return;
		}

		$lang = sanitize_key( (string) get_query_var( self::LANG_VAR ) );
		if ( '' !== $lang && ! isset( self::get_languages()[ $lang ] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		$cached = self::get_cached( $lang );
		BotGate::serve_file( $cached['content'], 'text/plain; charset=utf-8', $cached['modified'] );
	}

	/**
	 * Cached llms.txt content.
	 *
	 * @param string $lang Language code, or '' for /llms.txt.
	 * @return string
	 */
	public static function get_content( $lang = '' ) {
		$cached = self::get_cached( $lang );
		return $cached['content'];
	}

	/**
	 * Cached llms.txt and when it was built.
	 *
	 * @param string $lang Language code, or '' for /llms.txt.
	 * @return array [ 'content' => string, 'modified' => int ].
	 */
	public static function get_cached( $lang = '' ) {
		$key    = '' === $lang ? self::CACHE_KEY : self::CACHE_KEY . '_' . $lang;
		$cached = get_transient( $key );

		if ( is_string( $cached ) ) {
			// Cached by version 1.0.2, without a date.
			$cached = array(
				'content'  => $cached,
				'modified' => 0,
			);
		}
		if ( ! is_array( $cached ) || ! isset( $cached['content'] ) ) {
			$settings = BotGate::get_settings();
			$cached   = array(
				'content'  => self::build( $settings['llms'], $lang ),
				'modified' => time(),
			);
			set_transient( $key, $cached, self::CACHE_TTL );
		}

		return array(
			'content'  => (string) $cached['content'],
			'modified' => isset( $cached['modified'] ) ? (int) $cached['modified'] : 0,
		);
	}

	/**
	 * Clears the cache, including each language's file.
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
		foreach ( array_keys( BotGate_Multilingual::get_languages() ) as $lang ) {
			delete_transient( self::CACHE_KEY . '_' . $lang );
		}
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
	 * @param array  $llms llms settings: site_name, description, pages, categories, post_types,
	 *                     links, exclude, sections, category_archives, languages, posts_per_category.
	 * @param string $lang Language code for a language's own file, or '' for /llms.txt.
	 * @return string
	 */
	public static function build( array $llms, $lang = '' ) {
		list( $lang, $languages, $is_root ) = self::resolve_language( $llms, $lang );

		// The file is public, so its headings use the site's (or the file's) language, not the previewing admin's.
		$switched = switch_to_locale( '' === $lang ? get_locale() : BotGate_Multilingual::get_locale( $lang ) );
		$labels   = array(
			'pages'      => __( 'Pages', 'anilsuwal-botgate' ),
			'categories' => __( 'Categories', 'anilsuwal-botgate' ),
			'languages'  => __( 'Other languages', 'anilsuwal-botgate' ),
			'no_title'   => __( '(no title)', 'anilsuwal-botgate' ),
		);
		if ( $switched ) {
			restore_previous_locale();
		}

		if ( '' !== $lang ) {
			BotGate_Multilingual::switch_to( $lang );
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

		$exclude  = self::sanitize_exclude( isset( $llms['exclude'] ) ? $llms['exclude'] : array() );
		$sections = array();
		foreach ( self::query_sections( $llms, $lang ) as $key => $section ) {
			if ( 'archives' === $key ) {
				$lines = array();
				foreach ( $section['terms'] as $term ) {
					$link = get_term_link( $term );
					if ( is_string( $link ) && '' !== $link ) {
						$lines[] = self::link_line( self::clean_line( $term->name ), esc_url_raw( $link ), self::clean_line( isset( $term->description ) ? $term->description : '' ) );
					}
				}
				$sections[ $key ] = array(
					'title' => $labels['categories'],
					'lines' => $lines,
				);
				continue;
			}
			$sections[ $key ] = array(
				'title' => 'pages' === $key ? $labels['pages'] : $section['title'],
				'lines' => self::link_lines( $section['posts'], $labels['no_title'], $exclude ),
			);
		}

		foreach ( self::order_sections( $sections, isset( $llms['sections'] ) ? $llms['sections'] : array() ) as $section ) {
			$out[] = '## ' . $section['title'];
			$out[] = '';
			$out   = array_merge( $out, $section['lines'] );
			$out[] = '';
		}

		if ( $is_root && count( $languages ) > 1 ) {
			$out[] = '## ' . $labels['languages'];
			$out[] = '';
			foreach ( array_slice( $languages, 1, null, true ) as $code => $language ) {
				$out[] = self::link_line( self::clean_line( $language['name'] ), self::get_url( $code ), '' );
			}
			$out[] = '';
		}

		$links = self::sanitize_links( isset( $llms['links'] ) ? $llms['links'] : array() );
		if ( $links ) {
			// "Optional" has a meaning in the llms.txt spec (links a tool may skip), so it is never translated.
			$out[] = '## Optional';
			$out[] = '';
			foreach ( $links as $link ) {
				$out[] = self::link_line( $link['title'], $link['url'], $link['description'] );
			}
			$out[] = '';
		}

		if ( '' !== $lang ) {
			BotGate_Multilingual::restore();
		}

		$content = rtrim( implode( "\n", $out ) ) . "\n";

		/**
		 * Filters the generated llms.txt content.
		 *
		 * @param string $content Markdown.
		 * @param array  $llms    llms settings used.
		 * @param string $lang    Language code of the file, or '' without a multilingual plugin.
		 */
		return (string) apply_filters( 'botgate_llms_content', $content, $llms, $lang );
	}

	/**
	 * The posts llms.txt lists, in its section order and each one once: only
	 * published, public content, minus the leave-out list and anything the
	 * 'botgate_llms_include_post' filter refuses. The Pro add-on builds
	 * llms-full.txt from it, so both files always list the same content.
	 *
	 * @param array  $llms llms settings, as for build().
	 * @param string $lang Language code for a language's own file, or '' for /llms.txt.
	 * @return WP_Post[]
	 */
	public static function get_listed_posts( array $llms, $lang = '' ) {
		list( $lang ) = self::resolve_language( $llms, $lang );
		if ( '' !== $lang ) {
			BotGate_Multilingual::switch_to( $lang );
		}

		$exclude  = self::sanitize_exclude( isset( $llms['exclude'] ) ? $llms['exclude'] : array() );
		$sections = array();
		foreach ( self::query_sections( $llms, $lang ) as $key => $section ) {
			if ( ! isset( $section['posts'] ) ) {
				continue;
			}
			$listed = array();
			foreach ( (array) $section['posts'] as $post ) {
				if ( self::is_listed( $post, $exclude ) ) {
					$listed[] = $post;
				}
			}
			// order_sections() only needs a non-empty 'lines' list to keep a section.
			$sections[ $key ] = array(
				'title' => '',
				'lines' => $listed,
			);
		}

		if ( '' !== $lang ) {
			BotGate_Multilingual::restore();
		}

		$posts = array();
		foreach ( self::order_sections( $sections, isset( $llms['sections'] ) ? $llms['sections'] : array() ) as $section ) {
			foreach ( $section['lines'] as $post ) {
				if ( ! isset( $posts[ $post->ID ] ) ) {
					$posts[ $post->ID ] = $post;
				}
			}
		}
		return array_values( $posts );
	}

	/**
	 * Which language a file is built in.
	 *
	 * @param array  $llms llms settings.
	 * @param string $lang Requested language code, or '' for /llms.txt.
	 * @return array [ language code or '', languages with their own file, whether this is /llms.txt ].
	 */
	private static function resolve_language( array $llms, $lang ) {
		$languages = self::get_languages( $llms );
		$is_root   = '' === $lang;
		if ( $languages ) {
			if ( $is_root ) {
				$lang = (string) key( $languages );
			} elseif ( ! isset( $languages[ $lang ] ) ) {
				$languages = array();
				$lang      = '';
			}
		} else {
			$lang = '';
		}
		return array( $lang, $languages, $is_root );
	}

	/**
	 * Queries what each section of llms.txt can list, before the privacy rules,
	 * the leave-out list and the 'botgate_llms_include_post' filter. Call it
	 * with the file's language already switched on.
	 *
	 * @param array  $llms llms settings.
	 * @param string $lang Language code, or ''.
	 * @return array Section key => [ 'title' => string, 'posts' => WP_Post[] ], in default order;
	 *               'archives' => [ 'terms' => WP_Term[] ] when category archives are listed.
	 */
	private static function query_sections( array $llms, $lang ) {
		$query    = '' === $lang ? array() : BotGate_Multilingual::query_args( $lang );
		$sections = array();

		$page_ids = isset( $llms['pages'] ) ? array_filter( array_map( 'absint', (array) $llms['pages'] ) ) : array();
		if ( '' !== $lang ) {
			$page_ids = array_filter(
				array_map(
					function ( $id ) use ( $lang ) {
						return BotGate_Multilingual::translate( $id, 'page', $lang );
					},
					$page_ids
				)
			);
		}
		if ( $page_ids ) {
			$sections['pages'] = array(
				'title' => '',
				'posts' => get_posts(
					$query + array(
						'post_type'        => 'page',
						'post_status'      => 'publish',
						'has_password'     => false,
						'include'          => $page_ids,
						'orderby'          => 'menu_order title',
						'order'            => 'ASC',
						'numberposts'      => count( $page_ids ),
						'suppress_filters' => false,
					)
				),
			);
		}

		$per_cat = isset( $llms['posts_per_category'] ) ? absint( $llms['posts_per_category'] ) : 10;
		$per_cat = max( 1, min( self::MAX_PER_CAT, $per_cat ) );

		$cat_ids  = isset( $llms['categories'] ) ? array_filter( array_map( 'absint', (array) $llms['categories'] ) ) : array();
		$archives = array();
		foreach ( $cat_ids as $cat_id ) {
			$term = get_term( '' === $lang ? $cat_id : BotGate_Multilingual::translate( $cat_id, 'category', $lang, true ), 'category' );
			if ( ! $term instanceof WP_Term ) {
				continue;
			}
			$sections[ 'category-' . $cat_id ] = array(
				'title' => self::clean_line( $term->name ),
				'posts' => get_posts(
					$query + array(
						'post_type'        => 'post',
						'post_status'      => 'publish',
						'has_password'     => false,
						'cat'              => $term->term_id,
						'numberposts'      => $per_cat,
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => false,
					)
				),
			);
			if ( ! empty( $llms['category_archives'] ) ) {
				$archives[] = $term;
			}
		}
		if ( $archives ) {
			$sections['archives'] = array( 'terms' => $archives );
		}

		$types     = self::get_post_types();
		$type_keys = isset( $llms['post_types'] ) ? array_map( 'sanitize_key', (array) $llms['post_types'] ) : array();
		foreach ( array_unique( $type_keys ) as $type ) {
			if ( ! isset( $types[ $type ] ) ) {
				continue;
			}
			$sections[ 'type-' . $type ] = array(
				'title' => self::clean_line( $types[ $type ]->labels->name ),
				'posts' => get_posts(
					$query + array(
						'post_type'        => $type,
						'post_status'      => 'publish',
						'has_password'     => false,
						'numberposts'      => $per_cat,
						'orderby'          => 'date',
						'order'            => 'DESC',
						'suppress_filters' => false,
					)
				),
			);
		}

		return $sections;
	}

	/**
	 * Default heading of every section llms.txt can have, in the site language.
	 *
	 * @return array Section key => heading, in default order.
	 */
	public static function get_section_titles() {
		$switched = switch_to_locale( get_locale() );
		$titles   = array( 'pages' => __( 'Pages', 'anilsuwal-botgate' ) );
		foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
			$titles[ 'category-' . $term->term_id ] = self::clean_line( $term->name );
		}
		$titles['archives'] = __( 'Categories', 'anilsuwal-botgate' );
		foreach ( self::get_post_types() as $type => $object ) {
			$titles[ 'type-' . $type ] = self::clean_line( $object->labels->name );
		}
		if ( $switched ) {
			restore_previous_locale();
		}
		return $titles;
	}

	/**
	 * Puts sections in the saved order, with their custom headings. Sections
	 * that are not in the saved order follow in their default order.
	 *
	 * @param array $sections Key => [ 'title' => string, 'lines' => string[] ], in default order.
	 * @param mixed $saved    Saved order from sanitize_sections().
	 * @return array List of [ 'title' => string, 'lines' => string[] ], empty sections left out.
	 */
	public static function order_sections( array $sections, $saved ) {
		$titles = array();
		foreach ( self::sanitize_sections( $saved ) as $item ) {
			if ( isset( $sections[ $item['key'] ] ) ) {
				$titles[ $item['key'] ] = $item['title'];
			}
		}
		foreach ( array_keys( $sections ) as $key ) {
			if ( ! isset( $titles[ $key ] ) ) {
				$titles[ $key ] = '';
			}
		}

		$ordered = array();
		foreach ( $titles as $key => $title ) {
			if ( $sections[ $key ]['lines'] ) {
				$ordered[] = array(
					'title' => '' === $title ? $sections[ $key ]['title'] : $title,
					'lines' => $sections[ $key ]['lines'],
				);
			}
		}
		return $ordered;
	}

	/**
	 * Cleans the section order: known keys, each once, with an optional custom heading.
	 *
	 * @param mixed $raw List of [ 'key' => string, 'title' => string ].
	 * @return array
	 */
	public static function sanitize_sections( $raw ) {
		$out  = array();
		$seen = array();
		foreach ( (array) $raw as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['key'] ) || ! preg_match( self::SECTION_FORMAT, (string) $item['key'] ) || isset( $seen[ $item['key'] ] ) ) {
				continue;
			}
			$title = isset( $item['title'] ) ? self::clean_line( $item['title'] ) : '';
			if ( function_exists( 'mb_substr' ) ) {
				$title = mb_substr( $title, 0, self::MAX_TITLE );
			}
			// "Optional" is reserved by the llms.txt spec for the links a tool may skip.
			if ( 'optional' === strtolower( $title ) ) {
				$title = '';
			}
			$seen[ $item['key'] ] = true;
			$out[]                = array(
				'key'   => (string) $item['key'],
				'title' => $title,
			);
		}
		return $out;
	}

	/**
	 * Cleans the exclude list. Accepts post IDs, or the textarea format: one
	 * URL or ID per line. URLs that are not on this site are dropped.
	 *
	 * @param string|array $raw IDs or text.
	 * @return int[]
	 */
	public static function sanitize_exclude( $raw ) {
		$items = is_array( $raw ) ? $raw : preg_split( '/\R/', (string) $raw );
		$ids   = array();
		foreach ( $items as $item ) {
			$item = trim( (string) $item );
			if ( '' === $item ) {
				continue;
			}
			$id = ctype_digit( $item ) ? absint( $item ) : url_to_postid( esc_url_raw( $item ) );
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
			if ( count( $ids ) >= self::MAX_EXCLUDE ) {
				break;
			}
		}
		return $ids;
	}

	/**
	 * The exclude list in the textarea format: one URL per line, or the ID when there is no URL.
	 *
	 * @param int[] $ids Post IDs.
	 * @return string
	 */
	public static function exclude_to_text( array $ids ) {
		$lines = array();
		foreach ( self::sanitize_exclude( $ids ) as $id ) {
			$url     = get_permalink( $id );
			$lines[] = $url ? $url : (string) $id;
		}
		return implode( "\n", $lines );
	}

	/**
	 * Markdown list lines for posts, re-checking the privacy rules on each one.
	 *
	 * @param WP_Post[] $posts    Posts.
	 * @param string    $no_title Fallback title.
	 * @param int[]     $exclude  IDs to leave out.
	 * @return string[]
	 */
	private static function link_lines( $posts, $no_title, array $exclude = array() ) {
		$lines = array();
		foreach ( (array) $posts as $post ) {
			if ( ! self::is_listed( $post, $exclude ) ) {
				continue;
			}
			$title = self::clean_line( get_the_title( $post ) );
			if ( '' === $title ) {
				$title = $no_title;
			}
			$lines[] = self::link_line( $title, esc_url_raw( get_permalink( $post ) ), self::get_description( $post ) );
		}
		return $lines;
	}

	/**
	 * Whether llms.txt may list a post: public, not on the leave-out list, and
	 * not refused by the 'botgate_llms_include_post' filter.
	 *
	 * @param WP_Post $post    Post.
	 * @param int[]   $exclude IDs to leave out.
	 * @return bool
	 */
	private static function is_listed( $post, array $exclude ) {
		if ( ! self::is_public( $post ) || in_array( (int) $post->ID, $exclude, true ) ) {
			return false;
		}

		/**
		 * Filters whether a published, public post is listed in llms.txt (and in
		 * the Pro add-on's llms-full.txt). The privacy rules and the leave-out
		 * list are applied first and cannot be overridden. The Pro add-on uses it
		 * to leave out pages that block AI bots.
		 *
		 * @param bool    $include Whether to list the post.
		 * @param WP_Post $post    Post.
		 */
		return (bool) apply_filters( 'botgate_llms_include_post', true, $post );
	}

	/**
	 * One Markdown list line: "- [Title](url): description".
	 *
	 * @param string $title       Plain text title.
	 * @param string $url         URL.
	 * @param string $description Plain text, or ''.
	 * @return string
	 */
	private static function link_line( $title, $url, $description ) {
		$line = '- [' . self::escape_link_text( $title ) . '](' . str_replace( array( '(', ')' ), array( '%28', '%29' ), $url ) . ')';
		if ( '' !== $description ) {
			$line .= ': ' . $description;
		}
		return $line;
	}

	/**
	 * Short description of a post: the SEO plugin's meta description, else the excerpt.
	 *
	 * @param WP_Post $post Post.
	 * @return string Single line of plain text.
	 */
	private static function get_description( $post ) {
		$description = '';
		foreach ( self::SEO_DESCRIPTION_KEYS as $key ) {
			$value = trim( (string) get_post_meta( $post->ID, $key, true ) );
			// Templates such as %%title%%, %excerpt% or #post_title only make sense once the SEO plugin expands them.
			if ( '' !== $value && ! preg_match( '/%%?[a-z0-9_]+%%?|#[a-z]+_[a-z_]+/i', $value ) ) {
				$description = $value;
				break;
			}
		}
		if ( '' === $description ) {
			$description = (string) $post->post_excerpt;
		}

		/**
		 * Filters the description shown after a link in llms.txt.
		 *
		 * @param string  $description Plain text.
		 * @param WP_Post $post        Post.
		 */
		return self::clean_line( (string) apply_filters( 'botgate_llms_item_description', self::clean_line( $description ), $post ) );
	}

	/**
	 * Public post types that can be listed, besides posts and pages.
	 *
	 * @return WP_Post_Type[] Keyed by post type.
	 */
	public static function get_post_types() {
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $types['post'], $types['page'], $types['attachment'] );
		return $types;
	}

	/**
	 * Cleans extra links. Accepts the textarea format, one link per line as
	 * "Title | URL | description", or a list of [ 'title', 'url', 'description' ].
	 *
	 * @param string|array $raw Links.
	 * @return array List of [ 'title' => string, 'url' => string, 'description' => string ].
	 */
	public static function sanitize_links( $raw ) {
		if ( ! is_array( $raw ) ) {
			$raw = array_map(
				function ( $line ) {
					$parts = array_map( 'trim', explode( '|', $line, 3 ) );
					return 1 === count( $parts )
						? array( 'url' => $parts[0] )
						: array(
							'title'       => $parts[0],
							'url'         => $parts[1],
							'description' => isset( $parts[2] ) ? $parts[2] : '',
						);
				},
				preg_split( '/\R/', (string) $raw )
			);
		}

		$links = array();
		foreach ( $raw as $link ) {
			if ( ! is_array( $link ) || ! isset( $link['url'] ) ) {
				continue;
			}
			$url = trim( (string) $link['url'] );
			if ( ! preg_match( '#^https?://#i', $url ) ) {
				continue;
			}
			$url   = esc_url_raw( $url, array( 'http', 'https' ) );
			$title = isset( $link['title'] ) ? self::clean_line( $link['title'] ) : '';
			if ( '' === $url ) {
				continue;
			}
			$links[] = array(
				'title'       => '' === $title ? $url : $title,
				'url'         => $url,
				'description' => isset( $link['description'] ) ? self::clean_line( $link['description'] ) : '',
			);
			if ( count( $links ) >= self::MAX_LINKS ) {
				break;
			}
		}
		return $links;
	}

	/**
	 * Extra links in the textarea format.
	 *
	 * @param array $links Links from sanitize_links().
	 * @return string
	 */
	public static function links_to_text( array $links ) {
		$lines = array();
		foreach ( self::sanitize_links( $links ) as $link ) {
			$lines[] = rtrim( $link['title'] . ' | ' . $link['url'] . ' | ' . $link['description'], ' |' );
		}
		return implode( "\n", $lines );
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
			'post_types'         => isset( $_POST['post_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['post_types'] ) ) : array(),
			'links'              => isset( $_POST['links'] ) ? self::sanitize_links( (string) wp_unslash( $_POST['links'] ) ) : array(),
			'exclude'            => isset( $_POST['exclude'] ) ? self::sanitize_exclude( (string) wp_unslash( $_POST['exclude'] ) ) : array(),
			'sections'           => isset( $_POST['sections'] ) ? self::sanitize_sections( (array) wp_unslash( $_POST['sections'] ) ) : array(),
			'category_archives'  => ! empty( $_POST['category_archives'] ),
			'languages'          => ! empty( $_POST['languages'] ),
			'posts_per_category' => isset( $_POST['posts_per_category'] ) ? absint( $_POST['posts_per_category'] ) : 10,
		);
		// phpcs:enable

		wp_send_json_success( array( 'content' => self::build( $llms ) ) );
	}
}
