<?php
/**
 * TrustBio demo content.
 *
 * One seed, two targets: tools/build-blueprint.php embeds this file in the
 * WordPress.org Live Preview blueprint, and a public demo site can require it
 * from a one-off setup plugin. Define TRUSTBIO_DEMO_PUBLIC as true first for
 * an anonymous audience: the start page then drops its admin links.
 *
 * Everything here is fictional. "Northwind Health" is not a real publication,
 * the six people do not exist, and every credential number is a documented
 * example value or a made-up one. The articles carry a line saying so.
 *
 * Rules this file keeps (see the wp-plugin-directory-guidelines skill):
 * idempotent, guarded on the plugin's own classes, never fatal, https URLs
 * only, and every download has a fallback.
 *
 * Not shipped: /tools is in .distignore.
 *
 * @package TrustBio
 */

// Playground's runPHP step is a bare script; a setup plugin already has WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	require_once '/wordpress/wp-load.php';
}

trustbio_demo_seed();

/**
 * Build the demo. Safe to call twice: the second call returns at once.
 *
 * @return void
 */
function trustbio_demo_seed() {
	if ( get_option( 'trustbio_demo_seeded' ) ) {
		return;
	}
	if ( ! function_exists( 'trustbio_get_author' ) || ! defined( 'TRUSTBIO_PLUGIN_DIR' ) ) {
		return; // The plugin did not load. An empty site beats a fatal.
	}
	// The activator is only loaded inside the activation hook; load it the same way.
	if ( ! class_exists( 'TrustBio_Activator' ) && is_readable( TRUSTBIO_PLUGIN_DIR . 'includes/class-activator.php' ) ) {
		require_once TRUSTBIO_PLUGIN_DIR . 'includes/class-activator.php';
	}
	if ( ! class_exists( 'TrustBio_Activator' ) ) {
		return;
	}

	global $wpdb;
	$public = defined( 'TRUSTBIO_DEMO_PUBLIC' ) && TRUSTBIO_DEMO_PUBLIC;

	// runPHP has no logged-in user; inserting block markup needs one.
	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		if ( $admins ) {
			wp_set_current_user( (int) $admins[0] );
		}
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/taxonomy.php'; // wp_create_category().

	// A fatal in runPHP leaves no trace in the preview. Keep one where a
	// developer can find it: the trustbio_demo_error option.
	register_shutdown_function(
		static function () {
			$e = error_get_last();
			if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) ) {
				update_option( 'trustbio_demo_error', $e['message'] . ' @ line ' . $e['line'], false );
			}
		}
	);

	// The activation hook may not have run. activate() only adds what is missing.
	if ( TrustBio_Activator::missing_tables() ) {
		TrustBio_Activator::activate();
	}
	if ( TrustBio_Activator::missing_tables() ) {
		return;
	}

	$p = $wpdb->prefix;

	// Pretty permalinks, so /authors/<slug>/ resolves. Set the structure before
	// flushing, or the flush writes the old rules.
	$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );

	// ------------------------------------------------------------ categories
	$cat = array();
	foreach ( $wpdb->get_results( "SELECT id, slug FROM {$p}trustbio_author_categories" ) as $row ) {
		$cat[ $row->slug ] = (int) $row->id;
	}
	if ( ! isset( $cat['author'], $cat['reviewer'], $cat['medical-reviewer'] ) ) {
		return;
	}
	// A name for the finance and legal reviewer that is not "medical".
	$wpdb->update(
		"{$p}trustbio_author_categories",
		array( 'display_label' => 'Fact-checked By' ),
		array( 'id' => $cat['reviewer'] )
	);

	// Profile fields shown on the demo. ORCID and Google Scholar are left out for
	// now: 1.0.1 has no icon for them and draws a pencil, which reads as "edit".
	$wpdb->query( "UPDATE {$p}trustbio_author_fields SET is_active = 1 WHERE slug IN ('orcid','google_scholar','x_twitter','twitter','linkedin')" );
	$field = array();
	foreach ( $wpdb->get_results( "SELECT id, slug FROM {$p}trustbio_author_fields" ) as $row ) {
		$field[ $row->slug ] = (int) $row->id;
	}

	// -------------------------------------------------------------- people
	// Reviewers leave the free-text Credentials field empty. In 1.0.1 the review
	// bar prints that field and the badge labels side by side without removing
	// duplicates ("RN, MS, RN, MS"). Fill it again once that is fixed.
	$people = array(
		'maya-chen'     => array(
			'name'   => 'Dr. Maya Chen',
			'cat'    => 'author',
			'title'  => 'Board-certified internist',
			'creds'  => 'MD',
			'bio'    => 'Maya Chen is an internist who writes about blood pressure, diabetes and the everyday side of long-term conditions. She has spent twelve years in primary care.',
			'social' => array( 'linkedin' => 'maya-chen-md-example', 'twitter' => 'mayachen_example' ),
			'badges' => array(
				array( 'md', 'Doctor of Medicine', 'Example State Medical Board', 'MD-48213', '-12 years', '+2 years' ),
				array( 'npi', 'National Provider Identifier', 'NPPES', '1234567893', '', '' ),
			),
		),
		'jordan-ellis'  => array(
			'name'   => 'Jordan Ellis',
			'cat'    => 'medical-reviewer',
			'title'  => 'Nurse educator and clinical reviewer',
			'creds'  => '', // Reviewers: see the note above $people.
			'bio'    => 'Jordan Ellis is a registered nurse and nurse educator. They check every clinical article against current guidance before it is published.',
			'social' => array( 'linkedin' => 'jordan-ellis-rn-example' ),
			'badges' => array(
				array( 'rn', 'Registered Nurse', 'Example Board of Nursing', 'RN-90311', '-9 years', '+1 year' ),
				array( 'ms', 'MS, Nursing Education', 'Example State University', '', '-4 years', '' ),
			),
		),
		'samuel-okafor' => array(
			'name'   => 'Dr. Samuel Okafor',
			'cat'    => 'medical-reviewer',
			'title'  => 'Clinical pharmacist',
			'creds'  => '',
			'bio'    => 'Samuel Okafor is a clinical pharmacist who reviews anything that mentions a medicine: doses, interactions and what to ask before you start.',
			'social' => array( 'linkedin' => 'samuel-okafor-example' ),
			'badges' => array(
				array( 'custom', 'PharmD (Doctor of Pharmacy)', 'Example College of Pharmacy', '', '-10 years', '' ),
				array( 'verified', 'Licensed Pharmacist', 'Example Board of Pharmacy', 'RPH-55120', '-10 years', '+1 year' ),
			),
		),
		'priya-nair'    => array(
			'name'   => 'Priya Nair',
			'cat'    => 'author',
			'title'  => 'Registered dietitian',
			'creds'  => 'RD, MS',
			'bio'    => 'Priya Nair is a registered dietitian. She writes practical guides to food labels, meal planning and eating well on a budget.',
			'social' => array( 'linkedin' => 'priya-nair-rd-example' ),
			'badges' => array(
				array( 'custom', 'RD (Registered Dietitian)', 'Example Commission on Dietetic Registration', 'RD-772104', '-7 years', '+3 years' ),
				array( 'ms', 'MS, Clinical Nutrition', 'Example University', '', '-8 years', '' ),
			),
		),
		'daniel-brooks' => array(
			'name'   => 'Daniel Brooks',
			'cat'    => 'author',
			'title'  => 'Certified financial planner',
			'creds'  => 'CFP',
			'bio'    => 'Daniel Brooks is a financial planner who writes about the money side of health: insurance, emergency funds and planning ahead.',
			'social' => array( 'linkedin' => 'daniel-brooks-cfp-example' ),
			'badges' => array(
				array( 'cfp', 'Certified Financial Planner', 'Example Planning Standards Board', 'CFP-204118', '-6 years', '+1 year' ),
			),
		),
		'elena-vasquez' => array(
			'name'   => 'Elena Vasquez',
			'cat'    => 'reviewer',
			'title'  => 'Estate planning attorney',
			'creds'  => '',
			'bio'    => 'Elena Vasquez is an attorney who fact-checks anything with a legal angle, from wills and powers of attorney to patient rights.',
			'social' => array( 'linkedin' => 'elena-vasquez-jd-example' ),
			'badges' => array(
				array( 'jd', 'Juris Doctor', 'Example School of Law', '', '-15 years', '' ),
				array( 'esq', 'Licensed Attorney', 'Example State Bar', 'BAR-381927', '-14 years', '+1 year' ),
			),
		),
	);

	$author = array();
	$order  = 0;
	foreach ( $people as $slug => $person ) {
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}trustbio_authors WHERE slug = %s", $slug ) );
		if ( $existing ) {
			$author[ $slug ] = (int) $existing;
			continue;
		}

		$wpdb->insert(
			"{$p}trustbio_authors",
			array(
				'author_type'  => 'guest',
				'display_name' => $person['name'],
				'slug'         => $slug,
				'email'        => $slug . '@example.com',
				'website'      => 'https://example.com/' . $slug,
				'job_title'    => $person['title'],
				'credentials'  => $person['creds'],
				'bio'          => $person['bio'],
				'category_id'  => $cat[ $person['cat'] ],
				'is_active'    => 1,
			)
		);
		$id              = (int) $wpdb->insert_id;
		$author[ $slug ] = $id;
		if ( ! $id ) {
			continue;
		}

		// Avatar: our own initials image from the public repo, or none at all.
		$attach = trustbio_demo_sideload(
			'https://raw.githubusercontent.com/rayetun/trustbio/main/tools/demo-assets/avatars/' . $slug . '.jpg',
			$slug . '.jpg',
			$person['name']
		);
		if ( $attach ) {
			$wpdb->update( "{$p}trustbio_authors", array( 'avatar_attach_id' => $attach ), array( 'id' => $id ) );
		}

		foreach ( $person['social'] as $field_slug => $value ) {
			if ( isset( $field[ $field_slug ] ) ) {
				$wpdb->replace(
					"{$p}trustbio_author_field_values",
					array( 'author_id' => $id, 'field_id' => $field[ $field_slug ], 'value' => $value )
				);
			}
		}

		$sort = 0;
		foreach ( $person['badges'] as $b ) {
			$wpdb->insert(
				"{$p}trustbio_author_credentials",
				array(
					'author_id'        => $id,
					'badge_type'       => $b[0],
					'credential_name'  => $b[1],
					'issuing_body'     => $b[2],
					'license_number'   => $b[3],
					'issue_date'       => $b[4] ? gmdate( 'Y-m-d', strtotime( $b[4] ) ) : null,
					'expiry_date'      => $b[5] ? gmdate( 'Y-m-d', strtotime( $b[5] ) ) : null,
					'verification_url' => 'https://example.com/verify/' . strtolower( $b[3] ? $b[3] : $slug . '-' . $b[0] ),
					'show_badge'       => 1,
					'show_in_schema'   => 1,
					'sort_order'       => $sort++,
				)
			);
		}

		trustbio_clear_author_cache( $id );
		++$order;
	}

	// ----------------------------------------------------------- author boxes
	$box_default = (int) $wpdb->get_var( "SELECT id FROM {$p}trustbio_author_boxes WHERE is_default = 1 ORDER BY id LIMIT 1" );
	$settings    = (string) $wpdb->get_var( $wpdb->prepare( "SELECT settings FROM {$p}trustbio_author_boxes WHERE id = %d", $box_default ) );
	$boxes       = array( 'byline' => $box_default );
	// The free plugin's four layouts. The others belong to TrustBio Pro and
	// stay out of the free plugin's demo (Guideline 5).
	$extra = array(
		'quote'          => 'Quote Card',
		'minimal-inline' => 'Minimal Inline',
		'simple'         => 'Card Simple',
	);
	foreach ( $extra as $layout => $title ) {
		$found = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$p}trustbio_author_boxes WHERE layout = %s LIMIT 1", $layout ) );
		if ( ! $found ) {
			$wpdb->insert(
				"{$p}trustbio_author_boxes",
				array(
					'title'      => $title,
					'layout'     => $layout,
					'box_type'   => 'default',
					'is_default' => 0,
					'settings'   => $settings,
				)
			);
			$found = $wpdb->insert_id;
		}
		$boxes[ $layout ] = (int) $found;
	}

	// A second review bar, so the Review Bars screen has a choice to show.
	$bar_minimal = (int) $wpdb->get_var( "SELECT id FROM {$p}trustbio_review_bars WHERE layout = 'minimal' LIMIT 1" );
	if ( ! $bar_minimal ) {
		$wpdb->insert(
			"{$p}trustbio_review_bars",
			array(
				'title'      => 'Minimal Line',
				'layout'     => 'minimal',
				'is_default' => 0,
				'settings'   => wp_json_encode( array( 'accent_color' => '#0e7490', 'label_text' => '', 'show_credentials' => 1, 'show_icon' => 1 ) ),
			)
		);
		$bar_minimal = (int) $wpdb->insert_id;
	}

	// A publication reviews its articles, not its About page.
	update_option( 'trustbio_enabled_post_types', array( 'post' ) );

	// Show the review both as a bar above the article and inside the reviewer's box.
	update_option( 'trustbio_review_display', 'both' );

	// The theme prints its own "Written by <WordPress user>". Make that user
	// the publication rather than "admin".
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
	if ( $admins && 'admin' === $admins[0]->display_name ) {
		wp_update_user( array( 'ID' => $admins[0]->ID, 'display_name' => 'Northwind Health', 'nickname' => 'Northwind Health', 'first_name' => 'Northwind', 'last_name' => 'Health' ) );
	}

	// ------------------------------------------------------------- articles
	foreach ( array( 'hello-world', 'sample-page' ) as $old ) {
		$o = get_page_by_path( $old, OBJECT, array( 'post', 'page' ) );
		if ( $o ) {
			wp_delete_post( $o->ID, true );
		}
	}

	$health_cat = wp_create_category( 'Health' );
	$money_cat  = wp_create_category( 'Money and law' );
	$note       = trustbio_demo_p( '<em>A sample article for the TrustBio demo. Northwind Health and the people on this site are fictional. This is not medical, financial or legal advice.</em>' );

	$articles = array(
		array(
			'slug'     => 'how-to-read-your-blood-pressure-numbers',
			'title'    => 'How to read your blood pressure numbers',
			'cat'      => $health_cat,
			'ago'      => 34,
			'reviewed' => 6,
			'box'      => 'byline',
			'bar'      => 0,
			'photo'    => array( 'https://pd.w.org/2025/07/5856884ae1cbfe477.36184436-1536x1024.jpg', 'A runner on a beach at low tide' ),
			'people'   => array( array( 'maya-chen', 'author' ), array( 'jordan-ellis', 'medical-reviewer' ) ),
			'body'     => array(
				'p:A blood pressure reading has two numbers. The top one, systolic pressure, is the force in your arteries while your heart beats. The bottom one, diastolic pressure, is the pressure while your heart rests between beats.',
				'h:What the categories mean',
				'l:Normal: under 120 and under 80|Elevated: 120 to 129, and under 80|High, stage 1: 130 to 139, or 80 to 89|High, stage 2: 140 or higher, or 90 or higher',
				'p:One reading is a snapshot. Blood pressure moves with stress, caffeine, a full bladder and the time of day, so decisions are made on an average of several readings taken on different days.',
				'h:Getting a reading you can trust',
				'l:Sit quietly for five minutes first, with your back supported and feet flat|Rest your arm at heart height on a table|Use a cuff that fits: too small reads high|Take two readings a minute apart and write both down',
				'p:If your home readings are regularly high, bring your log to your next appointment. It tells your clinician far more than a single number taken in the surgery.',
			),
		),
		array(
			'slug'     => 'questions-to-ask-before-starting-a-new-medicine',
			'title'    => 'Five questions to ask before starting a new medicine',
			'cat'      => $health_cat,
			'ago'      => 21,
			'reviewed' => 3,
			'box'      => 'quote',
			'bar'      => 0,
			'photo'    => array( 'https://pd.w.org/2026/04/13269d6741eadde82.22365002-1536x1024.jpg', 'Two open hands, each holding a capsule' ),
			'people'   => array( array( 'jordan-ellis', 'author' ), array( 'samuel-okafor', 'medical-reviewer' ) ),
			'body'     => array(
				'p:A new prescription comes with a leaflet, but the most useful information usually comes from asking. These five questions take two minutes at the pharmacy counter.',
				'l:What is it for, and how will I know it is working?|How and when should I take it, and with or without food?|What should I do if I miss a dose?|Which side effects are common, and which mean I should call someone?|Does it interact with anything else I take, including supplements?',
				'p:Bring a list of everything you take, including vitamins and herbal products. Interactions with supplements are easy to miss because people rarely think of them as medicines.',
			),
		),
		array(
			'slug'     => 'a-dietitians-guide-to-food-labels',
			'title'    => "A dietitian's guide to reading food labels",
			'cat'      => $health_cat,
			'ago'      => 15,
			'reviewed' => 15,
			'box'      => 'simple',
			'bar'      => 0,
			'photo'    => array( 'https://pd.w.org/2026/11/6856b0d1343d36ee5.42089694-1536x1152.jpeg', 'A plate of roasted vegetables beside a main course' ),
			'people'   => array( array( 'priya-nair', 'author' ), array( 'maya-chen', 'medical-reviewer' ) ),
			'body'     => array(
				'p:Food labels are built around a serving size, and that is the first thing to check. If the label describes half a cup and you eat a full cup, every number on it doubles.',
				'h:Three numbers worth a look',
				'l:Fibre: more is usually better, and most people eat too little|Added sugars: listed separately from natural sugars on many labels|Sodium: packaged and restaurant food supply most of what we eat',
				'p:The ingredients list runs from most to least by weight. When a form of sugar appears near the top, or several different sugars appear further down, the product is sweeter than it looks.',
			),
		),
		array(
			'slug'     => 'sleep-and-blood-sugar',
			'title'    => 'Sleep and blood sugar: what the research says',
			'cat'      => $health_cat,
			'ago'      => 9,
			'reviewed' => 2,
			'box'      => 'byline',
			'bar'      => 0,
			'photo'    => array( 'https://pd.w.org/2026/05/1276a00258120ad17.48098578-1536x1152.jpeg', 'A tidy bedroom with a made bed and blinds half closed' ),
			'people'   => array( array( 'maya-chen', 'author' ), array( 'priya-nair', 'author' ), array( 'samuel-okafor', 'medical-reviewer' ) ),
			'body'     => array(
				'p:Short or broken sleep makes the body less responsive to insulin the next day, which nudges blood sugar upward. Studies that restrict sleep in healthy volunteers see the effect within days.',
				'p:The reverse holds too. Better sleep is linked with steadier blood sugar, and regular sleep and wake times seem to matter as well as the total hours.',
				'h:Small changes that help',
				'l:Keep the same wake-up time on weekdays and weekends|Get daylight early in the day|Move the last large meal a few hours before bed|Treat snoring with pauses in breathing as a reason to see a clinician',
			),
		),
		array(
			'slug'     => 'building-an-emergency-fund-for-medical-bills',
			'title'    => 'Building an emergency fund for medical bills',
			'cat'      => $money_cat,
			'ago'      => 27,
			'reviewed' => 11,
			'box'      => 'minimal-inline',
			'bar'      => 'minimal',
			'photo'    => array( 'https://pd.w.org/2022/11/799636f689f73b9e3.84133754-1536x1024.jpg', 'Folded banknotes on a wooden table' ),
			'people'   => array( array( 'daniel-brooks', 'author' ), array( 'elena-vasquez', 'reviewer' ) ),
			'body'     => array(
				'p:An unexpected bill is one of the most common reasons people borrow at high interest. A dedicated fund, even a small one, turns a crisis into an inconvenience.',
				'l:Start with one month of essential costs, then build towards three|Keep it in an easy-access account that is separate from everyday spending|Check what your insurance leaves you to pay: the deductible is a sensible first target',
				'p:Automating a small transfer on payday works better than saving whatever is left at the end of the month.',
			),
		),
		array(
			'slug'     => 'what-to-have-ready-before-writing-a-will',
			'title'    => 'What to have ready before you write a will',
			'cat'      => $money_cat,
			'ago'      => 4,
			'reviewed' => 1,
			'box'      => 'byline',
			'bar'      => 'minimal',
			'photo'    => array( 'https://pd.w.org/2026/01/19869638f84a409e2.56329622-1536x1152.jpg', 'A desk with a notebook, a glass jar and a ball of twine' ),
			'people'   => array( array( 'daniel-brooks', 'author' ), array( 'elena-vasquez', 'reviewer' ) ),
			'body'     => array(
				'p:A meeting with a lawyer goes faster, and usually costs less, when you arrive with the facts gathered.',
				'l:A list of what you own and owe, with rough values|Who you want to inherit, and a back-up for each|Who should act as executor, and whether they have agreed|Guardians for any children under 18|Any existing will, trust or beneficiary forms',
				'p:Beneficiary forms on pensions and life insurance usually override a will, so check them at the same time.',
			),
		),
	);

	$first_post = 0;
	foreach ( $articles as $a ) {
		$found = get_page_by_path( $a['slug'], OBJECT, 'post' );
		if ( $found ) {
			$pid = $found->ID;
		} else {
			$pid = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_name'     => $a['slug'],
					'post_title'    => $a['title'],
					'post_content'  => wp_slash( trustbio_demo_body( $a['body'] ) . $note ),
					'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $a['ago'] . ' days 09:30' ) ),
					'post_category' => array( (int) $a['cat'] ),
				)
			);
		}
		if ( ! $pid || is_wp_error( $pid ) ) {
			continue;
		}
		$first_post = $first_post ? $first_post : (int) $pid;

		$list = array();
		foreach ( $a['people'] as $i => $who ) {
			if ( isset( $author[ $who[0] ] ) ) {
				$list[] = array( 'author_id' => $author[ $who[0] ], 'category_id' => $cat[ $who[1] ], 'sort_order' => $i );
			}
		}
		update_post_meta( $pid, '_trustbio_authors', $list );
		update_post_meta( $pid, '_trustbio_review_date', gmdate( 'Y-m-d', strtotime( '-' . $a['reviewed'] . ' days' ) ) );
		// The reviewer named in the bar: the last person on the post with a reviewer role.
		foreach ( $a['people'] as $who ) {
			if ( 'author' !== $who[1] && isset( $author[ $who[0] ] ) ) {
				update_post_meta( $pid, '_trustbio_reviewer_id', $author[ $who[0] ] );
			}
		}
		if ( 'minimal' === $a['bar'] && $bar_minimal ) {
			update_post_meta( $pid, '_trustbio_review_bar_id', $bar_minimal );
		}
		// A CC0 photo from the WordPress Photo Directory. No photo is better than a broken one.
		if ( ! has_post_thumbnail( $pid ) ) {
			$img = trustbio_demo_sideload( $a['photo'][0], $a['slug'] . '.jpg', $a['photo'][1] );
			if ( $img ) {
				set_post_thumbnail( $pid, $img );
			}
		}
		if ( 'byline' !== $a['box'] && ! empty( $boxes[ $a['box'] ] ) ) {
			update_post_meta( $pid, '_trustbio_box_id', $boxes[ $a['box'] ] );
		}
	}

	// ------------------------------------------------------------------ pages
	$maya   = isset( $author['maya-chen'] ) ? $author['maya-chen'] : 0;
	$jordan = isset( $author['jordan-ellis'] ) ? $author['jordan-ellis'] : 0;

	$layouts = trustbio_demo_p( 'TrustBio comes with four author box layouts. Below, each one shows a different author, placed with the shortcode <code>&#91;trustbio id="…" box="Box title"&#93;</code>. Colours, sizes, the avatar and every section can be changed in TrustBio → Author Boxes, with a live preview.' );
	$showcase = array(
		'byline'         => array( 'Classic Byline', 'maya-chen' ),
		'quote'          => array( 'Quote Card', 'samuel-okafor' ),
		'simple'         => array( 'Card Simple', 'priya-nair' ),
		'minimal-inline' => array( 'Minimal Inline', 'elena-vasquez' ),
	);
	foreach ( $showcase as $layout => $row ) {
		if ( empty( $boxes[ $layout ] ) || empty( $author[ $row[1] ] ) ) {
			continue;
		}
		$layouts .= trustbio_demo_h( $row[0] ) . "<!-- wp:shortcode -->\n[trustbio id=\"{$author[ $row[1] ]}\" box=\"{$row[0]}\"]\n<!-- /wp:shortcode -->\n\n";
	}
	$layouts_id = trustbio_demo_page( 'author-box-layouts', 'Author box layouts', $layouts );

	$author_url = home_url( '/authors/maya-chen/' );
	$start      = trustbio_demo_p( 'Northwind Health is a sample publication built to show what TrustBio does. Six fictional experts, six articles, each with a named author, a named reviewer, verified credentials and a last-reviewed date.' );
	$start     .= trustbio_demo_h( 'What to look at' );
	$items      = array(
		'<a href="' . esc_url( set_url_scheme( get_permalink( $first_post ), 'https' ) ) . '">Read an article</a>: the byline, the "Medically reviewed by" bar and the author box at the end',
		'<a href="' . esc_url( set_url_scheme( $author_url, 'https' ) ) . '">Open an author page</a>: credentials, profile links and every article they wrote or reviewed',
		'<a href="' . esc_url( set_url_scheme( get_permalink( $layouts_id ), 'https' ) ) . '">Compare the four author box layouts</a>',
	);
	if ( ! $public ) {
		$items[] = '<a href="' . esc_url( set_url_scheme( admin_url( 'admin.php?page=trustbio-credentials&author_id=' . $maya ), 'https' ) ) . '">Add a credential</a> to an author, then reload their article';
		$items[] = '<a href="' . esc_url( set_url_scheme( admin_url( 'admin.php?page=trustbio-boxes' ), 'https' ) ) . '">Design an author box</a> with a live preview';
		$items[] = '<a href="' . esc_url( set_url_scheme( admin_url( 'post.php?post=' . $first_post . '&action=edit' ), 'https' ) ) . '">Edit an article</a> and change its authors and reviewers in the sidebar';
	}
	$start   .= '<!-- wp:list --><ul class="wp-block-list">';
	foreach ( $items as $item ) {
		$start .= '<!-- wp:list-item --><li>' . $item . '</li><!-- /wp:list-item -->';
	}
	$start   .= '</ul><!-- /wp:list -->' . "\n\n";
	$start   .= trustbio_demo_p( 'View the page source of any article to see the <code>hasCredential</code>, <code>reviewedBy</code> and <code>lastReviewed</code> structured data TrustBio adds.' );
	if ( $public ) {
		// A real URL, unlike Playground's, can go through Google's own test.
		$test   = 'https://search.google.com/test/rich-results?url=' . rawurlencode( set_url_scheme( get_permalink( $first_post ), 'https' ) );
		$start .= trustbio_demo_p( '<a href="' . esc_url( $test ) . '">Run an article through Google\'s Rich Results Test</a> to see the same data as Google reads it.' );
		$start .= '<!-- wp:buttons --><div class="wp-block-buttons">'
			. '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://wordpress.org/plugins/trustbio/">Get TrustBio free</a></div><!-- /wp:button -->'
			. '<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="https://wordpress.org/plugins/trustbio/?preview=1">Try the admin in your browser</a></div><!-- /wp:button -->'
			. '</div><!-- /wp:buttons -->' . "\n\n";
		$start .= trustbio_demo_p( '<em>The people, credentials and articles on this site are fictional, and nothing here is medical, financial or legal advice.</em>' );
	}
	$start_id = trustbio_demo_page( 'start-here', 'Northwind Health: a TrustBio demo', $start );

	if ( $start_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $start_id );
	}

	// Skip the block editor's welcome guide.
	foreach ( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $uid ) {
		$prefs = get_user_meta( $uid, $wpdb->get_blog_prefix() . 'persisted_preferences', true );
		$prefs = is_array( $prefs ) ? $prefs : array();
		$prefs['core/edit-post'] = array_merge( isset( $prefs['core/edit-post'] ) ? (array) $prefs['core/edit-post'] : array(), array( 'welcomeGuide' => false ) );
		$prefs['_modified']      = gmdate( 'c' );
		update_user_meta( $uid, $wpdb->get_blog_prefix() . 'persisted_preferences', $prefs );
	}

	if ( ! $public ) {
		update_option( 'blogname', 'Northwind Health' );
		update_option( 'blogdescription', 'A TrustBio demo' );
	}

	flush_rewrite_rules( false );
	foreach ( $author as $id ) {
		trustbio_clear_author_cache( $id );
	}
	wp_cache_flush();
	update_option( 'trustbio_demo_seeded', 1 );
}

