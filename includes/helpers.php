<?php
/**
 * Shared helper / utility functions for TrustBio.
 *
 * All table names are built from $wpdb->prefix + a hardcoded literal string.
 * They are never constructed from user input. The per-line phpcs suppressions
 * below are intentional and reviewed — they silence sniffs that cannot
 * statically determine a variable is safe, even when it provably is.
 *
 * @package TrustBio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================
// DB helpers
// ============================================================

/**
 * Get all author categories.
 *
 * @param bool $trustbio_enabled_only Return only enabled categories.
 * @return array<int, object>
 */
function trustbio_get_categories( bool $trustbio_enabled_only = false ): array {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_categories';

	if ( $trustbio_enabled_only ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (array) $wpdb->get_results( "SELECT * FROM `{$trustbio_t}` WHERE is_enabled = 1 ORDER BY sort_order ASC, id ASC" );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	return (array) $wpdb->get_results( "SELECT * FROM `{$trustbio_t}` ORDER BY sort_order ASC, id ASC" );
}

/**
 * Get a single author category by ID.
 *
 * @param int $trustbio_id Category ID.
 * @return object|null
 */
function trustbio_get_category( int $trustbio_id ): ?object {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_categories';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$trustbio_t}` WHERE id = %d", $trustbio_id ) );
}

/**
 * Get active author fields.
 *
 * @param bool $trustbio_social_only Return only social fields.
 * @return array<int, object>
 */
function trustbio_get_fields( bool $trustbio_social_only = false ): array {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_fields';

	if ( $trustbio_social_only ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$trustbio_rows = (array) $wpdb->get_results( "SELECT * FROM `{$trustbio_t}` WHERE is_active = 1 AND is_social = 1 ORDER BY sort_order ASC" );

		/**
		 * Filters the active social profile fields.
		 *
		 * @since 1.0.0
		 * @param array<int,object> $fields Field rows, in sort order.
		 */
		return (array) apply_filters( 'trustbio_social_fields', $trustbio_rows );
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_rows = (array) $wpdb->get_results( "SELECT * FROM `{$trustbio_t}` WHERE is_active = 1 ORDER BY sort_order ASC" );

	/**
	 * Filters the active author fields.
	 *
	 * @since 1.0.0
	 * @param array<int,object> $fields Field rows, in sort order.
	 */
	return (array) apply_filters( 'trustbio_author_fields', $trustbio_rows );
}

/**
 * Get all fields including disabled ones — for admin screens.
 *
 * @return array<int, object>
 */
function trustbio_get_all_fields(): array {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_fields';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	return (array) $wpdb->get_results( "SELECT * FROM `{$trustbio_t}` ORDER BY sort_order ASC" );
}

/**
 * Get an author record by ID.
 *
 * @param int $trustbio_id Author ID.
 * @return object|null
 */
function trustbio_get_author( int $trustbio_id ): ?object {
	$trustbio_cache_key = 'trustbio_author_' . $trustbio_id;
	$trustbio_cached    = wp_cache_get( $trustbio_cache_key, 'trustbio' );
	if ( false !== $trustbio_cached ) {
		return $trustbio_cached ?: null;
	}

	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_authors';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$trustbio_t}` WHERE id = %d", $trustbio_id ) );
	wp_cache_set( $trustbio_cache_key, $trustbio_row, 'trustbio', HOUR_IN_SECONDS );
	return $trustbio_row ?: null;
}

/**
 * Forget a cached author row.
 *
 * trustbio_get_author() caches for an hour. Without this, a site running a
 * persistent object cache — Redis or Memcached, which most managed hosts
 * enable — kept serving the old row after an edit: a corrected name, bio or
 * job title would not appear on the front end for up to an hour, and a deleted
 * author carried on being rendered. Where there is no persistent cache the
 * entry only lives for the current request, which is why this went unnoticed.
 *
 * Call it after every write to the authors table.
 *
 * @param int $trustbio_id Author ID.
 * @return void
 */
function trustbio_clear_author_cache( int $trustbio_id ): void {
	wp_cache_delete( 'trustbio_author_' . $trustbio_id, 'trustbio' );

	// The Settings screen's counts include the author total.
	// trustbio_get_author_by_slug() reads the table directly and caches
	// nothing, so there is no second entry to clear.
	wp_cache_delete( 'trustbio_sp_stats', 'trustbio' );
}

/**
 * Get an author record by slug.
 *
 * @param string $trustbio_slug Author slug.
 * @return object|null
 */
function trustbio_get_author_by_slug( string $trustbio_slug ): ?object {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_authors';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$trustbio_t}` WHERE slug = %s", $trustbio_slug ) );
}

/**
 * Get social/field values for an author, keyed by field slug.
 *
 * @param int $trustbio_author_id Author ID.
 * @return array<string, string>
 */
function trustbio_get_author_field_values( int $trustbio_author_id ): array {
	global $wpdb;
	$trustbio_vt = $wpdb->prefix . 'trustbio_author_field_values';
	$trustbio_ft = $wpdb->prefix . 'trustbio_author_fields';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_rows = $wpdb->get_results(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			"SELECT f.slug, v.value FROM `{$trustbio_vt}` v INNER JOIN `{$trustbio_ft}` f ON f.id = v.field_id WHERE v.author_id = %d",
			$trustbio_author_id
		)
	);

	$trustbio_result = array();
	foreach ( (array) $trustbio_rows as $trustbio_row ) {
		$trustbio_result[ $trustbio_row->slug ] = $trustbio_row->value;
	}
	return $trustbio_result;
}

/**
 * Get authors assigned to a post.
 *
 * @param int $trustbio_post_id Post ID.
 * @return array<int, array{author: object, category: object|null, sort_order: int}>
 */
function trustbio_get_post_authors( int $trustbio_post_id ): array {
	$trustbio_raw = get_post_meta( $trustbio_post_id, '_trustbio_authors', true );

	if ( empty( $trustbio_raw ) || ! is_array( $trustbio_raw ) ) {
		return trustbio_get_fallback_author( $trustbio_post_id );
	}

	$trustbio_result = array();
	foreach ( $trustbio_raw as $trustbio_entry ) {
		if ( ! is_array( $trustbio_entry ) || ! isset( $trustbio_entry['author_id'] ) ) {
			continue;
		}
		$trustbio_author = trustbio_get_author( (int) $trustbio_entry['author_id'] );
		if ( ! $trustbio_author ) {
			continue;
		}
		$trustbio_category = isset( $trustbio_entry['category_id'] )
			? trustbio_get_category( (int) $trustbio_entry['category_id'] )
			: null;

		$trustbio_result[] = array(
			'author'     => $trustbio_author,
			'category'   => $trustbio_category,
			'sort_order' => (int) ( $trustbio_entry['sort_order'] ?? 0 ),
		);
	}

	usort(
		$trustbio_result,
		static function ( $trustbio_a, $trustbio_b ) {
			return $trustbio_a['sort_order'] <=> $trustbio_b['sort_order'];
		}
	);

	return $trustbio_result;
}

/**
 * Build a fallback author entry from the native WordPress post_author field.
 *
 * @param int $trustbio_post_id Post ID.
 * @return array
 */
function trustbio_get_fallback_author( int $trustbio_post_id ): array {
	global $wpdb;

	$trustbio_wp_user_id = (int) get_post_field( 'post_author', $trustbio_post_id );
	if ( ! $trustbio_wp_user_id ) {
		return array();
	}

	$trustbio_t = $wpdb->prefix . 'trustbio_authors';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_author = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$trustbio_t}` WHERE wp_user_id = %d AND is_active = 1 LIMIT 1", $trustbio_wp_user_id ) );

	if ( ! $trustbio_author ) {
		return array();
	}

	$trustbio_category = $trustbio_author->category_id
		? trustbio_get_category( (int) $trustbio_author->category_id )
		: null;

	return array(
		array(
			'author'     => $trustbio_author,
			'category'   => $trustbio_category,
			'sort_order' => 0,
		),
	);
}

/**
 * Get an author box by ID with settings decoded.
 *
 * @param int $trustbio_box_id Author Box ID.
 * @return object|null
 */
function trustbio_get_author_box( int $trustbio_box_id ): ?object {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_boxes';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_box = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$trustbio_t}` WHERE id = %d", $trustbio_box_id ) );

	if ( $trustbio_box && ! empty( $trustbio_box->settings ) ) {
		$trustbio_box->settings = json_decode( $trustbio_box->settings, true );
	}

	return $trustbio_box;
}

