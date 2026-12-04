<?php
/**
 * Bike Maintainer child theme: app link and pattern category. Design lives in theme.json and styles/.
 *
 * @package BikeMaintainer
 */

defined( 'ABSPATH' ) || exit;

/**
 * Address of the app (BM_APP_URL), e.g. https://app.bike-maintainer.de; no trailing slash.
 *
 * @return string
 */
function bike_maintainer_app_url() {
	$url = getenv( 'BM_APP_URL' );
	return untrailingslashit( false === $url || '' === $url ? 'https://app.bike-maintainer.de' : $url );
}

/*
 * Links to the app are written as href="#bm-app" in patterns and content, so the same content works in development and
 * operation. They are replaced with BM_APP_URL when a block is rendered.
 */
add_filter(
	'render_block',
	/**
	 * Replaces the app placeholder link in the rendered block.
	 *
	 * @param string $content Rendered block.
	 * @return string
	 */
	static function ( $content ) {
		if ( false === strpos( $content, '#bm-app' ) ) {
			return $content;
		}
		return str_replace( 'href="#bm-app"', 'href="' . esc_url( bike_maintainer_app_url() ) . '"', $content );
	}
);

add_action(
	'wp_head',
	/** Loads the text font early, so the page does not jump when it arrives (layout shift). */
	static function () {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/InterVariable.woff2' ) )
		);
	},
	1
);

/*
 * Favicon and app icons: the app's logo (orange square with the motorcycle) instead of the WordPress "W". Used while no
 * site icon is set in the admin; one set there takes precedence. WordPress then prints the icon links on the website,
 * in the admin and on the login page, and redirects /favicon.ico to the 32 px icon.
 */
add_filter(
	'get_site_icon_url',
	/**
	 * Theme icon in the requested size if the site has no icon of its own.
	 *
	 * @param string $url  Icon URL, empty without a site icon.
	 * @param int    $size Requested size in pixels.
	 * @return string
	 */
	static function ( $url, $size ) {
		if ( '' !== $url ) {
			return $url;
		}
		if ( 180 === (int) $size ) {
			// iOS rounds the corners itself and fills transparent areas with black, so this one has no rounded corners.
			return get_theme_file_uri( 'assets/images/apple-touch-icon.png' );
		}
		foreach ( array( 32, 192, 512 ) as $available ) {
			if ( (int) $size <= $available ) {
				return get_theme_file_uri( "assets/images/favicon-{$available}.png" );
			}
		}
		return get_theme_file_uri( 'assets/images/favicon-512.png' );
	},
	10,
	2
);

add_action(
	'do_faviconico',
	/** /favicon.ico: WordPress passes its own "W" as fallback there, so redirect to the theme icon explicitly. */
	static function () {
		if ( get_option( 'site_icon' ) ) {
			return;
		}
		wp_safe_redirect( get_theme_file_uri( 'assets/images/favicon-32.png' ) );
		exit;
	}
);

/** Sharp at any size in browsers that support it; only while the theme icon is used. */
function bike_maintainer_svg_icon() {
	if ( get_option( 'site_icon' ) ) {
		return;
	}
	printf(
		'<link rel="icon" href="%s" type="image/svg+xml">' . "\n",
		esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) )
	);
}
add_action( 'wp_head', 'bike_maintainer_svg_icon', 98 );
add_action( 'admin_head', 'bike_maintainer_svg_icon', 98 );
add_action( 'login_head', 'bike_maintainer_svg_icon', 98 );

add_action(
	'after_setup_theme',
	/** Translations of the theme (languages/bike-maintainer-{locale}.mo); German and English, see README. */
	static function () {
		load_child_theme_textdomain( 'bike-maintainer', get_stylesheet_directory() . '/languages' );
	}
);

/**
 * Current language of the website: "de" or "en" (Polylang), "de" without Polylang.
 *
 * @return string
 */
function bike_maintainer_language() {
	$language = function_exists( 'pll_current_language' ) ? pll_current_language() : '';
	return 'en' === $language ? 'en' : 'de';
}

/**
 * URL on the start page of the current language, e.g. "#betrieb" -> /#betrieb or /en/#betrieb.
 *
 * @param string $fragment Optional fragment without "#".
 * @return string
 */
function bike_maintainer_home_url( $fragment = '' ) {
	$home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	return trailingslashit( $home ) . ( '' === $fragment ? '' : '#' . $fragment );
}

/**
 * Legal pages per language. The pages themselves are created by scripts/setup-legal.php as drafts; their text belongs
 * to the operator (Epic #48).
 *
 * @param string $page "imprint", "privacy", "terms", "withdrawal" or "cancel".
 * @return string
 */
