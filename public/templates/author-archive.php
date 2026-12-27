<?php
/**
 * TrustBio — Default Author Archive Template
 *
 * Theme override hierarchy:
 *   1. {theme}/trustbio-author-{slug}.php
 *   2. {theme}/trustbio-author.php
 *   3. This file (plugin default)
 *
 * Available variables:
 *   $trustbio_author — TrustBio author object (all DB columns)
 *
 * @package TrustBio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- intentional template variable
$trustbio_author = $GLOBALS['trustbio_archive_author'] ?? null;
if ( ! $trustbio_author ) {
	wp_die( esc_html__( 'Author not found.', 'trustbio' ) );
}

$trustbio_avatar_url   = trustbio_get_avatar_url( $trustbio_author, 160 );
$trustbio_author_url   = trustbio_get_author_url( $trustbio_author );
$trustbio_per_page     = (int) get_option( 'trustbio_archive_per_page', 10 );
$trustbio_current_page = max( 1, (int) get_query_var( 'paged', 1 ) );

// What they wrote and what they reviewed are listed, and counted, apart.
$trustbio_by_role = TrustBio_Contribution_Counter::get_post_ids_by_role( (int) $trustbio_author->id );

/*
 * Social links.
 *
 * Social-ness is the is_social column on the field, which is what
 * trustbio_get_fields( true ) reads. This template filtered on
 * af.field_type = 'social' instead -- a type no field has ever had, the
 * types being 'link' and 'text' -- so the query matched nothing and the
 * archive rendered no social links at all. Going through the helper also
 * means the trustbio_social_fields filter applies here, as it already did
 * in the author box.
 */
$trustbio_social_fields = array();
$trustbio_social_labels = array();
$trustbio_field_values  = trustbio_get_author_field_values( (int) $trustbio_author->id );
foreach ( trustbio_get_fields( true ) as $trustbio_field ) {
	$trustbio_slug = (string) ( $trustbio_field->slug ?? '' );
	if ( '' === $trustbio_slug || empty( $trustbio_field_values[ $trustbio_slug ] ) ) {
		continue;
	}
	$trustbio_social_fields[ $trustbio_slug ] = $trustbio_field_values[ $trustbio_slug ];
	$trustbio_social_labels[ $trustbio_slug ] = (string) ( $trustbio_field->label ?? '' );
}

// Credential badges.
$trustbio_badges_html = TrustBio_Credentials::render_badges( (int) $trustbio_author->id );

// Category label — find the primary category this author is most commonly assigned as.
$trustbio_counts   = TrustBio_Contribution_Counter::get_counts( (int) $trustbio_author->id );
$trustbio_top_cat  = null;
if ( ! empty( $trustbio_counts ) ) {
	arsort( $trustbio_counts );
	$trustbio_top_cat_id = (int) array_key_first( $trustbio_counts );
	if ( $trustbio_top_cat_id > 0 ) {
		$trustbio_top_cat = trustbio_get_category( $trustbio_top_cat_id );
	}
}
$trustbio_role_label = $trustbio_top_cat
	? ( $trustbio_top_cat->display_label ?: $trustbio_top_cat->singular )
	: '';

// The verb for each list: the contribution verb of the author's most used
// category of that kind ("Written", "Fact-checked"), else a plain default.
$trustbio_verbs = array(
	'written'  => __( 'Written', 'trustbio' ),
	'reviewed' => __( 'Reviewed', 'trustbio' ),
);
$trustbio_verb_set = array();
foreach ( array_keys( $trustbio_counts ) as $trustbio_cat_id ) {
	$trustbio_cat = $trustbio_cat_id ? trustbio_get_category( (int) $trustbio_cat_id ) : null;
	if ( ! $trustbio_cat || empty( $trustbio_cat->contribution_verb ) ) {
		continue;
	}
	$trustbio_kind = 'reviewedBy' === $trustbio_cat->schema_prop ? 'reviewed' : 'written';
	if ( empty( $trustbio_verb_set[ $trustbio_kind ] ) ) {
		$trustbio_verbs[ $trustbio_kind ]     = $trustbio_cat->contribution_verb;
		$trustbio_verb_set[ $trustbio_kind ] = true;
	}
}

$trustbio_noun        = get_option( 'trustbio_contribution_noun', __( 'article', 'trustbio' ) );
$trustbio_noun_plural = get_option( 'trustbio_contribution_noun_plural', __( 'articles', 'trustbio' ) );

/*
 * The lists. The first one with posts is paginated; the reviewed list,
 * when it comes second, shows its latest posts on the first page only.
 */
