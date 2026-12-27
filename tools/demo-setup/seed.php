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

	// Profile fields shown on the demo.
	$wpdb->query( "UPDATE {$p}trustbio_author_fields SET is_active = 1 WHERE slug IN ('orcid','google_scholar','x_twitter','twitter','linkedin')" );
	$field = array();
	foreach ( $wpdb->get_results( "SELECT id, slug FROM {$p}trustbio_author_fields" ) as $row ) {
		$field[ $row->slug ] = (int) $row->id;
	}

	// -------------------------------------------------------------- people
	$people = array(
		'maya-chen'     => array(
			'name'   => 'Dr. Maya Chen',
			'cat'    => 'author',
			'title'  => 'Board-certified internist',
			'creds'  => 'MD',
			'bio'    => 'Maya Chen is an internist who writes about blood pressure, diabetes and the everyday side of long-term conditions. She has spent twelve years in primary care.',
			'social' => array( 'linkedin' => 'maya-chen-md-example', 'orcid' => '0000-0002-1825-0097' ),
			'badges' => array(
				array( 'md', 'Doctor of Medicine', 'Example State Medical Board', 'MD-48213', '-12 years', '+2 years' ),
				array( 'npi', 'National Provider Identifier', 'NPPES', '1234567893', '', '' ),
			),
		),
		'jordan-ellis'  => array(
			'name'   => 'Jordan Ellis',
			'cat'    => 'medical-reviewer',
			'title'  => 'Nurse educator and clinical reviewer',
			'creds'  => 'RN, MS',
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
			'creds'  => 'PharmD',
			'bio'    => 'Samuel Okafor is a clinical pharmacist who reviews anything that mentions a medicine: doses, interactions and what to ask before you start.',
			'social' => array( 'linkedin' => 'samuel-okafor-example', 'google_scholar' => 'https://scholar.google.com/citations?user=EXAMPLE01' ),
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
			'creds'  => 'JD',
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
	$cards      = array();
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
		$cards[] = array( 'id' => (int) $pid, 'people' => $a['people'] );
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

	$https     = static function ( $url ) {
		return esc_url( set_url_scheme( $url, 'https' ) );
	};
	$first_url = $first_post ? $https( get_permalink( $first_post ) ) : $https( home_url( '/' ) );

	// The people on a post, as "By A and B · Medically reviewed by C".
	$credit = static function ( $people ) use ( $author ) {
		$by  = array();
		$rev = array();
		foreach ( $people as $who ) {
			$a = isset( $author[ $who[0] ] ) ? trustbio_get_author( $author[ $who[0] ] ) : null;
			if ( ! $a ) {
				continue;
			}
			$name = '<strong>' . esc_html( $a->display_name ) . '</strong>';
			if ( 'author' === $who[1] ) {
				$by[] = $name;
			} else {
				$rev[ 'medical-reviewer' === $who[1] ? 'Medically reviewed by' : 'Fact-checked by' ][] = $name;
			}
		}
		$parts = $by ? array( 'By ' . implode( ' and ', $by ) ) : array();
		foreach ( $rev as $label => $names ) {
			$parts[] = $label . ' ' . implode( ' and ', $names );
		}
		return implode( ' <span aria-hidden="true">·</span> ', $parts );
	};

	// Hero: what TrustBio is, with a real author box beside it.
	$hero_text = trustbio_demo_p( 'TrustBio live demo', 'tb-eyebrow' )
		. trustbio_demo_h( 'Show readers who wrote it, who checked it, and why they are qualified.', 1 )
		. trustbio_demo_p( 'Northwind Health is a sample publication with six fictional experts. The bylines, review dates, credential badges and author pages on this site all come from TrustBio, the free plugin you are trying.', 'tb-lede' )
		. trustbio_demo_buttons(
			$public
				? array( array( 'Read an article', $first_url ), array( 'Get TrustBio free', 'https://wordpress.org/plugins/trustbio/', true ) )
				: array( array( 'Read an article', $first_url ), array( 'Open the TrustBio admin', $https( admin_url( 'admin.php?page=trustbio' ) ), true ) )
		);
	$hero_box  = $maya ? trustbio_demo_group(
		trustbio_demo_p( 'What readers see at the end of an article', 'tb-demo-card__label' )
			. "<!-- wp:shortcode -->\n[trustbio id=\"{$maya}\" box=\"Classic Byline\"]\n<!-- /wp:shortcode -->\n\n",
		'tb-demo-card'
	) : '';
	$start = trustbio_demo_group( trustbio_demo_columns( array( $hero_text, $hero_box ), 'tb-hero__cols' ), 'tb-hero', 'full' );

	// What it adds.
	$features = array(
		array( 'Real bylines', 'Named authors with a photo, job title and bio, on any post type. Several authors per article, each with a role.' ),
		array( 'A review bar', '"Medically reviewed by" a named expert, with the date, above the article. The label follows the reviewer\'s role.' ),
		array( 'Credential badges', 'Licences and degrees with the issuer, licence number, expiry date and a link where readers can verify them.' ),
		array( 'Structured data', 'Person schema with hasCredential, plus reviewedBy and lastReviewed on the article, for search engines to read.' ),
	);
	$grid = '';
	foreach ( $features as $i => $f ) {
		$grid .= trustbio_demo_group(
			trustbio_demo_p( (string) ( $i + 1 ), 'tb-feature__num' ) . trustbio_demo_h( $f[0], 3 ) . trustbio_demo_p( esc_html( $f[1] ) ),
			'tb-feature'
		);
	}
	$start .= trustbio_demo_group(
		trustbio_demo_p( 'What TrustBio adds', 'tb-eyebrow' )
			. trustbio_demo_h( 'Expertise your readers can check' )
			. trustbio_demo_p( 'Health, finance and legal content is judged on who stands behind it. TrustBio puts those people on the page, and in the page source.', 'tb-intro' )
			. trustbio_demo_grid( $grid, '15rem' ),
		'tb-section',
		'full',
		'features'
	);

	// The articles, each with its byline and reviewer.
	$grid = '';
	foreach ( $cards as $c ) {
		$url   = $https( get_permalink( $c['id'] ) );
		$cats  = get_the_category( $c['id'] );
		$thumb = (int) get_post_thumbnail_id( $c['id'] );
		$img   = $thumb ? wp_get_attachment_image_url( $thumb, 'medium_large' ) : '';
		$inner = $img ? trustbio_demo_image( set_url_scheme( $img, 'https' ), (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ), 'tb-card__img', $url, $thumb ) : '';
		$inner .= trustbio_demo_p( $cats ? esc_html( $cats[0]->name ) : 'Article', 'tb-card__cat' )
			. trustbio_demo_h( '<a href="' . $url . '">' . esc_html( get_the_title( $c['id'] ) ) . '</a>', 3, 'tb-card__title' )
			. trustbio_demo_p( $credit( $c['people'] ), 'tb-card__meta' );
		$grid .= trustbio_demo_group( $inner, 'tb-card' );
	}
	$start .= trustbio_demo_group(
		trustbio_demo_p( 'Six sample articles', 'tb-eyebrow' )
			. trustbio_demo_h( 'Open any article' )
			. trustbio_demo_p( 'Each one has the review bar at the top and the author boxes at the end. Some use the "Minimal Line" bar or a different box layout, so you can compare them.', 'tb-intro' )
			. trustbio_demo_grid( $grid, '17rem', 3 ),
		'tb-section tb-section--tint',
		'full',
		'articles'
	);

	// The people.
	$roles = array( 'author' => 'Author', 'medical-reviewer' => 'Medical reviewer', 'reviewer' => 'Fact-checker' );
	$grid  = '';
	foreach ( $people as $slug => $person ) {
		$a = isset( $author[ $slug ] ) ? trustbio_get_author( $author[ $slug ] ) : null;
		if ( ! $a ) {
			continue;
		}
		$url    = $https( trustbio_get_author_url( $a ) );
		$avatar = trustbio_get_avatar_url( $a, 192 );
		$inner  = $avatar ? trustbio_demo_image( set_url_scheme( $avatar, 'https' ), '', 'tb-expert__photo', $url ) : '';
		$inner .= trustbio_demo_h( '<a href="' . $url . '">' . esc_html( $person['name'] ) . '</a>', 3, 'tb-expert__name' )
			. trustbio_demo_p( esc_html( $person['title'] ), 'tb-expert__title' )
			. trustbio_demo_p( '<span>' . esc_html( $person['creds'] ) . '</span> <span>' . esc_html( $roles[ $person['cat'] ] ) . '</span>', 'tb-expert__tags' );
		$grid  .= trustbio_demo_group( $inner, 'tb-expert' );
	}
	$start .= trustbio_demo_group(
		trustbio_demo_p( 'Authors and reviewers', 'tb-eyebrow' )
			. trustbio_demo_h( 'Meet the experts' )
			. trustbio_demo_p( 'Every name opens an author page: credentials, profile links, and the articles the person wrote and reviewed, listed apart. None of them needs a WordPress login.', 'tb-intro' )
			. trustbio_demo_grid( $grid, '16rem', 3 ),
		'tb-section',
		'full',
		'experts'
	);

	// Layouts, with one rendered.
	$samuel = isset( $author['samuel-okafor'] ) ? $author['samuel-okafor'] : 0;
	$text   = trustbio_demo_p( 'Four layouts', 'tb-eyebrow' )
		. trustbio_demo_h( 'An author box that fits your theme' )
		. trustbio_demo_p( 'Classic Byline, Quote Card, Card Simple and Minimal Inline. Colours, sizes, the photo and every section can be changed, with a live preview while you work.' )
		. trustbio_demo_buttons( array( array( 'Compare the four layouts', $https( get_permalink( $layouts_id ) ) ) ) );
	$box    = $samuel ? trustbio_demo_group( "<!-- wp:shortcode -->\n[trustbio id=\"{$samuel}\" box=\"Quote Card\"]\n<!-- /wp:shortcode -->\n\n", 'tb-demo-card' ) : '';
	$start .= trustbio_demo_group( trustbio_demo_columns( array( $text, $box ), 'tb-split' ), 'tb-section tb-section--soft', 'full', 'layouts' );

	// Next steps: the admin here, the plugin page on a public site.
	if ( $public ) {
		$test   = 'https://search.google.com/test/rich-results?url=' . rawurlencode( set_url_scheme( get_permalink( $first_post ), 'https' ) );
		$start .= trustbio_demo_group(
			trustbio_demo_h( 'Add it to your own site' )
				. trustbio_demo_p( 'TrustBio is free on WordPress.org. You can also <a href="' . esc_url( $test ) . '">run an article through Google\'s Rich Results Test</a> to see the structured data as Google reads it.', 'tb-intro' )
				. trustbio_demo_buttons( array( array( 'Get TrustBio free', 'https://wordpress.org/plugins/trustbio/' ), array( 'Try the admin in your browser', 'https://wordpress.org/plugins/trustbio/?preview=1', true ) ) ),
			'tb-section tb-cta',
			'full'
		);
	} else {
		$tries = array(
			array( 'Add a credential', 'Give Dr. Maya Chen a new badge, then reload her article to see it in the box and the schema.', admin_url( 'admin.php?page=trustbio-credentials&author_id=' . $maya ) ),
			array( 'Design an author box', 'Change the layout, colours and sections, and watch the live preview update.', admin_url( 'admin.php?page=trustbio-boxes' ) ),
			array( 'Assign authors to a post', 'Open an article in the editor and change its authors and reviewer in the sidebar.', admin_url( 'post.php?post=' . $first_post . '&action=edit' ) ),
			array( 'Add an author', 'Create a guest author with no WordPress account, or link one to an existing user.', admin_url( 'admin.php?page=trustbio-authors' ) ),
		);
		$grid  = '';
		foreach ( $tries as $t ) {
			$grid .= trustbio_demo_group(
				trustbio_demo_h( '<a href="' . $https( $t[2] ) . '">' . esc_html( $t[0] ) . '</a>', 3 ) . trustbio_demo_p( esc_html( $t[1] ) ),
				'tb-try'
			);
		}
		$start .= trustbio_demo_group(
			trustbio_demo_p( 'You are logged in as an admin', 'tb-eyebrow' )
				. trustbio_demo_h( 'Now try it yourself' )
				. trustbio_demo_p( 'Nothing you change here is saved anywhere else, so go ahead. Then view the page source of any article to find the <code>hasCredential</code>, <code>reviewedBy</code> and <code>lastReviewed</code> data.', 'tb-intro' )
				. trustbio_demo_grid( $grid, '15rem' ),
			'tb-section tb-cta',
			'full',
			'try'
		);
	}

	$start_id = trustbio_demo_page( 'start-here', 'Northwind Health: a TrustBio demo', $start );

	if ( $start_id ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $start_id );
		// The page is its own hero: no theme title above it.
		if ( wp_is_block_theme() && get_block_template( get_stylesheet() . '//page-no-title' ) ) {
			update_post_meta( $start_id, '_wp_page_template', 'page-no-title' );
		}
	}

	trustbio_demo_site_chrome( $public, $https( home_url( '/' ) ), $https( get_permalink( $layouts_id ) ), $https( home_url( '/authors/maya-chen/' ) ) );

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
 * @param string $html  Inner HTML.
 * @param string $class Optional class.
 * @return string
 */
function trustbio_demo_p( $html, $class = '' ) {
	if ( $class ) {
		return '<!-- wp:paragraph ' . wp_json_encode( array( 'className' => $class ) ) . " -->\n<p class=\"" . esc_attr( $class ) . "\">{$html}</p>\n<!-- /wp:paragraph -->\n\n";
	}
	return "<!-- wp:paragraph -->\n<p>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
}

/**
 * Heading block.
 *
 * @param string $html  Inner HTML.
 * @param int    $level 1 to 6.
 * @param string $class Optional class.
 * @return string
 */
function trustbio_demo_h( $html, $level = 2, $class = '' ) {
	$attrs = array();
	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $class ) {
		$attrs['className'] = $class;
	}
	$open = $attrs ? '<!-- wp:heading ' . wp_json_encode( $attrs ) . ' -->' : '<!-- wp:heading -->';
	return "{$open}\n<h{$level} class=\"wp-block-heading" . ( $class ? ' ' . esc_attr( $class ) : '' ) . "\">{$html}</h{$level}>\n<!-- /wp:heading -->\n\n";
}