function bike_maintainer_legal_url( $page ) {
	$slugs    = array(
		'de' => array(
			'imprint'    => 'impressum',
			'privacy'    => 'datenschutz',
			'terms'      => 'agb',
			'withdrawal' => 'widerruf',
			'refunds'    => 'erstattung',
			'cancel'     => 'kuendigen',
		),
		'en' => array(
			'imprint'    => 'legal-notice',
			'privacy'    => 'privacy',
			'terms'      => 'terms',
			'withdrawal' => 'withdrawal',
			'refunds'    => 'refunds',
			'cancel'     => 'cancel',
		),
	);
	$language = bike_maintainer_language();
	return home_url( ( 'en' === $language ? '/en/' : '/' ) . $slugs[ $language ][ $page ] . '/' );
}

/**
 * Forum page in the current language (/forum/ or /en/community/, see scripts/setup-forum.php).
 *
 * @return string
 */
function bike_maintainer_forum_url() {
	$forum = get_page_by_path( 'forum' );
	if ( ! $forum ) {
		return home_url( '/forum/' );
	}
	$id = function_exists( 'pll_get_post' ) ? pll_get_post( $forum->ID ) : $forum->ID;
	return (string) get_permalink( $id ? $id : $forum->ID );
}

/**
 * Feature page in the current language (/funktionen/ or /en/features/, created by scripts/setup-pages.php); the
 * features section of the start page as long as the page does not exist.
 *
 * @return string
 */
function bike_maintainer_features_url() {
	$page = get_page_by_path( 'funktionen' );
	if ( ! $page ) {
		return bike_maintainer_home_url( 'funktionen' );
	}
	$id = function_exists( 'pll_get_post' ) ? pll_get_post( $page->ID ) : $page->ID;
	return (string) get_permalink( $id ? $id : $page->ID );
}

/**
 * Screenshot of the app in the language of the website (assets/screenshots/de|en/, made by tools/screenshots).
 *
 * @param string $name File name without extension, e.g. "dashboard".
 * @return string
 */
function bike_maintainer_screenshot_url( $name ) {
	return get_theme_file_uri( 'assets/screenshots/' . bike_maintainer_language() . '/' . $name . '.webp' );
}

/*
 * Block templates run shortcodes before the blocks inside them are rendered, so a shortcode block inside a pattern
 * (like the language switcher in the header) would stay raw text. Run them when the block itself is rendered.
 */
add_filter( 'render_block_core/shortcode', 'do_shortcode' );

add_shortcode(
	'bm_language_switcher',
	/**
	 * "DE | EN" switcher like in the app; links to the translation of the current page if there is one, otherwise to
	 * the start page of the language. Empty without Polylang.
	 *
	 * @return string
	 */
	static function () {
		if ( ! function_exists( 'pll_the_languages' ) ) {
			return '';
		}
		$languages = pll_the_languages(
			array(
				'raw'                    => 1,
				'hide_if_no_translation' => 0,
			)
		);
		if ( empty( $languages ) ) {
			return '';
		}
		$links = '';
		foreach ( $languages as $language ) {
			$links .= sprintf(
				'<a href="%1$s" hreflang="%2$s" lang="%2$s"%3$s>%4$s</a>',
				esc_url( $language['url'] ),
				esc_attr( $language['locale'] ? str_replace( '_', '-', $language['locale'] ) : $language['slug'] ),
				$language['current_lang'] ? ' aria-current="true"' : '',
				esc_html( strtoupper( $language['slug'] ) )
			);
		}
		return sprintf(
			'<nav class="bm-language-switcher" aria-label="%1$s">%2$s</nav>',
			esc_attr__( 'Language', 'bike-maintainer' ),
			$links
		);
	}
);

add_action(
	'init',
	/** Groups our patterns in the inserter. */
	static function () {
		register_block_pattern_category(
			'bike-maintainer',
			array( 'label' => __( 'Bike Maintainer', 'bike-maintainer' ) )
		);
	}
);

/*
 * Forum members (subscribers) never need the WordPress admin: no admin bar, and after login they go to the forum
 * instead of their profile in /wp-admin/.
 */
add_filter(
	'show_admin_bar',
	/**
	 * Admin bar only for users who can edit content.
	 *
	 * @param bool $show Whether to show the admin bar.
	 * @return bool
	 */
	static function ( $show ) {
		return $show && current_user_can( 'edit_posts' );
	}
);

add_filter(
	'login_redirect',
	/**
	 * Sends forum members to the forum after login unless another target was requested.
	 *
	 * @param string           $redirect_to           Target URL.
	 * @param string           $requested_redirect_to Target requested by the form.
	 * @param WP_User|WP_Error $user                  Logged-in user.
	 * @return string
	 */
	static function ( $redirect_to, $requested_redirect_to, $user ) {
		// The login form sends the admin dashboard as target by default; anything else was asked for explicitly.
		$explicit = '' !== $requested_redirect_to && untrailingslashit( admin_url() ) !== untrailingslashit( $requested_redirect_to );
		if ( $explicit || ! $user instanceof WP_User || $user->has_cap( 'edit_posts' ) ) {
			return $redirect_to;
		}
		return bike_maintainer_forum_url();
	},
	10,
	3
);