/**
 * Download an image we host and attach it. Returns 0 on any failure.
 *
 * @param string $url   Source URL.
 * @param string $name  File name to store.
 * @param string $title Attachment title.
 * @return int
 */
function trustbio_demo_sideload( $url, $name, $title ) {
	if ( ! function_exists( 'download_url' ) ) {
		return 0;
	}
	// Playground fetches through the browser, and a large photo can time out once.
	$tmp = download_url( $url, 30 );
	if ( is_wp_error( $tmp ) ) {
		$tmp = download_url( $url, 45 );
	}
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	if ( ! @getimagesize( $tmp ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return 0;
	}
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return (int) $id;
}

/**
 * Create a page once and hide TrustBio's own box on it.
 *
 * @param string $slug    Page slug.
 * @param string $title   Page title.
 * @param string $content Block markup.
 * @return int
 */
function trustbio_demo_page( $slug, $title, $content ) {
	$found = get_page_by_path( $slug, OBJECT, 'page' );
	$id    = $found ? $found->ID : wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => wp_slash( $content ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_trustbio_hide_box', 1 );
	return (int) $id;
}

/**
 * Turn the compact article format into block markup.
 * "p:" paragraph, "h:" heading, "l:" list with items separated by "|".
 *
 * @param string[] $lines Lines.
 * @return string
 */
function trustbio_demo_body( $lines ) {
	$out = '';
	foreach ( $lines as $line ) {
		$kind = substr( $line, 0, 2 );
		$text = esc_html( substr( $line, 2 ) );
		if ( 'h:' === $kind ) {
			$out .= trustbio_demo_h( $text );
		} elseif ( 'l:' === $kind ) {
			$out .= '<!-- wp:list --><ul class="wp-block-list">';
			foreach ( explode( '|', $text ) as $item ) {
				$out .= '<!-- wp:list-item --><li>' . $item . '</li><!-- /wp:list-item -->';
			}
			$out .= '</ul><!-- /wp:list -->' . "\n\n";
		} else {
			$out .= trustbio_demo_p( $text );
		}
	}
	return $out;
}

/**
 * Paragraph block.
 *
 * @param string $html Inner HTML.
 * @return string
 */
function trustbio_demo_p( $html ) {
	return "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
}

/**
 * Heading block (h2).
 *
 * @param string $text Heading text.
 * @return string
 */
function trustbio_demo_h( $text ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
}