/**
 * Get the global default author box.
 *
 * @return object|null
 */
function trustbio_get_default_author_box(): ?object {
	global $wpdb;
	$trustbio_t = $wpdb->prefix . 'trustbio_author_boxes';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
	$trustbio_box = $wpdb->get_row( "SELECT * FROM `{$trustbio_t}` WHERE is_default = 1 LIMIT 1" );

	if ( ! $trustbio_box ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$trustbio_box = $wpdb->get_row( "SELECT * FROM `{$trustbio_t}` ORDER BY id ASC LIMIT 1" );
	}

	if ( $trustbio_box && ! empty( $trustbio_box->settings ) ) {
		$trustbio_box->settings = json_decode( $trustbio_box->settings, true );
	}

	return $trustbio_box;
}

// ============================================================
// Avatar helpers
// ============================================================

/**
 * Get the avatar URL for an author with fallback chain.
 *
 * @param object $trustbio_author Author object.
 * @param int    $trustbio_size   Avatar size in pixels.
 * @return string Escaped URL.
 */
function trustbio_get_avatar_url( object $trustbio_author, int $trustbio_size = 80 ): string {
	if ( ! empty( $trustbio_author->avatar_attach_id ) ) {
		$trustbio_img = wp_get_attachment_image_src( (int) $trustbio_author->avatar_attach_id, array( $trustbio_size, $trustbio_size ) );
		if ( $trustbio_img ) {
			return esc_url( $trustbio_img[0] );
		}
	}

	if ( ! empty( $trustbio_author->avatar_url ) ) {
		return esc_url( $trustbio_author->avatar_url );
	}

	if ( ! empty( $trustbio_author->email ) ) {
		return esc_url( get_avatar_url( $trustbio_author->email, array( 'size' => $trustbio_size ) ) );
	}

	if ( ! empty( $trustbio_author->wp_user_id ) ) {
		$trustbio_wp_user = get_userdata( (int) $trustbio_author->wp_user_id );
		if ( $trustbio_wp_user ) {
			return esc_url( get_avatar_url( $trustbio_wp_user->user_email, array( 'size' => $trustbio_size ) ) );
		}
	}

	return esc_url( get_avatar_url( 0, array( 'size' => $trustbio_size ) ) );
}

// ============================================================
// URL / slug helpers
// ============================================================

/**
 * Get the public profile URL for an author.
 *
 * @param object $trustbio_author Author object.
 * @return string
 */
function trustbio_get_author_url( object $trustbio_author ): string {
	$trustbio_base = sanitize_title( get_option( 'trustbio_author_url_base', 'authors' ) );
	return trailingslashit( home_url( $trustbio_base . '/' . $trustbio_author->slug ) );
}

/**
 * Generate a unique author slug.
 *
 * @param string $trustbio_name       Display name to slugify.
 * @param int    $trustbio_exclude_id Author ID to skip on edits.
 * @return string
 */