add_action(
	'wp',
	/**
	 * Asgaros Forum reads the date and time formats when it loads, before Polylang knows the language of the request;
	 * read them again once it does, so English pages get the English formats.
	 */
	static function () {
		global $asgarosforum;
		if ( is_object( $asgarosforum ) && property_exists( $asgarosforum, 'date_format' ) ) {
			$asgarosforum->date_format = get_option( 'date_format' );
			$asgarosforum->time_format = get_option( 'time_format' );
		}
	}
);

/*
 * Login, registration and lost password (wp-login.php): design of the website instead of the white WordPress page,
 * logo and name of the website linking to its start page.
 */
add_action(
	'login_enqueue_scripts',
	/** Stylesheet of the login page. */
	static function () {
		wp_enqueue_style(
			'bike-maintainer-login',
			get_stylesheet_directory_uri() . '/assets/css/login.css',
			array( 'login' ),
			wp_get_theme()->get( 'Version' )
		);
	}
);

add_filter(
	'login_headerurl',
	/**
	 * The logo above the form links to the start page of the website, not to wordpress.org.
	 *
	 * @return string
	 */
	static function () {
		return bike_maintainer_home_url();
	}
);

add_filter(
	'login_headertext',
	/**
	 * Name of the website next to the logo.
	 *
	 * @return string
	 */
	static function () {
		return 'bike-maintainer.de';
	}
);

/*
 * Subscription of the portal (Epic stargazer74/bike-maintainer-backend#136). Price and trial length come from the
 * environment of the deployment, never from this repository: BM_SUBSCRIPTION_PRICE (yearly gross price in euros,
 * e.g. 9.99 or 9,99) and BM_SUBSCRIPTION_TRIAL_DAYS (the same variable the backend reads). Without a price the website
 * shows no offer, no subscription questions and no links to terms, withdrawal and cancellation – it looks as before.
 */

/**
 * Yearly price formatted for the current language ("9,99 €" or "€9.99"), empty if none or an invalid one is set.
 *
 * @return string
 */
function bike_maintainer_subscription_price() {
	$raw = str_replace( ',', '.', trim( (string) getenv( 'BM_SUBSCRIPTION_PRICE' ) ) );
	if ( ! preg_match( '/^\d{1,4}(\.\d{1,2})?$/', $raw ) || (float) $raw <= 0 ) {
		return '';
	}
	return 'en' === bike_maintainer_language()
		? '€' . number_format( (float) $raw, 2, '.', ',' )
		: number_format( (float) $raw, 2, ',', '.' ) . "\u{00A0}€";
}

/**
 * Length of the free trial in days, 0 if not set.
 *
 * @return int
 */
function bike_maintainer_trial_days() {
	$days = trim( (string) getenv( 'BM_SUBSCRIPTION_TRIAL_DAYS' ) );
	return ctype_digit( $days ) ? (int) $days : 0;
}

/**
 * Whether the subscription is offered on the website (a price is configured).
 *
 * @return bool
 */
function bike_maintainer_subscription_offered() {
	return '' !== bike_maintainer_subscription_price();
}

/**
 * Sentence about the free trial, with its length if one is configured.
 *
 * @return string
 */
function bike_maintainer_trial_sentence() {
	$days = bike_maintainer_trial_days();
	if ( $days <= 0 ) {
		return __( 'Try it for free first, no payment details needed.', 'bike-maintainer' );
	}
	/* translators: %d: length of the free trial in days */
	return sprintf( _n( 'Try it for free for %d day, no payment details needed.', 'Try it for free for %d days, no payment details needed.', $days, 'bike-maintainer' ), $days );
}

/**
 * Full-width buttons, rendered from block markup so WordPress adds the layout and style variation classes and CSS
 * (the "secondary" style is generated per block instance).
 *
 * @param array<int, array{0: string, 1: string, 2?: bool}> $buttons List of array( URL, label, secondary ).
 * @return string
 */
function bike_maintainer_buttons( $buttons ) {
	$markup = '';
	foreach ( $buttons as $button ) {
		$secondary = ! empty( $button[2] );
		$markup   .= sprintf(
			'<!-- wp:button {"width":100%1$s} --><div class="wp-block-button has-custom-width wp-block-button__width-100%2$s"><a class="wp-block-button__link wp-element-button" href="%3$s">%4$s</a></div><!-- /wp:button -->',
			$secondary ? ',"className":"is-style-secondary"' : '',
			$secondary ? ' is-style-secondary' : '',
			esc_url( $button[0] ),
			esc_html( $button[1] )
		);
	}
	return do_blocks(
		'<!-- wp:buttons {"className":"bm-offer__buttons"} --><div class="wp-block-buttons bm-offer__buttons">' . $markup . '</div><!-- /wp:buttons -->'
	);
}