/**
 * Group block. Its look comes from the demo stylesheet, keyed on the class.
 *
 * @param string $inner  Inner blocks.
 * @param string $class  Class.
 * @param string $align  '' or 'full' / 'wide'.
 * @param string $anchor Optional id.
 * @return string
 */
function trustbio_demo_group( $inner, $class, $align = '', $anchor = '' ) {
	$attrs = array();
	if ( $anchor ) {
		$attrs['anchor'] = $anchor;
	}
	if ( $align ) {
		$attrs['align'] = $align;
	}
	$attrs['className'] = $class;
	$attrs['layout']    = array( 'type' => $align ? 'constrained' : 'default' );
	$classes            = 'wp-block-group' . ( $align ? ' align' . $align : '' ) . ' ' . $class;
	return '<!-- wp:group ' . wp_json_encode( $attrs ) . " -->\n<div" . ( $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' ) . ' class="' . esc_attr( $classes ) . "\">{$inner}</div>\n<!-- /wp:group -->\n\n";
}

/**
 * A wide group laid out as a responsive grid.
 *
 * @param string $inner Inner blocks.
 * @param string $min   Minimum column width.
 * @param int    $max   Most columns, or 0 for as many as fit.
 * @return string
 */
function trustbio_demo_grid( $inner, $min, $max = 0 ) {
	$attrs = array(
		'align'     => 'wide',
		'className' => 'tb-grid',
		'layout'    => $max ? array( 'type' => 'grid', 'columnCount' => $max, 'minimumColumnWidth' => $min ) : array( 'type' => 'grid', 'minimumColumnWidth' => $min ),
	);
	return '<!-- wp:group ' . wp_json_encode( $attrs ) . " -->\n<div class=\"wp-block-group alignwide tb-grid\">{$inner}</div>\n<!-- /wp:group -->\n\n";
}

/**
 * Wide two-column row.
 *
 * @param string[] $cols  Inner blocks per column.
 * @param string   $class Class.
 * @return string
 */
function trustbio_demo_columns( $cols, $class ) {
	$out = '<!-- wp:columns ' . wp_json_encode( array( 'verticalAlignment' => 'center', 'align' => 'wide', 'className' => $class ) ) . " -->\n<div class=\"wp-block-columns are-vertically-aligned-center alignwide " . esc_attr( $class ) . '">';
	foreach ( $cols as $col ) {
		$out .= "<!-- wp:column {\"verticalAlignment\":\"center\"} -->\n<div class=\"wp-block-column is-vertically-aligned-center\">{$col}</div>\n<!-- /wp:column -->\n\n";
	}
	return $out . "</div>\n<!-- /wp:columns -->\n\n";
}

/**
 * Buttons block. Each button: array( label, escaped url, outline? ).
 *
 * @param array $buttons Buttons.
 * @return string
 */
function trustbio_demo_buttons( $buttons ) {
	$out = '<!-- wp:buttons --><div class="wp-block-buttons">';
	foreach ( $buttons as $b ) {
		$outline = ! empty( $b[2] );
		$out    .= ( $outline ? '<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline">' : '<!-- wp:button --><div class="wp-block-button">' )
			. '<a class="wp-block-button__link wp-element-button" href="' . $b[1] . '">' . esc_html( $b[0] ) . '</a></div><!-- /wp:button -->';
	}
	return $out . '</div><!-- /wp:buttons -->' . "\n\n";
}

/**
 * Linked image block.
 *
 * @param string $src   Image URL.
 * @param string $alt   Alt text.
 * @param string $class Class.
 * @param string $href  Escaped link.
 * @param int    $id    Attachment id, or 0.
 * @return string
 */
function trustbio_demo_image( $src, $alt, $class, $href, $id = 0 ) {
	$attrs = $id ? array( 'id' => $id, 'linkDestination' => 'custom', 'className' => $class ) : array( 'linkDestination' => 'custom', 'className' => $class );
	return '<!-- wp:image ' . wp_json_encode( $attrs ) . ' --><figure class="wp-block-image ' . esc_attr( $class ) . '"><a href="' . $href . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '"' . ( $id ? ' class="wp-image-' . (int) $id . '"' : '' ) . '/></a></figure><!-- /wp:image -->' . "\n\n";
}

/**
 * Header, footer and styles for the demo, in a block theme. A theme part is
 * replaced only while it is still the theme's own, so a site owner's edits in
 * the Site Editor are never overwritten.
 *
 * @param bool   $public  Public demo site rather than Live Preview.
 * @param string $home    Escaped home URL.
 * @param string $layouts Escaped layouts page URL.
 * @param string $profile Escaped author page URL.
 * @return void
 */
function trustbio_demo_site_chrome( $public, $home, $layouts, $profile ) {
	$css = trustbio_demo_css();
	if ( false === strpos( (string) wp_get_custom_css(), '/* trustbio-demo */' ) ) {
		wp_update_custom_css_post( trim( wp_get_custom_css() . "\n" . $css ) );
	}
	if ( ! wp_is_block_theme() ) {
		return;
	}
	$theme = get_stylesheet();

	$links = array(
		array( 'Articles', $home . '#articles' ),
		array( 'Experts', $home . '#experts' ),
		array( 'Author boxes', $layouts ),
		array( 'An author page', $profile ),
	);
	$nav = '';
	foreach ( $links as $l ) {
		$nav .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $l[0], 'url' => html_entity_decode( $l[1] ), 'kind' => 'custom', 'isTopLevelLink' => true ) ) . ' /-->';
	}
	$nav_id = wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => 'Demo menu',
			'post_content' => wp_slash( $nav ),
		)
	);
	$nav_block = ( $nav_id && ! is_wp_error( $nav_id ) )
		? '<!-- wp:navigation ' . wp_json_encode( array( 'ref' => (int) $nav_id, 'overlayMenu' => 'mobile', 'className' => 'tb-nav', 'layout' => array( 'type' => 'flex', 'justifyContent' => 'right' ) ) ) . ' /-->'
		: '';
	$cta = $public
		? array( 'Get TrustBio free', 'https://wordpress.org/plugins/trustbio/' )
		: array( 'Open the admin', esc_url( set_url_scheme( admin_url( 'admin.php?page=trustbio' ), 'https' ) ) );

	$header = '<!-- wp:group {"align":"full","className":"tb-header","layout":{"type":"constrained"}} -->' . "\n"
		. '<div class="wp-block-group alignfull tb-header"><!-- wp:group {"align":"wide","className":"tb-header__row","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->' . "\n"
		. '<div class="wp-block-group alignwide tb-header__row"><!-- wp:group {"className":"tb-header__brand","layout":{"type":"flex","flexWrap":"nowrap"}} -->' . "\n"
		. '<div class="wp-block-group tb-header__brand"><!-- wp:site-title {"level":0} /--><!-- wp:site-tagline /--></div>' . "\n<!-- /wp:group -->\n\n"
		. '<!-- wp:group {"className":"tb-header__menu","layout":{"type":"flex","flexWrap":"nowrap"}} -->' . "\n"
		. '<div class="wp-block-group tb-header__menu">' . $nav_block . trustbio_demo_buttons( array( $cta ) ) . "</div>\n<!-- /wp:group --></div>\n<!-- /wp:group --></div>\n<!-- /wp:group -->";

	$footer = trustbio_demo_group(
		trustbio_demo_group(
			trustbio_demo_group(
				trustbio_demo_p( 'Northwind Health', 'tb-footer__brand' )
				. trustbio_demo_p( 'A sample publication made to show TrustBio: authors, medical reviewers, credentials and review dates for WordPress.' ),
				'tb-footer__about'
			)
			. trustbio_demo_p(
				'<a href="https://wordpress.org/plugins/trustbio/">TrustBio on WordPress.org</a>'
				. '<a href="https://wordpress.org/support/plugin/trustbio/">Support forum</a>'
				. '<a href="https://rayetun.com/">Made by RayEtun</a>',
				'tb-footer__links'
			),
			'tb-footer__row',
			'wide'
		)
		. trustbio_demo_p( 'The people, credentials and articles on this site are fictional. Nothing here is medical, financial or legal advice.', 'tb-footer__note' ),
		'tb-footer',
		'full'
	);

	// Ipsum pins a search button to the bottom of every page; the demo has nothing to search.
	$parts = array(
		'header'     => array( $header, 'header' ),
		'footer'     => array( $footer, 'footer' ),
		'search-bar' => array( '<!-- wp:group {"layout":{"type":"default"}} -->' . "\n" . '<div class="wp-block-group"></div>' . "\n<!-- /wp:group -->", 'uncategorized' ),
	);
	foreach ( $parts as $slug => $part ) {
		$current = get_block_template( $theme . '//' . $slug, 'wp_template_part' );
		if ( ! $current || 'theme' !== $current->source ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => ucwords( str_replace( '-', ' ', $slug ) ),
				'post_content' => wp_slash( $part[0] ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			wp_set_object_terms( $id, $theme, 'wp_theme' );
			wp_set_object_terms( $id, $part[1], 'wp_template_part_area' );
		}
	}
}