$trustbio_sections = array();
foreach ( array( 'written', 'reviewed' ) as $trustbio_kind ) {
	if ( empty( $trustbio_by_role[ $trustbio_kind ] ) ) {
		continue;
	}
	$trustbio_paged = empty( $trustbio_sections );
	if ( ! $trustbio_paged && $trustbio_current_page > 1 ) {
		continue;
	}
	$trustbio_sections[] = array(
		'heading'  => sprintf(
			/* translators: 1: verb e.g. "Written" or "Reviewed"  2: author name */
			__( '%1$s by %2$s', 'trustbio' ),
			$trustbio_verbs[ $trustbio_kind ],
			$trustbio_author->display_name
		),
		'query'    => TrustBio_Author_Archive::get_author_posts(
			(int) $trustbio_author->id,
			$trustbio_paged ? $trustbio_current_page : 1,
			$trustbio_per_page,
			$trustbio_kind
		),
		'paginate' => $trustbio_paged,
	);
}

// Social icons come from trustbio_get_social_svg(), the same set the author
// box draws, so the two cannot drift apart again.

TrustBio_Author_Archive::open_page();
?>

<div class="tba-page">

	<?php
	// ── HERO SECTION ─────────────────────────────────────────────
	?>
	<div class="tba-hero">
		<div class="tba-hero__inner">

			<?php // Avatar with floating credential badges. ?>
			<div class="tba-hero__avatar-wrap">
				<img
					src="<?php echo esc_url( $trustbio_avatar_url ); ?>"
					alt="<?php echo esc_attr( $trustbio_author->display_name ); ?>"
					class="tba-hero__avatar"
					width="120" height="120"
					loading="eager"
				>
				<?php if ( $trustbio_role_label ) : ?>
					<span class="tba-hero__role-pill"><?php echo esc_html( $trustbio_role_label ); ?></span>
				<?php endif; ?>
			</div>

			<?php // Main identity block. ?>
			<div class="tba-hero__identity">

				<h1 class="tba-hero__name">
					<?php echo esc_html( $trustbio_author->display_name ); ?>
					<?php if ( $trustbio_author->credentials ) : ?>
						<span class="tba-hero__credentials"><?php echo esc_html( $trustbio_author->credentials ); ?></span>
					<?php endif; ?>
				</h1>

				<?php if ( $trustbio_author->job_title ) : ?>
					<p class="tba-hero__job"><?php echo esc_html( $trustbio_author->job_title ); ?></p>
				<?php endif; ?>

				<?php // Credential badges (Phase 11). ?>
				<?php if ( $trustbio_badges_html ) : ?>
					<div class="tba-hero__badges">
						<?php echo $trustbio_badges_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render_badges() ?>
					</div>
				<?php endif; ?>

				<?php // Contribution counts, written and reviewed apart. ?>
				<?php
				foreach ( array( 'written', 'reviewed' ) as $trustbio_kind ) :
					$trustbio_n = count( $trustbio_by_role[ $trustbio_kind ] );
					if ( ! $trustbio_n ) {
						continue;
					}
					?>
				<p class="tba-hero__stat">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><?php if ( 'reviewed' === $trustbio_kind ) : ?><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/><?php else : ?><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/><?php endif; ?></svg>
					<?php echo esc_html( $trustbio_verbs[ $trustbio_kind ] . ' ' . number_format_i18n( $trustbio_n ) . ' ' . ( 1 === $trustbio_n ? $trustbio_noun : $trustbio_noun_plural ) ); ?>
				</p>
				<?php endforeach; ?>

				<?php // Bio. ?>
				<?php if ( $trustbio_author->bio ) : ?>
					<div class="tba-hero__bio">
						<?php echo wp_kses_post( $trustbio_author->bio ); ?>
					</div>
				<?php endif; ?>

				<?php // Social links. ?>
				<?php if ( ! empty( $trustbio_social_fields ) ) : ?>
					<div class="tba-hero__social">
						<?php foreach ( $trustbio_social_fields as $trustbio_slug => $trustbio_val ) : ?>
							<?php
							$trustbio_href = trustbio_profile_url( $trustbio_slug, (string) $trustbio_val );
							if ( '' === $trustbio_href ) {
								continue;
							}
							$trustbio_label = '' !== ( $trustbio_social_labels[ $trustbio_slug ] ?? '' ) ? $trustbio_social_labels[ $trustbio_slug ] : ucfirst( str_replace( '_', ' ', $trustbio_slug ) );
							?>
							<a
								href="<?php echo esc_url( $trustbio_href ); ?>"
								class="tba-hero__social-link"
								target="_blank"
								rel="noopener noreferrer nofollow"
								aria-label="<?php echo esc_attr( $trustbio_label ); ?>"
								title="<?php echo esc_attr( $trustbio_label ); ?>"
							>
								<?php
								echo trustbio_get_social_svg( $trustbio_slug, 15, 'currentColor' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hardcoded SVG path data, attributes escaped in trustbio_get_social_svg()
								?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

			</div><!-- .tba-hero__identity -->
		</div><!-- .tba-hero__inner -->
	</div><!-- .tba-hero -->

	<?php
	/**
	 * Fires on the author archive between the hero and the post list.
	 *
	 * The place for an add-on to put a block of its own about this
	 * author. Before this existed the only way in was to buffer the
	 * whole template and splice markup into it by string match, which
	 * broke silently the moment a theme overrode the template.
	 *
	 * @since 1.0.1
	 * @param object $trustbio_author The author being shown, all DB columns.
	 */
	do_action( 'trustbio_archive_after_hero', $trustbio_author );
	?>

	<?php
	// ── POSTS SECTION ────────────────────────────────────────────
	?>
	<div class="tba-posts">
		<div class="tba-posts__inner">

			<?php foreach ( $trustbio_sections as $trustbio_section ) : ?>

				<h2 class="tba-posts__heading"><?php echo esc_html( $trustbio_section['heading'] ); ?></h2>

				<div class="tba-grid">
					<?php while ( $trustbio_section['query']->have_posts() ) : $trustbio_section['query']->the_post(); ?>

						<article class="tba-card" id="post-<?php the_ID(); ?>">

							<?php // Featured image. ?>
							<?php if ( has_post_thumbnail() ) : ?>
								<a href="<?php the_permalink(); ?>" class="tba-card__thumb" tabindex="-1" aria-hidden="true">
									<?php the_post_thumbnail( 'medium_large', array(
										'class'   => 'tba-card__img',
										'loading' => 'lazy',
										'alt'     => get_the_title(),
									) ); ?>
								</a>
							<?php else : ?>
								<div class="tba-card__thumb tba-card__thumb--placeholder" aria-hidden="true">
									<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9l4-4 4 4 4-6 4 4"/><circle cx="8.5" cy="13.5" r="1.5"/></svg>
								</div>
							<?php endif; ?>

							<div class="tba-card__body">

								<?php // Category pill. ?>
								<?php
								$trustbio_cats = get_the_category();
								if ( ! empty( $trustbio_cats ) ) :
								?>
									<span class="tba-card__cat"><?php echo esc_html( $trustbio_cats[0]->name ); ?></span>
								<?php endif; ?>

								<?php // Title. ?>
								<h3 class="tba-card__title">
									<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
								</h3>

								<?php // Excerpt. ?>
								<?php if ( has_excerpt() || get_the_excerpt() ) : ?>
									<p class="tba-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 18, '…' ) ); ?></p>
								<?php endif; ?>

								<?php // Footer: date + read time. ?>
								<div class="tba-card__footer">
									<time class="tba-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
										<?php echo esc_html( get_the_date() ); ?>
									</time>
									<?php
									$trustbio_words    = str_word_count( wp_strip_all_tags( get_the_content() ) );
									$trustbio_read_min = max( 1, (int) ceil( $trustbio_words / 200 ) );
									?>
									<span class="tba-card__read-time">
										<?php
										/* translators: %d: estimated minutes to read */
										echo esc_html( sprintf( _n( '%d min read', '%d min read', $trustbio_read_min, 'trustbio' ), $trustbio_read_min ) );
										?>
									</span>
								</div>

							</div><!-- .tba-card__body -->
						</article><!-- .tba-card -->

					<?php endwhile; ?>
				</div><!-- .tba-grid -->

				<?php
				// ── PAGINATION ────────────────────────────────────────
				if ( $trustbio_section['paginate'] ) {
					$trustbio_big = 999999999;
					echo wp_kses_post( paginate_links( array(
						'base'               => str_replace( $trustbio_big, '%#%', esc_url( get_pagenum_link( $trustbio_big ) ) ),
						'format'             => '?paged=%#%',
						'current'            => $trustbio_current_page,
						'total'              => $trustbio_section['query']->max_num_pages,
						'prev_text'          => '&larr; ' . __( 'Older', 'trustbio' ),
						'next_text'          => __( 'Newer', 'trustbio' ) . ' &rarr;',
						'type'               => 'list',
						'before_page_number' => '<span class="screen-reader-text">' . __( 'Page', 'trustbio' ) . ' </span>',
					) ) );
				}
				wp_reset_postdata();
				?>

			<?php endforeach; ?>

			<?php if ( empty( $trustbio_sections ) ) : ?>

				<div class="tba-empty">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
						<rect x="8" y="12" width="48" height="40" rx="4"/>
						<path d="M8 22h48M22 12v10M42 12v10"/>
					</svg>
					<p><?php esc_html_e( 'No published posts yet.', 'trustbio' ); ?></p>
				</div>

			<?php endif; ?>

		</div><!-- .tba-posts__inner -->
	</div><!-- .tba-posts -->

</div><!-- .tba-page -->

<?php TrustBio_Author_Archive::close_page(); ?>