function trustbio_generate_author_slug( string $trustbio_name, int $trustbio_exclude_id = 0 ): string {
	global $wpdb;

	$trustbio_t       = $wpdb->prefix . 'trustbio_authors';
	$trustbio_base    = sanitize_title( $trustbio_name );
	$trustbio_slug    = $trustbio_base;
	$trustbio_counter = 1;

	while ( true ) {
		if ( $trustbio_exclude_id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$trustbio_existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$trustbio_t}` WHERE slug = %s AND id != %d", $trustbio_slug, $trustbio_exclude_id ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$trustbio_existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `{$trustbio_t}` WHERE slug = %s", $trustbio_slug ) );
		}

		if ( ! $trustbio_existing ) {
			break;
		}

		$trustbio_slug = $trustbio_base . '-' . $trustbio_counter;
		++$trustbio_counter;
	}

	return $trustbio_slug;
}

// ============================================================
// Schema helpers
// ============================================================

/**
 * Field slugs that map to schema.org sameAs (authority identity signals).
 *
 * @return array<string>
 */
function trustbio_get_same_as_field_slugs(): array {
	return array(
		'twitter', 'linkedin', 'facebook', 'instagram', 'youtube',
		'github', 'medium', 'substack', 'wikipedia', 'google_scholar',
		'researchgate', 'orcid', 'amazon_author', 'mastodon', 'threads', 'bluesky',
	);
}

/**
 * Every sameAs URL for an author, from their profile fields and the SEO tab.
 *
 * Lives here because two different Person nodes need it and only one of them
 * used to have it: the post-page node built by TrustBio_Schema emitted sameAs,
 * and the author archive built its own node without. So an author who listed
 * their ORCID had it published on every post they wrote and not on their own
 * profile page -- the one page that exists to establish who they are.
 *
 * Values go through trustbio_profile_url(), which expands a bare handle and
 * returns '' for anything it cannot turn into a URL, so a non-URL is dropped
 * rather than published as a false identity claim.
 *
 * @since 1.0.1
 *
 * @param object $trustbio_author Author row.
 * @return array<int,string> Absolute URLs, de-duplicated.
 */
function trustbio_build_same_as( object $trustbio_author ): array {
	$trustbio_author_id = (int) ( $trustbio_author->id ?? 0 );

	if ( $trustbio_author_id <= 0 ) {
		return array();
	}

	$trustbio_values  = trustbio_get_author_field_values( $trustbio_author_id );
	$trustbio_same_as = array();

	// The profile fields that are identity signals rather than decoration.
	foreach ( trustbio_get_same_as_field_slugs() as $trustbio_slug ) {
		if ( empty( $trustbio_values[ $trustbio_slug ] ) ) {
			continue;
		}

		$trustbio_same_as[] = trustbio_profile_url( $trustbio_slug, (string) $trustbio_values[ $trustbio_slug ] );
	}

	// Anything typed into the SEO tab. Free text, so the same rule applies:
	// what is not a URL is dropped rather than half-repaired.
	$trustbio_extra = get_option( 'trustbio_author_sameas_' . $trustbio_author_id, '' );

	if ( $trustbio_extra ) {
		foreach ( array_filter( array_map( 'trim', explode( "\n", $trustbio_extra ) ) ) as $trustbio_url ) {
			$trustbio_same_as[] = trustbio_profile_url( '', (string) $trustbio_url );
		}
	}

	/**
	 * Filters the sameAs URLs for an author.
	 *
	 * @since 1.0.1
	 * @param array<int,string> $same_as Absolute URLs.
	 * @param object            $author  Author row.
	 */
	return (array) apply_filters(
		'trustbio_author_same_as',
		array_values( array_unique( array_filter( $trustbio_same_as ) ) ),
		$trustbio_author
	);
}

/**
 * Profile URL shapes for the networks a handle can be expanded for.
 *
 * Only networks whose profile URL is "one host, one path, the handle at the
 * end" belong here. Mastodon does not qualify — a Mastodon handle carries
 * its own instance — and trustbio_profile_url() handles it separately.
 *
 * @since 1.0.1
 *
 * @return array<string,string> Field slug => sprintf pattern taking the handle.
 */
function trustbio_profile_url_patterns(): array {
	$trustbio_patterns = array(
		'twitter'        => 'https://twitter.com/%s',
		'linkedin'       => 'https://www.linkedin.com/in/%s',
		'facebook'       => 'https://www.facebook.com/%s',
		'instagram'      => 'https://www.instagram.com/%s',
		'youtube'        => 'https://www.youtube.com/@%s',
		'tiktok'         => 'https://www.tiktok.com/@%s',
		'pinterest'      => 'https://www.pinterest.com/%s',
		'github'         => 'https://github.com/%s',
		'medium'         => 'https://medium.com/@%s',
		'substack'       => 'https://%s.substack.com',
		'threads'        => 'https://www.threads.net/@%s',
		'bluesky'        => 'https://bsky.app/profile/%s',
		'orcid'          => 'https://orcid.org/%s',
		'google_scholar' => 'https://scholar.google.com/citations?user=%s',
		'researchgate'   => 'https://www.researchgate.net/profile/%s',
		'amazon_author'  => 'https://www.amazon.com/author/%s',
		// English Wikipedia. A bare Wikipedia handle is unusual — almost
		// everyone pastes the full URL, which never reaches this table — so
		// guessing en is better than refusing to build anything.
		'wikipedia'      => 'https://en.wikipedia.org/wiki/%s',
	);

	/**
	 * Filters the profile URL patterns used to expand a bare handle.
	 *
	 * @since 1.0.1
	 * @param array<string,string> $patterns Field slug => sprintf pattern.
	 */
	return (array) apply_filters( 'trustbio_profile_url_patterns', $trustbio_patterns );
}

/**
 * Whether a string is shaped like a hostname.
 *
 * Deliberately requires a dot. The point of this check is to tell
 * "rayetun.com" from "0000-0002-1825-0097", and only one of them has one.
 *
 * @since 1.0.1
 *
 * @param string $trustbio_host Candidate host.
 * @return bool
 */
function trustbio_looks_like_host( string $trustbio_host ): bool {
	return (bool) preg_match(
		'/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i',
		$trustbio_host
	);
}

/**
 * Turn a stored profile field value into a usable absolute URL.
 *
 * A profile field holds whatever the author typed. Some paste a full URL,
 * some type a bare handle, and an ORCID iD is normally written the way ORCID
 * itself prints it — 0000-0002-1825-0097, with no host at all.
 *
 * esc_url_raw() does not reject that. It returns "http://0000-0002-1825-0097",
 * which then gets published in sameAs and linked from the author archive. A
 * broken identity claim in structured data is worse than no claim, so a value
 * this function cannot turn into a real URL comes back as an empty string and
 * the caller drops it.
 *
 * @since 1.0.1
 *
 * @param string $trustbio_slug  Field slug, e.g. 'orcid'. Pass '' when the
 *                               value is not tied to a particular network.
 * @param string $trustbio_value The stored value.
 * @return string An absolute http(s) URL, or '' when none can be built.
 */
function trustbio_profile_url( string $trustbio_slug, string $trustbio_value ): string {
	$trustbio_value = trim( $trustbio_value );
	if ( '' === $trustbio_value ) {
		return '';
	}

	// Protocol-relative: a URL that left the scheme to the page. Every caller
	// here needs an absolute one.
	if ( 0 === strpos( $trustbio_value, '//' ) ) {
		$trustbio_value = 'https:' . $trustbio_value;
	}

	if ( preg_match( '#^https?://#i', $trustbio_value ) ) {
		return (string) esc_url_raw( $trustbio_value );
	}

	// Any other scheme is not a profile link: mailto:, data:, javascript:.
	// esc_url_raw() keeps some of those, so they are refused here instead.
	if ( preg_match( '#^[a-z][a-z0-9+.-]*:#i', $trustbio_value ) ) {
		return '';
	}

	$trustbio_handle = ltrim( $trustbio_value, '@/' );

	// Whitespace means this is prose, not a handle — a display name typed
	// into a social field, say. Nothing addressable can be built from it.
	if ( '' === $trustbio_handle || preg_match( '/\s/', $trustbio_handle ) ) {
		return '';
	}

	$trustbio_handle_host = explode( '/', $trustbio_handle )[0];
	$trustbio_patterns    = trustbio_profile_url_patterns();

	if ( isset( $trustbio_patterns[ $trustbio_slug ] ) ) {
		/*
		 * A value like "orcid.org/0000-0002-1825-0097" is a URL missing only
		 * its scheme, not a handle. Feeding it to the pattern would produce
		 * https://orcid.org/orcid.org/0000-0002-1825-0097, so compare the
		 * first segment against the pattern's own host first. www. is
		 * stripped from both sides: people type linkedin.com/in/x as often
		 * as www.linkedin.com/in/x.
		 */
		$trustbio_pattern_host = (string) wp_parse_url( sprintf( $trustbio_patterns[ $trustbio_slug ], 'handle' ), PHP_URL_HOST );
		$trustbio_pattern_host = (string) preg_replace( '/^www\./i', '', $trustbio_pattern_host );
		$trustbio_bare_host    = (string) preg_replace( '/^www\./i', '', $trustbio_handle_host );

		if ( '' !== $trustbio_pattern_host && 0 === strcasecmp( $trustbio_bare_host, $trustbio_pattern_host ) ) {
			return (string) esc_url_raw( 'https://' . $trustbio_handle );
		}

		return (string) esc_url_raw( sprintf( $trustbio_patterns[ $trustbio_slug ], $trustbio_handle ) );
	}

	// Mastodon has no single host: the handle names its own instance, as
	// user@instance.tld. Anything else cannot be addressed.
	if ( 'mastodon' === $trustbio_slug ) {
		$trustbio_parts = explode( '@', $trustbio_handle );
		if ( 2 === count( $trustbio_parts ) && '' !== $trustbio_parts[0] && trustbio_looks_like_host( $trustbio_parts[1] ) ) {
			return (string) esc_url_raw( 'https://' . $trustbio_parts[1] . '/@' . $trustbio_parts[0] );
		}
		return '';
	}

	// A bare host, with or without a path: "rayetun.com/about".
	if ( trustbio_looks_like_host( $trustbio_handle_host ) ) {
		return (string) esc_url_raw( 'https://' . $trustbio_handle );
	}

	return '';
}

// ============================================================
// Security helpers
// ============================================================

/**
 * The HTML a TrustBio front-end block is allowed to contain.
 *
 * WordPress's post allowlist, plus the SVG elements and attributes the
 * credential badges and social icons are drawn with. A plain
 * wp_kses_post() would strip every icon in the plugin, because SVG is not
 * in the post allowlist at all.
 *
 * @return array<string,array<string,bool>>
 */
function trustbio_allowed_block_html(): array {
	$trustbio_svg_attr = array(
		'xmlns'            => true,
		'viewbox'          => true,
		'width'            => true,
		'height'           => true,
		'fill'             => true,
		'fill-rule'        => true,
		'clip-rule'        => true,
		'stroke'           => true,
		'stroke-width'     => true,
		'stroke-linecap'   => true,
		'stroke-linejoin'  => true,
		'd'                => true,
		'cx'               => true,
		'cy'               => true,
		'r'                => true,
		'x'                => true,
		'y'                => true,
		'x1'               => true,
		'y1'               => true,
		'x2'               => true,
		'y2'               => true,
		'rx'               => true,
		'ry'               => true,
		'points'           => true,
		'transform'        => true,
		'class'            => true,
		'style'            => true,
		'role'             => true,
		'focusable'        => true,
		'aria-hidden'      => true,
		'aria-label'       => true,
		'aria-labelledby'  => true,
	);

	$trustbio_allowed = wp_kses_allowed_html( 'post' );

	foreach ( array( 'svg', 'path', 'g', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'defs', 'use', 'title' ) as $trustbio_el ) {
		$trustbio_allowed[ $trustbio_el ] = $trustbio_svg_attr;
	}

	/*
	 * The post allowlist does not carry aria-* or role on ordinary elements,
	 * and the boxes use both: the badge icons are aria-hidden and the social
	 * links are labelled. Dropping them would leave the markup valid but
	 * less accessible than it was.
	 */
	foreach ( array( 'div', 'span', 'a', 'p', 'img', 'time', 'strong', 'em', 'small', 'ul', 'ol', 'li' ) as $trustbio_el ) {
		if ( ! isset( $trustbio_allowed[ $trustbio_el ] ) || ! is_array( $trustbio_allowed[ $trustbio_el ] ) ) {
			$trustbio_allowed[ $trustbio_el ] = array();
		}
		$trustbio_allowed[ $trustbio_el ] += array(
			'class'           => true,
			'style'           => true,
			'id'              => true,
			'title'           => true,
			'role'            => true,
			'aria-hidden'     => true,
			'aria-label'      => true,
			'aria-labelledby' => true,
			'datetime'        => true,
		);
	}

	/**
	 * Filter the HTML a TrustBio front-end block may contain.
	 *
	 * @since 1.0.0
	 * @param array<string,array<string,bool>> $trustbio_allowed wp_kses allowlist.
	 */
	return (array) apply_filters( 'trustbio_allowed_block_html', $trustbio_allowed );
}

/**
 * Last-pass escaping for a finished front-end block.
 *
 * Every value in these blocks is already escaped where it is interpolated,
 * field by field, as the markup is built. This is the belt to that pair of
 * braces, and it sits where it does for a reason: the author box and the
 * review bar are returned from the_content, the_title and two shortcodes,
 * so whatever they return is printed by WordPress without further
 * treatment. Constraining the finished string means a future edit to any
 * one of the builders cannot quietly put unescaped data on a page.
 *
 * It is wp_kses() with an explicit allowlist, not a pass-through: markup
 * outside the allowlist really is removed.
 *
 * @param string $trustbio_html A block of TrustBio-generated markup.
 * @return string
 */
function trustbio_kses_block( string $trustbio_html ): string {
	if ( '' === $trustbio_html ) {
		return '';
	}

	return wp_kses( $trustbio_html, trustbio_allowed_block_html() );
}


/**
 * Verify an AJAX request: nonce + capability.
 * Calls check_ajax_referer() directly so PHPCS can see the verification.
 *
 * @param string $trustbio_nonce_action Nonce action.
 * @param string $trustbio_nonce_key   $_POST key holding the nonce.
 * @param string $trustbio_capability  Required capability.
 */
function trustbio_verify_ajax_request(
	string $trustbio_nonce_action,
	string $trustbio_nonce_key = 'nonce',
	string $trustbio_capability = 'manage_options'
): void {
	check_ajax_referer( $trustbio_nonce_action, $trustbio_nonce_key );

	if ( ! current_user_can( $trustbio_capability ) ) {
		wp_send_json_error(
			array( 'message' => __( 'You do not have permission to perform this action.', 'trustbio' ) ),
			403
		);
	}
}

// ============================================================
// Misc helpers
// ============================================================

/**
 * Check if TrustBio is enabled for a given post type.
 *
 * @param string $trustbio_post_type Post type slug.
 * @return bool
 */

/**
 * Get all enabled post types as an array of slugs.
 *
 * @return array<int, string>
 */
function trustbio_get_enabled_post_types(): array {
	$trustbio_enabled = get_option( 'trustbio_enabled_post_types', array( 'post', 'page' ) );
	if ( ! is_array( $trustbio_enabled ) ) {
		$trustbio_enabled = array( 'post', 'page' );
	}
	return array_map( 'sanitize_key', $trustbio_enabled );
}

function trustbio_is_enabled_for_post_type( string $trustbio_post_type ): bool {
	$trustbio_enabled = get_option( 'trustbio_enabled_post_types', array( 'post', 'page' ) );
	return in_array( $trustbio_post_type, (array) $trustbio_enabled, true );
}

/**
 * Retrieve a TrustBio setting by short key.
 *
 * @param string $trustbio_key     Short key without the 'trustbio_' prefix.
 * @param mixed  $trustbio_default Default value.
 * @return mixed
 */
function trustbio_get_setting( string $trustbio_key, $trustbio_default = null ) {
	return get_option( 'trustbio_' . $trustbio_key, $trustbio_default );
}

/**
 * Render social icon links for an author — standalone helper for use in templates.
 * Duo templates call this directly for each author they render.
 *
 * @param object $trustbio_author Author object.
 * @param array  $trustbio_s      Box settings array.
 * @param string $trustbio_layout Layout slug (used to adjust icon size for small layouts).
 * @return string HTML — empty string when no social fields are set.
 */
function trustbio_render_social_icons_html( object $trustbio_author, array $trustbio_s, string $trustbio_layout = '' ): string {
	$trustbio_field_values  = trustbio_get_author_field_values( $trustbio_author->id );
	$trustbio_social_fields = trustbio_get_fields( true );

	if ( empty( $trustbio_social_fields ) || empty( $trustbio_field_values ) ) {
		return '';
	}

	// Duo layouts use smaller icons.
	$trustbio_is_duo      = in_array( $trustbio_layout, array( 'duo-light', 'duo-dark' ), true );
	$trustbio_icon_size   = $trustbio_is_duo ? 11 : (int) ( $trustbio_s['icon_size'] ?? 20 );
	$trustbio_icon_fill   = $trustbio_is_duo
		? ( 'duo-dark' === $trustbio_layout ? '#d9c08d' : '#374151' )
		: esc_attr( trustbio_social_icon_fill( $trustbio_s ) );

	$trustbio_html = '';
	foreach ( $trustbio_social_fields as $trustbio_field ) {
		/*
		 * What the author typed, turned into a real URL. esc_url() on the raw
		 * value does not reject a bare handle or a bare ORCID iD: it returns
		 * http://0000-0002-1825-0097 and the box links to it. A value that
		 * cannot become a URL is skipped instead of linked to nowhere.
		 */
		$trustbio_url = trustbio_profile_url(
			(string) $trustbio_field->slug,
			(string) ( $trustbio_field_values[ $trustbio_field->slug ] ?? '' )
		);
		if ( '' === $trustbio_url ) {
			continue;
		}

		$trustbio_svg = trustbio_get_social_svg( $trustbio_field->slug, $trustbio_icon_size, $trustbio_icon_fill );

		$trustbio_html .= sprintf(
			'<a href="%s" class="tb-social-link trustbio-social-%s" target="_blank" rel="noopener noreferrer nofollow" aria-label="%s">%s</a>',
			esc_url( $trustbio_url ),
			esc_attr( $trustbio_field->slug ),
			esc_attr( $trustbio_field->label ),
			$trustbio_svg // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		);
	}

	return $trustbio_html;
}

/**
 * Return an inline SVG for a given social field slug.
 *
 * @param string $trustbio_slug  Field slug.
 * @param int    $trustbio_size  Icon size in px.
 * @param string $trustbio_color Fill colour.
 * @return string SVG HTML.
 */
function trustbio_get_social_svg( string $trustbio_slug, int $trustbio_size, string $trustbio_color ): string {
	$trustbio_s = (string) $trustbio_size;
	$trustbio_c = esc_attr( $trustbio_color );

	$trustbio_paths = array(
		'twitter'        => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.746l7.73-8.835L1.254 2.25H8.08l4.213 5.567zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
		'twitter_x'      => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.746l7.73-8.835L1.254 2.25H8.08l4.213 5.567zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
		'linkedin'       => '<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
		'facebook'       => '<path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>',
		'instagram'      => '<path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>',
		'youtube'        => '<path d="M23.495 6.205a3.007 3.007 0 00-2.088-2.088c-1.87-.501-9.396-.501-9.396-.501s-7.507-.01-9.396.501A3.007 3.007 0 00.527 6.205a31.247 31.247 0 00-.522 5.805 31.247 31.247 0 00.522 5.783 3.007 3.007 0 002.088 2.088c1.868.502 9.396.502 9.396.502s7.506 0 9.396-.502a3.007 3.007 0 002.088-2.088 31.247 31.247 0 00.5-5.783 31.247 31.247 0 00-.5-5.805zM9.609 15.601V8.408l6.264 3.602z"/>',
		'github'         => '<path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/>',
		'tiktok'        => '<path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/>',
		'pinterest'     => '<path d="M12 0C5.373 0 0 5.373 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738a.36.36 0 01.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.632-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0z"/>',
		'medium'        => '<path d="M13.54 12a6.8 6.8 0 01-6.77 6.82A6.8 6.8 0 010 12a6.8 6.8 0 016.77-6.82A6.8 6.8 0 0113.54 12zm7.42 0c0 3.54-1.51 6.42-3.38 6.42-1.87 0-3.39-2.88-3.39-6.42s1.52-6.42 3.39-6.42 3.38 2.88 3.38 6.42M24 12c0 3.17-.53 5.75-1.19 5.75-.66 0-1.19-2.58-1.19-5.75s.53-5.75 1.19-5.75C23.47 6.25 24 8.83 24 12z"/>',
		// The rest are from Simple Icons (simpleicons.org), CC0 1.0 public domain.
		'gitlab'         => '<path d="m23.6004 9.5927-.0337-.0862L20.3.9814a.851.851 0 0 0-.3362-.405.8748.8748 0 0 0-.9997.0539.8748.8748 0 0 0-.29.4399l-2.2055 6.748H7.5375l-2.2057-6.748a.8573.8573 0 0 0-.29-.4412.8748.8748 0 0 0-.9997-.0537.8585.8585 0 0 0-.3362.4049L.4332 9.5015l-.0325.0862a6.0657 6.0657 0 0 0 2.0119 7.0105l.0113.0087.03.0213 4.976 3.7264 2.462 1.8633 1.4995 1.1321a1.0085 1.0085 0 0 0 1.2197 0l1.4995-1.1321 2.4619-1.8633 5.006-3.7489.0125-.01a6.0682 6.0682 0 0 0 2.0094-7.003z"/>',
		'stackoverflow'  => '<path d="M15.725 0l-1.72 1.277 6.39 8.588 1.716-1.277L15.725 0zm-3.94 3.418l-1.369 1.644 8.225 6.85 1.369-1.644-8.225-6.85zm-3.15 4.465l-.905 1.94 9.702 4.517.904-1.94-9.701-4.517zm-1.85 4.86l-.44 2.093 10.473 2.201.44-2.092-10.473-2.203zM1.89 15.47V24h19.19v-8.53h-2.133v6.397H4.021v-6.396H1.89zm4.265 2.133v2.13h10.66v-2.13H6.154Z"/>',
		'producthunt'    => '<path d="M13.604 8.4h-3.405V12h3.405c.995 0 1.801-.806 1.801-1.801 0-.993-.805-1.799-1.801-1.799zM12 0C5.372 0 0 5.372 0 12s5.372 12 12 12 12-5.372 12-12S18.628 0 12 0zm1.604 14.4h-3.405V18H7.801V6h5.804c2.319 0 4.2 1.88 4.2 4.199 0 2.321-1.881 4.201-4.201 4.201z"/>',
		'substack'       => '<path d="M22.539 8.242H1.46V5.406h21.08v2.836zM1.46 10.812V24L12 18.11 22.54 24V10.812H1.46zM22.54 0H1.46v2.836h21.08V0z"/>',
		'quora'          => '<path d="M7.3799.9483A11.9628 11.9628 0 0 1 21.248 19.5397l2.4096 2.4225c.7322.7362.21 1.9905-.8272 1.9905l-10.7105.01a12.52 12.52 0 0 1-.304 0h-.02A11.9628 11.9628 0 0 1 7.3818.9503Zm7.3217 4.428a7.1717 7.1717 0 1 0-5.4873 13.2512 7.1717 7.1717 0 0 0 5.4883-13.2511Z"/>',
		'reddit'         => '<path d="M12 0C5.373 0 0 5.373 0 12c0 3.314 1.343 6.314 3.515 8.485l-2.286 2.286C.775 23.225 1.097 24 1.738 24H12c6.627 0 12-5.373 12-12S18.627 0 12 0Zm4.388 3.199c1.104 0 1.999.895 1.999 1.999 0 1.105-.895 2-1.999 2-.946 0-1.739-.657-1.947-1.539v.002c-1.147.162-2.032 1.15-2.032 2.341v.007c1.776.067 3.4.567 4.686 1.363.473-.363 1.064-.58 1.707-.58 1.547 0 2.802 1.254 2.802 2.802 0 1.117-.655 2.081-1.601 2.531-.088 3.256-3.637 5.876-7.997 5.876-4.361 0-7.905-2.617-7.998-5.87-.954-.447-1.614-1.415-1.614-2.538 0-1.548 1.255-2.802 2.803-2.802.645 0 1.239.218 1.712.585 1.275-.79 2.881-1.291 4.64-1.365v-.01c0-1.663 1.263-3.034 2.88-3.207.188-.911.993-1.595 1.959-1.595Zm-8.085 8.376c-.784 0-1.459.78-1.506 1.797-.047 1.016.64 1.429 1.426 1.429.786 0 1.371-.369 1.418-1.385.047-1.017-.553-1.841-1.338-1.841Zm7.406 0c-.786 0-1.385.824-1.338 1.841.047 1.017.634 1.385 1.418 1.385.785 0 1.473-.413 1.426-1.429-.046-1.017-.721-1.797-1.506-1.797Zm-3.703 4.013c-.974 0-1.907.048-2.77.135-.147.015-.241.168-.183.305.483 1.154 1.622 1.964 2.953 1.964 1.33 0 2.47-.81 2.953-1.964.057-.137-.037-.29-.184-.305-.863-.087-1.795-.135-2.769-.135Z"/>',
		'flipboard'      => '<path d="M0 0v24h24V0H0zm19.2 9.6h-4.8v4.8H9.6v4.8H4.8V4.8h14.4v4.8z"/>',
		'telegram'       => '<path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>',
		'whatsapp'       => '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>',
		'discord'        => '<path d="M20.317 4.3698a19.7913 19.7913 0 00-4.8851-1.5152.0741.0741 0 00-.0785.0371c-.211.3753-.4447.8648-.6083 1.2495-1.8447-.2762-3.68-.2762-5.4868 0-.1636-.3933-.4058-.8742-.6177-1.2495a.077.077 0 00-.0785-.037 19.7363 19.7363 0 00-4.8852 1.515.0699.0699 0 00-.0321.0277C.5334 9.0458-.319 13.5799.0992 18.0578a.0824.0824 0 00.0312.0561c2.0528 1.5076 4.0413 2.4228 5.9929 3.0294a.0777.0777 0 00.0842-.0276c.4616-.6304.8731-1.2952 1.226-1.9942a.076.076 0 00-.0416-.1057c-.6528-.2476-1.2743-.5495-1.8722-.8923a.077.077 0 01-.0076-.1277c.1258-.0943.2517-.1923.3718-.2914a.0743.0743 0 01.0776-.0105c3.9278 1.7933 8.18 1.7933 12.0614 0a.0739.0739 0 01.0785.0095c.1202.099.246.1981.3728.2924a.077.077 0 01-.0066.1276 12.2986 12.2986 0 01-1.873.8914.0766.0766 0 00-.0407.1067c.3604.698.7719 1.3628 1.225 1.9932a.076.076 0 00.0842.0286c1.961-.6067 3.9495-1.5219 6.0023-3.0294a.077.077 0 00.0313-.0552c.5004-5.177-.8382-9.6739-3.5485-13.6604a.061.061 0 00-.0312-.0286zM8.02 15.3312c-1.1825 0-2.1569-1.0857-2.1569-2.419 0-1.3332.9555-2.4189 2.157-2.4189 1.2108 0 2.1757 1.0952 2.1568 2.419 0 1.3332-.9555 2.4189-2.1569 2.4189zm7.9748 0c-1.1825 0-2.1569-1.0857-2.1569-2.419 0-1.3332.9554-2.4189 2.1569-2.4189 1.2108 0 2.1757 1.0952 2.1568 2.419 0 1.3332-.946 2.4189-2.1568 2.4189Z"/>',
		'mastodon'       => '<path d="M23.268 5.313c-.35-2.578-2.617-4.61-5.304-5.004C17.51.242 15.792 0 11.813 0h-.03c-3.98 0-4.835.242-5.288.309C3.882.692 1.496 2.518.917 5.127.64 6.412.61 7.837.661 9.143c.074 1.874.088 3.745.26 5.611.118 1.24.325 2.47.62 3.68.55 2.237 2.777 4.098 4.96 4.857 2.336.792 4.849.923 7.256.38.265-.061.527-.132.786-.213.585-.184 1.27-.39 1.774-.753a.057.057 0 0 0 .023-.043v-1.809a.052.052 0 0 0-.02-.041.053.053 0 0 0-.046-.01 20.282 20.282 0 0 1-4.709.545c-2.73 0-3.463-1.284-3.674-1.818a5.593 5.593 0 0 1-.319-1.433.053.053 0 0 1 .066-.054c1.517.363 3.072.546 4.632.546.376 0 .75 0 1.125-.01 1.57-.044 3.224-.124 4.768-.422.038-.008.077-.015.11-.024 2.435-.464 4.753-1.92 4.989-5.604.008-.145.03-1.52.03-1.67.002-.512.167-3.63-.024-5.545zm-3.748 9.195h-2.561V8.29c0-1.309-.55-1.976-1.67-1.976-1.23 0-1.846.79-1.846 2.35v3.403h-2.546V8.663c0-1.56-.617-2.35-1.848-2.35-1.112 0-1.668.668-1.67 1.977v6.218H4.822V8.102c0-1.31.337-2.35 1.011-3.12.696-.77 1.608-1.164 2.74-1.164 1.311 0 2.302.5 2.962 1.498l.638 1.06.638-1.06c.66-.999 1.65-1.498 2.96-1.498 1.13 0 2.043.395 2.74 1.164.675.77 1.012 1.81 1.012 3.12z"/>',
		'threads'        => '<path d="M18.263 11.097c-.03-3.486-1.92-5.586-5.111-5.586-2.13 0-3.922.963-4.863 2.499l2.062 1.438c.535-.843 1.272-1.543 2.628-1.543 1.528 0 2.318.85 2.544 2.431a15 15 0 0 0-2.236-.173c-4.125 0-6.068 1.867-6.068 4.336s1.943 3.99 4.804 3.99c3.139 0 5.013-2.115 5.781-4.735.798.361 1.348 1.204 1.348 2.47 0 3.387-3.907 5.232-7.22 5.232-4.885 0-8.077-3.207-8.077-8.424 0-6.392 4.223-10.487 9.9-10.487 3.808 0 5.69 1.671 6.97 3.914l2.108-1.475C21.44 2.078 18.331 0 13.663 0 6.227 0 1.168 5.277 1.168 12.934c0 7 4.953 11.066 10.856 11.066 4.878 0 9.809-2.846 9.809-7.716 0-2.545-1.46-4.231-3.569-5.187m-6.33 4.855c-1.077 0-2.026-.512-2.026-1.453 0-1.483 1.822-1.934 3.606-1.934.678 0 1.34.045 1.927.173-.422 1.927-1.671 3.215-3.508 3.214Z"/>',
		'bluesky'        => '<path d="M5.202 2.857C7.954 4.922 10.913 9.11 12 11.358c1.087-2.247 4.046-6.436 6.798-8.501C20.783 1.366 24 .213 24 3.883c0 .732-.42 6.156-.667 7.037-.856 3.061-3.978 3.842-6.755 3.37 4.854.826 6.089 3.562 3.422 6.299-5.065 5.196-7.28-1.304-7.847-2.97-.104-.305-.152-.448-.153-.327 0-.121-.05.022-.153.327-.568 1.666-2.782 8.166-7.847 2.97-2.667-2.737-1.432-5.473 3.422-6.3-2.777.473-5.899-.308-6.755-3.369C.42 10.04 0 4.615 0 3.883c0-3.67 3.217-2.517 5.202-1.026"/>',
		'wikipedia'      => '<path d="M12.09 13.119c-.936 1.932-2.217 4.548-2.853 5.728-.616 1.074-1.127.931-1.532.029-1.406-3.321-4.293-9.144-5.651-12.409-.251-.601-.441-.987-.619-1.139-.181-.15-.554-.24-1.122-.271C.103 5.033 0 4.982 0 4.898v-.455l.052-.045c.924-.005 5.401 0 5.401 0l.051.045v.434c0 .119-.075.176-.225.176l-.564.031c-.485.029-.727.164-.727.436 0 .135.053.33.166.601 1.082 2.646 4.818 10.521 4.818 10.521l.136.046 2.411-4.81-.482-1.067-1.658-3.264s-.318-.654-.428-.872c-.728-1.443-.712-1.518-1.447-1.617-.207-.023-.313-.05-.313-.149v-.468l.06-.045h4.292l.113.037v.451c0 .105-.076.15-.227.15l-.308.047c-.792.061-.661.381-.136 1.422l1.582 3.252 1.758-3.504c.293-.64.233-.801.111-.947-.07-.084-.305-.22-.812-.24l-.201-.021c-.052 0-.098-.015-.145-.051-.045-.031-.067-.076-.067-.129v-.427l.061-.045c1.247-.008 4.043 0 4.043 0l.059.045v.436c0 .121-.059.178-.193.178-.646.03-.782.095-1.023.439-.12.186-.375.589-.646 1.039l-2.301 4.273-.065.135 2.792 5.712.17.048 4.396-10.438c.154-.422.129-.722-.064-.895-.197-.172-.346-.273-.857-.295l-.42-.016c-.061 0-.105-.014-.152-.045-.043-.029-.072-.075-.072-.119v-.436l.059-.045h4.961l.041.045v.437c0 .119-.074.18-.209.18-.648.03-1.127.18-1.443.421-.314.255-.557.616-.736 1.067 0 0-4.043 9.258-5.426 12.339-.525 1.007-1.053.917-1.503-.031-.571-1.171-1.773-3.786-2.646-5.71l.053-.036z"/>',
		'google_scholar' => '<path d="M5.242 13.769L0 9.5 12 0l12 9.5-5.242 4.269C17.548 11.249 14.978 9.5 12 9.5c-2.977 0-5.548 1.748-6.758 4.269zM12 10a7 7 0 1 0 0 14 7 7 0 0 0 0-14z"/>',
		'researchgate'   => '<path d="M19.586 0c-.818 0-1.508.19-2.073.565-.563.377-.97.936-1.213 1.68a3.193 3.193 0 0 0-.112.437 8.365 8.365 0 0 0-.078.53 9 9 0 0 0-.05.727c-.01.282-.013.621-.013 1.016a31.121 31.123 0 0 0 .014 1.017 9 9 0 0 0 .05.727 7.946 7.946 0 0 0 .077.53h-.005a3.334 3.334 0 0 0 .113.438c.245.743.65 1.303 1.214 1.68.565.376 1.256.564 2.075.564.8 0 1.536-.213 2.105-.603.57-.39.94-.916 1.175-1.65.076-.235.135-.558.177-.93a10.9 10.9 0 0 0 .043-1.207v-.82c0-.095-.047-.142-.14-.142h-3.064c-.094 0-.14.047-.14.141v.956c0 .094.046.14.14.14h1.666c.056 0 .084.03.084.086 0 .36 0 .62-.036.865-.038.244-.1.447-.147.606-.108.385-.348.664-.638.876-.29.212-.738.35-1.227.35-.545 0-.901-.15-1.21-.353-.306-.203-.517-.454-.67-.915a3.136 3.136 0 0 1-.147-.762 17.366 17.367 0 0 1-.034-.656c-.01-.26-.014-.572-.014-.939a26.401 26.403 0 0 1 .014-.938 15.821 15.822 0 0 1 .035-.656 3.19 3.19 0 0 1 .148-.76 1.89 1.89 0 0 1 .742-1.01c.344-.244.593-.352 1.137-.352.508 0 .815.096 1.144.303.33.207.528.492.764.925.047.094.111.118.198.07l1.044-.43c.075-.048.09-.115.042-.199a3.549 3.549 0 0 0-.466-.742 3 3 0 0 0-.679-.607 3.313 3.313 0 0 0-.903-.41A4.068 4.068 0 0 0 19.586 0zM8.217 5.836c-1.69 0-3.036.086-4.297.086-1.146 0-2.291 0-3.007-.029v.831l1.088.2c.744.144 1.174.488 1.174 2.264v11.288c0 1.777-.43 2.12-1.174 2.263l-1.088.2v.832c.773-.029 2.12-.086 3.465-.086 1.29 0 2.951.057 3.667.086v-.831l-1.49-.2c-.773-.115-1.174-.487-1.174-2.264v-4.784c.688.057 1.29.057 2.206.057 1.748 3.123 3.41 5.472 4.355 6.56.86 1.032 2.177 1.691 3.839 1.691.487 0 1.003-.086 1.318-.23v-.744c-1.031 0-2.063-.716-2.808-1.518-1.26-1.376-2.95-3.582-4.355-6.074 2.32-.545 4.04-2.722 4.04-4.9 0-3.208-2.492-4.698-5.758-4.698zm-.515 1.29c2.406 0 3.839 1.26 3.839 3.552 0 2.263-1.547 3.782-4.097 3.782-.974 0-1.404-.03-2.063-.086v-7.19c.66-.059 1.547-.059 2.32-.059z"/>',
		'orcid'          => '<path d="M12 0C5.372 0 0 5.372 0 12s5.372 12 12 12 12-5.372 12-12S18.628 0 12 0zM7.369 4.378c.525 0 .947.431.947.947s-.422.947-.947.947a.95.95 0 0 1-.947-.947c0-.525.422-.947.947-.947zm-.722 3.038h1.444v10.041H6.647V7.416zm3.562 0h3.9c3.712 0 5.344 2.653 5.344 5.025 0 2.578-2.016 5.025-5.325 5.025h-3.919V7.416zm1.444 1.303v7.444h2.297c3.272 0 4.022-2.484 4.022-3.722 0-2.016-1.284-3.722-4.097-3.722h-2.222z"/>',
		'amazon_author'  => '<path d="M.045 18.02c.072-.116.187-.124.348-.022 3.636 2.11 7.594 3.166 11.87 3.166 2.852 0 5.668-.533 8.447-1.595l.315-.14c.138-.06.234-.1.293-.13.226-.088.39-.046.525.13.12.174.09.336-.12.48-.256.19-.6.41-1.006.654-1.244.743-2.64 1.316-4.185 1.726a17.617 17.617 0 01-10.951-.577 17.88 17.88 0 01-5.43-3.35c-.1-.074-.151-.15-.151-.22 0-.047.021-.09.051-.13zm6.565-6.218c0-1.005.247-1.863.743-2.577.495-.71 1.17-1.25 2.04-1.615.796-.335 1.756-.575 2.912-.72.39-.046 1.033-.103 1.92-.174v-.37c0-.93-.105-1.558-.3-1.875-.302-.43-.78-.65-1.44-.65h-.182c-.48.046-.896.196-1.246.46-.35.27-.575.63-.675 1.096-.06.3-.206.465-.435.51l-2.52-.315c-.248-.06-.372-.18-.372-.39 0-.046.007-.09.022-.15.247-1.29.855-2.25 1.82-2.88.976-.616 2.1-.975 3.39-1.05h.54c1.65 0 2.957.434 3.888 1.29.135.15.27.3.405.48.12.165.224.314.283.45.075.134.15.33.195.57.06.254.105.42.135.51.03.104.062.3.076.615.01.313.02.493.02.553v5.28c0 .376.06.72.165 1.036.105.313.21.54.315.674l.51.674c.09.136.136.256.136.36 0 .12-.06.226-.18.314-1.2 1.05-1.86 1.62-1.963 1.71-.165.135-.375.15-.63.045a6.062 6.062 0 01-.526-.496l-.31-.347a9.391 9.391 0 01-.317-.42l-.3-.435c-.81.886-1.603 1.44-2.4 1.665-.494.15-1.093.227-1.83.227-1.11 0-2.04-.343-2.76-1.034-.72-.69-1.08-1.665-1.08-2.94l-.05-.076zm3.753-.438c0 .566.14 1.02.425 1.364.285.34.675.512 1.155.512.045 0 .106-.007.195-.02.09-.016.134-.023.166-.023.614-.16 1.08-.553 1.424-1.178.165-.28.285-.58.36-.91.09-.32.12-.59.135-.8.015-.195.015-.54.015-1.005v-.54c-.84 0-1.484.06-1.92.18-1.275.36-1.92 1.17-1.92 2.43l-.035-.02zm9.162 7.027c.03-.06.075-.11.132-.17.362-.243.714-.41 1.05-.5a8.094 8.094 0 011.612-.24c.14-.012.28 0 .41.03.65.06 1.05.168 1.172.33.063.09.099.228.099.39v.15c0 .51-.149 1.11-.424 1.8-.278.69-.664 1.248-1.156 1.68-.073.06-.14.09-.197.09-.03 0-.06 0-.09-.012-.09-.044-.107-.12-.064-.24.54-1.26.806-2.143.806-2.64 0-.15-.03-.27-.087-.344-.145-.166-.55-.257-1.224-.257-.243 0-.533.016-.87.046-.363.045-.7.09-1 .135-.09 0-.148-.014-.18-.044-.03-.03-.036-.047-.02-.077 0-.017.006-.03.02-.063v-.06z"/>',
	);

	/*
	 * Any other link gets a chain-link icon. This used to be the same chain
	 * path drawn filled instead of stroked, which came out as a blob that
	 * read as a pencil -- "edit" -- next to ORCID or Google Scholar.
	 */
	$trustbio_path = $trustbio_paths[ $trustbio_slug ]
		?? '<path fill="none" stroke="' . $trustbio_c . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/>';

	return sprintf(
		'<svg xmlns="http://www.w3.org/2000/svg" width="%s" height="%s" viewBox="0 0 24 24" fill="%s">%s</svg>',
		$trustbio_s,
		$trustbio_s,
		$trustbio_c,
		$trustbio_path
	);
}

/**
 * Return the inline review-date HTML for a specific author on a post.
 *
 * Checks if this author is the designated reviewer for the post, then
 * delegates to TrustBio_Review_Date::render_inline_review(). Returns ''
 * when the author is not the reviewer or no review date is set.
 *
 * @param int    $trustbio_post_id    Post ID.
 * @param int    $trustbio_author_id  TrustBio author ID (not WP user ID).
 * @param string $trustbio_accent_col Accent colour for the icon (hex).
 * @return string HTML or empty string.
 */
/**
 * Build an inline style string for the author box wrapper from saved settings.
 *
 * Only emits styles the user has explicitly configured so CSS-class defaults
 * are not overridden unless the admin actually changed them.
 *
 * @param array $settings Box settings array.
 * @return string Inline CSS or empty string.
 */
function trustbio_build_wrapper_style( array $settings ): string {
	$trustbio_parts = [];

	if ( ! empty( $settings['bg_color'] ) ) {
		$trustbio_parts[] = 'background:' . $settings['bg_color'];
	}

	$trustbio_bs = $settings['border_style'] ?? 'none';
	if ( 'none' !== $trustbio_bs && '' !== $trustbio_bs ) {
		$trustbio_bw = (int) ( $settings['border_width'] ?? 0 );
		$trustbio_bc = $settings['border_color'] ?? '#e5e7eb';
		$trustbio_bt = isset( $settings['border_top'] )    ? (int) $settings['border_top']    : $trustbio_bw;
		$trustbio_br = isset( $settings['border_right'] )  ? (int) $settings['border_right']  : $trustbio_bw;
		$trustbio_bb = isset( $settings['border_bottom'] ) ? (int) $settings['border_bottom'] : $trustbio_bw;
		$trustbio_bl = isset( $settings['border_left'] )   ? (int) $settings['border_left']   : $trustbio_bw;
		if ( $trustbio_bt || $trustbio_br || $trustbio_bb || $trustbio_bl ) {
			$trustbio_parts[] = "border-top:{$trustbio_bt}px {$trustbio_bs} {$trustbio_bc}";
			$trustbio_parts[] = "border-right:{$trustbio_br}px {$trustbio_bs} {$trustbio_bc}";
			$trustbio_parts[] = "border-bottom:{$trustbio_bb}px {$trustbio_bs} {$trustbio_bc}";
			$trustbio_parts[] = "border-left:{$trustbio_bl}px {$trustbio_bs} {$trustbio_bc}";
		}
	}

	$trustbio_brad = (int) ( $settings['border_radius'] ?? 0 );
	if ( $trustbio_brad ) {
		$trustbio_parts[] = "border-radius:{$trustbio_brad}px";
	}

	$trustbio_pad = (int) ( $settings['padding'] ?? 0 );
	if ( $trustbio_pad ) {
		$trustbio_parts[] = "padding:{$trustbio_pad}px";
	}

	// CSS custom properties — allow per-box font and button overrides.
	$trustbio_font_h = $settings['font_heading'] ?? '';
	if ( $trustbio_font_h ) {
		$trustbio_parts[] = '--tb-font-heading:' . $trustbio_font_h;
	}
	$trustbio_font_l = $settings['font_label'] ?? '';
	if ( $trustbio_font_l ) {
		$trustbio_parts[] = '--tb-font-label:' . $trustbio_font_l;
	}
	$trustbio_btn_bg = $settings['btn_color'] ?? '';
	if ( $trustbio_btn_bg ) {
		$trustbio_parts[] = '--tb-btn-bg:' . $trustbio_btn_bg;
	}
	$trustbio_btn_color = $settings['btn_text_color'] ?? '';
	if ( $trustbio_btn_color ) {
		$trustbio_parts[] = '--tb-btn-color:' . $trustbio_btn_color;
	}

	/*
	 * Builder controls that have no markup of their own.
	 *
	 * Avatar shape, box shadow, the social-icon treatment and the label/job
	 * title type scale were all sanitised and saved but never reached the
	 * page -- the layout stylesheet hard-coded each one. They are emitted as
	 * custom properties here instead, because every caller that renders a box
	 * already calls this function: the eight front-end templates and the
	 * builder's own live preview. One source, so the preview cannot drift
	 * from what the visitor sees.
	 *
	 * Each property is consumed in trustbio-public.css as
	 * var( --tb-x, <the value that layout used before >), so a box that never
	 * set the key keeps exactly the appearance it has today.
	 */

	// Avatar shape. Layout fallbacks differ (simple uses 14px), so only
	// override when the box actually carries a choice.
	$trustbio_shape_radius = array(
		'circle'  => '50%',
		'rounded' => '14px',
		'square'  => '0',
	);
	$trustbio_shape = $settings['avatar_shape'] ?? '';
	if ( isset( $trustbio_shape_radius[ $trustbio_shape ] ) ) {
		$trustbio_parts[] = '--tb-avatar-radius:' . $trustbio_shape_radius[ $trustbio_shape ];
	}

	// Avatar size. The slider ran from 40 to 160 and moved nothing but the
	// resolution of the Gravatar fetch; the rendered size was hard-coded per
	// layout.
	$trustbio_avatar_size = (int) ( $settings['avatar_size'] ?? 0 );
	if ( $trustbio_avatar_size ) {
		$trustbio_parts[] = '--tb-avatar-size:' . $trustbio_avatar_size . 'px';
	}

	// Box shadow. Absent means a box saved before the control worked, which
	// should keep its shadow -- so only an explicit false turns it off.
	if ( array_key_exists( 'box_shadow', $settings ) ) {
		$trustbio_parts[] = empty( $settings['box_shadow'] )
			? '--tb-shadow:none'
			: '--tb-shadow:0 30px 60px -30px rgba(20,20,20,.18), 0 8px 20px -10px rgba(20,20,20,.08)';
	}

	// Social icon chrome. The fill itself is an SVG attribute, set by
	// trustbio_social_icon_fill() so the two stay in step.
	$trustbio_icon_style = $settings['icon_style'] ?? '';
	$trustbio_icon_col   = $settings['icon_color'] ?? '#374151';
	if ( 'monochrome' === $trustbio_icon_style ) {
		$trustbio_parts[] = '--tb-icon-bg:' . $trustbio_icon_col;
		$trustbio_parts[] = '--tb-icon-border:0 solid transparent';
	} elseif ( 'outline' === $trustbio_icon_style ) {
		$trustbio_parts[] = '--tb-icon-bg:transparent';
		$trustbio_parts[] = '--tb-icon-border:1.5px solid #e5e7eb';
	} elseif ( 'color' === $trustbio_icon_style ) {
		$trustbio_parts[] = '--tb-icon-bg:#ece8e1';
		$trustbio_parts[] = '--tb-icon-border:0 solid transparent';
	}

	$trustbio_icon_size = (int) ( $settings['icon_size'] ?? 0 );
	if ( $trustbio_icon_size ) {
		$trustbio_parts[] = '--tb-icon-size:' . $trustbio_icon_size . 'px';
		// The chip grows with the glyph, as the builder preview always drew it.
		$trustbio_parts[] = '--tb-icon-chip:' . ( $trustbio_icon_size + 17 ) . 'px';
	}

	// Category label (the kicker / role line) and job title.
	$trustbio_label_color = $settings['label_color'] ?? '';
	if ( $trustbio_label_color ) {
		$trustbio_parts[] = '--tb-label-color:' . $trustbio_label_color;
	}
	$trustbio_label_size = (int) ( $settings['label_size'] ?? 0 );
	if ( $trustbio_label_size ) {
		$trustbio_parts[] = '--tb-label-size:' . $trustbio_label_size . 'px';
	}
	$trustbio_label_weight = $settings['label_weight'] ?? '';
	if ( $trustbio_label_weight ) {
		$trustbio_parts[] = '--tb-label-weight:' . $trustbio_label_weight;
	}
	$trustbio_jobtitle_size = (int) ( $settings['jobtitle_size'] ?? 0 );
	if ( $trustbio_jobtitle_size ) {
		$trustbio_parts[] = '--tb-jobtitle-size:' . $trustbio_jobtitle_size . 'px';
	}

	return implode( ';', $trustbio_parts );
}

/**
 * Fill colour for a social glyph, given the box's icon settings.
 *
 * Kept apart from the CSS custom properties because the fill is an attribute
 * on the SVG itself. Monochrome inverts: the chip takes the chosen colour and
 * the glyph goes white, which is the only style where icon_color is not the
 * glyph colour.
 *
 * @param array $settings Box settings.
 * @return string Hex colour.
 */
function trustbio_social_icon_fill( array $settings ): string {
	$trustbio_color = ( $settings['icon_color'] ?? '' ) ?: '#374151';
	return 'monochrome' === ( $settings['icon_style'] ?? '' ) ? '#ffffff' : $trustbio_color;
}

/**
 * Apply bio character limit to a bio string.
 *
 * Strips HTML tags, then truncates to $limit characters if $limit > 0.
 * Returns the original bio unchanged when $limit is 0 (no limit).
 *
 * @param string $bio   Raw bio text (may contain HTML).
 * @param int    $limit Maximum character count. 0 = no limit.
 * @return string Truncated plain-text bio, or original bio when limit is 0.
 */
function trustbio_apply_bio_limit( string $bio, int $limit ): string {
	if ( $limit <= 0 || '' === $bio ) {
		return $bio;
	}
	$plain = wp_strip_all_tags( $bio );
	if ( mb_strlen( $plain ) > $limit ) {
		return mb_substr( $plain, 0, $limit ) . '…';
	}
	return $plain;
}

/**
 * Check if a TrustBio feature module is enabled.
 *
 * Returns true when the option has never been set (backward-compatible default = all on),
 * or when the feature slug appears in the stored enabled-features array.
 *
 * @param string $trustbio_feature Feature slug.
 * @return bool
 */
function trustbio_feature_enabled( string $trustbio_feature ): bool {
	$trustbio_stored = get_option( 'trustbio_enabled_features', null );
	if ( null === $trustbio_stored ) {
		return true; // Option not set yet → all features on for existing installs.
	}
	return in_array( $trustbio_feature, (array) $trustbio_stored, true );
}

function trustbio_get_inline_review_html( int $trustbio_post_id, int $trustbio_author_id, string $trustbio_accent_col = '#6b7280' ): string {
	if ( ! $trustbio_post_id || ! $trustbio_author_id ) {
		return '';
	}
	$trustbio_reviewer_id = (int) get_post_meta( $trustbio_post_id, TrustBio_Review_Date::META_REVIEWER, true );
	if ( $trustbio_reviewer_id !== $trustbio_author_id ) {
		return '';
	}
	$trustbio_review = new TrustBio_Review_Date();
	return $trustbio_review->render_inline_review( $trustbio_post_id, $trustbio_accent_col );
}