/**
 * The demo's stylesheet, saved as the site's Additional CSS. Only the demo's
 * own tb- classes are styled, in the colours of the TrustBio banner.
 *
 * @return string
 */
function trustbio_demo_css() {
	return <<<'CSS'
/* trustbio-demo */
:root{--tb-ink:#1e1b4b;--tb-indigo:#4f46e5;--tb-soft:#eef0ff;--tb-tint:#f6f7ff;--tb-line:#e1e3f3;--tb-muted:#4b4f7a}
.tb-header{position:sticky;top:var(--wp-admin--admin-bar--height,0);z-index:50;background:rgba(255,255,255,.94);backdrop-filter:blur(8px);border-bottom:1px solid var(--tb-line);padding:14px 24px!important;margin:0!important}
.tb-header__row{gap:24px;align-items:center}
.tb-header__brand{gap:12px;align-items:center}
.tb-header .wp-block-site-title{font-size:1.15rem;font-weight:700;letter-spacing:-.01em;margin:0}
.tb-header .wp-block-site-title a{color:var(--tb-ink);text-decoration:none}
.tb-header .wp-block-site-tagline{font-size:.75rem;font-weight:600;color:#4338ca;background:var(--tb-soft);padding:3px 10px;border-radius:999px;margin:0;white-space:nowrap}
.tb-header__menu{gap:28px;align-items:center}
.tb-nav{font-size:.95rem}
.tb-nav a{color:var(--tb-ink)}
.tb-nav a:hover{color:var(--tb-indigo)}
.tb-header .wp-block-button__link{background:var(--tb-indigo);color:#fff;border-radius:999px;padding:.6em 1.2em;font-size:.9rem;font-weight:600;white-space:nowrap}
body.home main.wp-block-group,body.home main .wp-block-post-content,body.home main > .wp-block-group{padding:0!important;margin:0!important}
body.home main .alignfull[class*="tb-"]{margin-left:0!important;margin-right:0!important;max-width:none!important;width:100%}
body:not(.home) .tb-header{margin-bottom:var(--wp--preset--spacing--60,48px)!important}
.tb-hero{background:radial-gradient(1200px 500px at 85% -10%,rgba(129,140,248,.45),transparent 60%),linear-gradient(135deg,#1e1b4b 0%,#312e81 55%,#4338ca 100%);color:#fff;padding:clamp(56px,8vw,112px) 24px!important;margin:0!important}
.tb-hero__cols{gap:56px!important}
.tb-hero h1{color:#fff;font-size:clamp(2.1rem,4.2vw,3.5rem);line-height:1.08;letter-spacing:-.025em;margin:0 0 22px;text-wrap:balance}
.tb-hero .tb-lede{font-size:1.15rem;line-height:1.65;color:#d6d9ff;margin:0 0 32px;max-width:34em}
.tb-eyebrow{text-transform:uppercase;letter-spacing:.14em;font-size:.75rem!important;font-weight:700;color:var(--tb-indigo);margin:0 0 12px!important}
.tb-hero .tb-eyebrow{color:#a5b4fc}
.tb-hero .wp-block-buttons,.tb-section .wp-block-buttons{gap:12px}
.tb-hero .wp-block-button__link,.tb-section .wp-block-button__link{border-radius:999px;padding:.85em 1.6em;font-weight:600;font-size:1rem}
.tb-hero .wp-block-button__link{background:#fff;color:var(--tb-ink)}
.tb-hero .is-style-outline .wp-block-button__link{background:transparent;color:#fff;border:1.5px solid rgba(255,255,255,.55)}
.tb-section .wp-block-button__link{background:var(--tb-indigo);color:#fff}
.tb-section .is-style-outline .wp-block-button__link{background:transparent;color:var(--tb-indigo);border:1.5px solid var(--tb-indigo)}
.tb-demo-card{background:#fff;color:var(--tb-ink);border-radius:20px;padding:28px!important;box-shadow:0 30px 70px -25px rgba(8,6,40,.55)}
.tb-section .tb-demo-card{box-shadow:0 24px 60px -30px rgba(30,27,75,.35)}
.tb-demo-card__label{font-size:.72rem!important;text-transform:uppercase;letter-spacing:.12em;color:#6366f1;font-weight:700;margin:0 0 14px!important}
.tb-demo-card .trustbio-author-box,.tb-demo-card [class*="trustbio-box"]{margin:0!important}
.tb-section{padding:clamp(56px,7vw,104px) 24px!important;margin:0!important;color:var(--tb-ink)}
.tb-section--tint{background:var(--tb-tint)}
.tb-section--soft{background:var(--tb-soft)}
.tb-section h2{font-size:clamp(1.75rem,3vw,2.4rem);line-height:1.15;letter-spacing:-.015em;margin:0 0 14px;color:var(--tb-ink)}
.tb-section > .tb-eyebrow,.tb-section > h2,.tb-section > .tb-intro{max-width:var(--wp--style--global--wide-size,1240px)!important;margin-left:auto!important;margin-right:auto!important}
.tb-intro{color:var(--tb-muted);font-size:1.08rem;line-height:1.65;max-width:42em;margin:0 0 40px!important}
.tb-grid{gap:24px!important}
.tb-feature,.tb-card,.tb-expert,.tb-try{background:#fff;border:1px solid var(--tb-line);border-radius:16px;padding:26px!important;margin:0!important;height:100%;box-sizing:border-box}
.tb-feature h3,.tb-card h3,.tb-expert h3,.tb-try h3{font-size:1.12rem;line-height:1.35;margin:0 0 8px;color:var(--tb-ink)}
.tb-feature p,.tb-try p,.tb-expert p{color:var(--tb-muted);font-size:.95rem;line-height:1.6;margin:0}
.tb-feature__num{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;background:var(--tb-soft);color:var(--tb-indigo)!important;font-weight:700;margin:0 0 16px!important}
.tb-card{padding:0!important;overflow:hidden;display:flex;flex-direction:column;transition:transform .15s ease,box-shadow .15s ease}
.tb-card:hover,.tb-expert:hover,.tb-try:hover{transform:translateY(-3px);box-shadow:0 18px 40px -22px rgba(30,27,75,.45)}
.tb-card__img{margin:0!important}
.tb-card__img img{display:block;width:100%;aspect-ratio:16/10;object-fit:cover}
.tb-card > :not(figure){margin-left:22px!important;margin-right:22px!important}
.tb-card__cat{margin-top:18px!important;margin-bottom:6px!important;font-size:.72rem!important;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:var(--tb-indigo)}
.tb-card__title a,.tb-expert__name a,.tb-try h3 a{color:var(--tb-ink);text-decoration:none}
.tb-card__title a:hover,.tb-expert__name a:hover,.tb-try h3 a:hover{color:var(--tb-indigo)}
.tb-card__meta{font-size:.86rem!important;line-height:1.55;color:var(--tb-muted);margin:auto 22px 22px!important;padding-top:12px;border-top:1px solid var(--tb-line)}
.tb-card__meta strong{color:var(--tb-ink);font-weight:600}
.tb-expert{text-align:left;transition:transform .15s ease,box-shadow .15s ease}
.tb-expert__photo{margin:0 0 16px!important}
.tb-expert__photo img{width:72px;height:72px;border-radius:50%;object-fit:cover;display:block;box-shadow:0 0 0 4px var(--tb-soft)}
.tb-expert__title{margin:0 0 14px!important}
.tb-expert__tags span{display:inline-block;font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:999px;background:var(--tb-soft);color:#4338ca;margin:0 6px 6px 0}
.tb-expert__tags span + span{background:#f1f5f9;color:#475569}
.tb-split{gap:56px!important}
.tb-cta{background:linear-gradient(135deg,#1e1b4b,#312e81)!important;color:#fff}
.tb-cta h2,.tb-cta h3 a{color:#fff}
.tb-cta .tb-intro{color:#c7cbfb}
.tb-cta .tb-intro a,.tb-cta code{color:#fff}
.tb-cta code{background:rgba(255,255,255,.12);padding:1px 6px;border-radius:5px;font-size:.9em}
.tb-cta .tb-eyebrow{color:#a5b4fc}
.tb-cta .tb-try{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.16)}
.tb-cta .tb-try p{color:#c7cbfb}
.tb-cta .tb-try h3 a::after{content:" \2192"}
.tb-footer{background:#14123a;color:#b9bcf3;padding:56px 24px 40px!important;margin:0!important;font-size:.92rem}
.tb-footer__row{display:flex;flex-wrap:wrap;justify-content:space-between;gap:32px;padding-bottom:32px;border-bottom:1px solid rgba(255,255,255,.12)}
.tb-footer__about{max-width:30em;margin:0!important}
.tb-footer__about p{margin:0}
.tb-footer__brand{color:#fff;font-weight:700;font-size:1.1rem;margin-bottom:8px!important}
.tb-footer__links{display:flex;flex-wrap:wrap;gap:12px 28px;margin:0!important}
.tb-footer__links a{color:#fff;text-decoration:none}
.tb-footer__links a:hover{text-decoration:underline}
.tb-footer__note{font-size:.8rem;color:#8e92d6;margin:24px auto 0!important;max-width:var(--wp--style--global--wide-size,1240px)!important}
@media (max-width:781px){.tb-header__menu .wp-block-buttons{display:none}.tb-header .wp-block-site-tagline{display:none}.tb-hero__cols,.tb-split{gap:32px!important}.tb-demo-card{padding:16px!important}.tb-section,.tb-hero{padding-left:20px!important;padding-right:20px!important}}
CSS;
}