add_shortcode(
	'bm_portal_offer',
	/**
	 * Price, trial and buttons of the "In the portal" card. The subscription itself is taken out in the app (account
	 * page), because it belongs to an account; the app asks for the login first and returns there. Without a
	 * configured price only the button to the app, as before.
	 *
	 * @return string
	 */
	static function () {
		$app = bike_maintainer_app_url();
		if ( ! bike_maintainer_subscription_offered() ) {
			return bike_maintainer_buttons( array( array( $app, __( 'Open the web app', 'bike-maintainer' ) ) ) );
		}
		$seller = sprintf(
			/* translators: 1: link to the terms, 2: link to the withdrawal information, 3: link to the refund policy */
			__( 'Sold and invoiced by our reseller Paddle.com (merchant of record). Our %1$s, the %2$s and our %3$s apply.', 'bike-maintainer' ),
			'<a href="' . esc_url( bike_maintainer_legal_url( 'terms' ) ) . '">' . esc_html__( 'terms', 'bike-maintainer' ) . '</a>',
			'<a href="' . esc_url( bike_maintainer_legal_url( 'withdrawal' ) ) . '">' . esc_html__( 'information on the right of withdrawal', 'bike-maintainer' ) . '</a>',
			'<a href="' . esc_url( bike_maintainer_legal_url( 'refunds' ) ) . '">' . esc_html__( 'refund policy', 'bike-maintainer' ) . '</a>'
		);
		return '<div class="bm-offer">'
			. '<p class="bm-offer__price"><span class="bm-offer__amount">' . esc_html( bike_maintainer_subscription_price() ) . '</span> '
			. '<span class="bm-offer__period">' . esc_html__( 'per year', 'bike-maintainer' ) . '</span></p>'
			. '<p class="bm-offer__note">' . esc_html__( 'Including VAT · one price for all your vehicles', 'bike-maintainer' ) . '</p>'
			. '<p class="bm-offer__trial">' . esc_html( bike_maintainer_trial_sentence() ) . ' '
			. esc_html__( 'Afterwards your data stays readable – costs only arise if you take out a subscription.', 'bike-maintainer' ) . '</p>'
			. bike_maintainer_buttons(
				array(
					array( $app . '/registrieren', __( 'Try for free', 'bike-maintainer' ) ),
					array( $app . '/konto', __( 'Take out a subscription', 'bike-maintainer' ), true ),
				)
			)
			. '<p class="bm-offer__seller">' . wp_kses( $seller, array( 'a' => array( 'href' => array() ) ) ) . '</p>'
			. '</div>';
	}
);

add_shortcode(
	'bm_subscription_faq',
	/**
	 * Questions about price, trial and cancellation for the FAQ; empty without a configured price.
	 *
	 * @return string
	 */
	static function () {
		if ( ! bike_maintainer_subscription_offered() ) {
			return '';
		}
		$items  = array(
			__( 'What does Bike Maintainer cost?', 'bike-maintainer' ) => sprintf(
				/* translators: 1: yearly price, 2: sentence about the free trial */
				__( 'In the portal %1$s per year including VAT – one price for all your vehicles. %2$s Household mode on your own computer is free.', 'bike-maintainer' ),
				bike_maintainer_subscription_price(),
				bike_maintainer_trial_sentence()
			),
			__( 'What happens after the trial?', 'bike-maintainer' ) => __( 'Nothing is charged. Your account becomes read-only: you can still view, export and delete your data, but not add or change anything. With a subscription you carry on where you left off.', 'bike-maintainer' ),
			__( 'How do I cancel?', 'bike-maintainer' ) => sprintf(
				/* translators: %s: link "Cancel contracts here" */
				__( 'In the app under Account → “Manage subscription”, or without logging in via %s at the bottom of every page. The first year is the minimum term; after that you can cancel at any time with one month’s notice and get back what you paid in advance for the rest of the year. Your data stays readable afterwards.', 'bike-maintainer' ),
				'<a href="' . esc_url( bike_maintainer_legal_url( 'cancel' ) ) . '">' . esc_html__( 'Cancel contracts here', 'bike-maintainer' ) . '</a>'
			),
		);
		$markup = '';
		foreach ( $items as $question => $answer ) {
			$markup .= '<details class="wp-block-details"><summary>' . esc_html( $question ) . '</summary>'
				. '<p class="has-accent-4-color has-text-color" style="font-size:0.9rem">'
				. wp_kses( $answer, array( 'a' => array( 'href' => array() ) ) ) . '</p></details>';
		}
		return $markup;
	}
);
