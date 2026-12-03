<?php
/**
 * 5F Ranch theme functions.
 *
 * @package 5f-ranch
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FIVEF_VERSION', wp_get_theme()->get( 'Version' ) );

/**
 * Theme supports.
 */
function fivef_setup() {
	add_theme_support( 'editor-styles' );
	add_editor_style( 'style.css' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
}
add_action( 'after_setup_theme', 'fivef_setup' );

/**
 * Front-end stylesheet.
 */
function fivef_enqueue_assets() {
	// Version by file time so every deploy busts browser and CDN caches.
	wp_enqueue_style( 'fivef-style', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );

	// Gallery filter buttons.
	if ( is_page( 'gallery' ) ) {
		$js = 'assets/js/gallery-filter.js';
		wp_enqueue_script( 'fivef-gallery-filter', get_theme_file_uri( $js ), array(), (string) filemtime( get_theme_file_path( $js ) ), array( 'strategy' => 'defer' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'fivef_enqueue_assets' );

/**
 * Preload the heading and body fonts so the hero renders without a flash.
 */
function fivef_preload_fonts() {
	foreach ( array( 'cinzel-latin.woff2', 'montserrat-latin.woff2' ) as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/' . $font ) )
		);
	}
}
add_action( 'wp_head', 'fivef_preload_fonts', 1 );

/**
 * Block style variations, selectable in the editor's Styles panel.
 */
function fivef_register_block_styles() {
	$styles = array(
		'core/group'     => array(
			'paper'  => __( 'Paper card', '5f-ranch' ),
			'ticket' => __( 'Ticket', '5f-ranch' ),
			'card'   => __( 'Hover card', '5f-ranch' ),
		),
		'core/heading'   => array(
			'eyebrow' => __( 'Eyebrow', '5f-ranch' ),
			'ruled'   => __( 'Ruled', '5f-ranch' ),
			'script'  => __( 'Script', '5f-ranch' ),
		),
		'core/paragraph' => array(
			'tracked' => __( 'Tracked caps', '5f-ranch' ),
			'script'  => __( 'Script', '5f-ranch' ),
		),
		'core/image'     => array(
			'torn' => __( 'Torn edge', '5f-ranch' ),
		),
		'core/list'      => array(
			'checks' => __( 'Gold checks', '5f-ranch' ),
		),
	);

	foreach ( $styles as $block => $variations ) {
		foreach ( $variations as $name => $label ) {
			register_block_style(
				$block,
				array(
					'name'  => $name,
					'label' => $label,
				)
			);
		}
	}
}
add_action( 'init', 'fivef_register_block_styles' );

/**
 * Pattern categories.
 */
function fivef_register_pattern_categories() {
	register_block_pattern_category( '5f-ranch', array( 'label' => __( '5F Ranch', '5f-ranch' ) ) );
	register_block_pattern_category( '5f-ranch-pages', array( 'label' => __( '5F Ranch: Full pages', '5f-ranch' ) ) );
}
add_action( 'init', 'fivef_register_pattern_categories' );

/**
 * Theme asset URL helper for patterns.
 *
 * @param string $file Path relative to assets/images.
 * @return string
 */
function fivef_img( $file ) {
	return esc_url( get_theme_file_uri( 'assets/images/' . $file ) );
}

/**
 * Contact details used across patterns, kept in one place.
 *
 * @return array
 */
function fivef_contacts() {
	return array(
		'management'   => array(
			'label' => __( 'Ranch Management', '5f-ranch' ),
			'phone' => '817-225-8648',
		),
		'booking'      => array(
			'label' => __( 'Hunt & Booking Information', '5f-ranch' ),
			'phone' => '817-703-3689',
		),
		'location'     => __( 'Alvord, Texas', '5f-ranch' ),
		'location_sub' => __( 'Less than an hour from Fort Worth, with easy access directly off Highway 287', '5f-ranch' ),
	);
}

/**
 * tel: link helper.
 *
 * @param string $phone Phone number as displayed.
 * @return string
 */
function fivef_tel( $phone ) {
	return esc_url( 'tel:+1' . preg_replace( '/\D/', '', $phone ) );
}

/**
 * Link to the booking calendar (5F Ranch Booking plugin) for a hunt type, or to
 * the contact form when the plugin isn't active.
 *
 * @param string $type Hunt type: hog or duck.
 * @return string Unescaped URL.
 */
function fivef_book_url( $type = 'hog' ) {
	if ( ! function_exists( 'fivef_bk_types' ) ) {
		return fivef_inquiry_url( 'duck' === $type ? 'Something else' : 'Thermal Hog Hunt weekend' );
	}
	return add_query_arg( 'type', $type, home_url( '/book/' ) );
}

/**
 * Link to the contact form with the "I'm interested in" choice preselected
 * (the form's select uses default:get, so it reads ?your-interest=).
 *
 * @param string $interest One of the form's options, e.g. "Private / group weekend".
 * @return string Unescaped URL.
 */
function fivef_inquiry_url( $interest ) {
	return add_query_arg( 'your-interest', rawurlencode( $interest ), home_url( '/contact/' ) ) . '#message';
}

/**
 * Render another pattern file's markup so full-page patterns can reuse sections.
 *
 * @param string $slug Pattern file name without extension.
 * @return string
 */
function fivef_section( $slug ) {
	$file = get_theme_file_path( 'patterns/' . sanitize_file_name( $slug ) . '.php' );
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	include $file;
	return ob_get_clean();
}

/**
 * Ranch photo slots: assets/photos/{slot}.jpg. A slot without its own photo
 * borrows a related one, and finally a placeholder, so layouts never break.
 */
function fivef_photo_alternates() {
	return array(
		'stock-tank'     => array( 'doves-lake' ),
		'creek-bottom'   => array( 'creek' ),
		'ranch-overview' => array( 'aerial-ponds' ),
		'headquarters'   => array( 'quarry-lake' ),
		'hog-hunt-1'     => array( 'creek-bottom', 'creek' ),
		'hog-hunt-2'     => array( 'creek-bottom', 'creek' ),
		'hog-hunt-3'     => array( 'creek-bottom', 'creek' ),
		'hog-pair'       => array( 'creek-bottom', 'creek' ),
	);
}

/**
 * Resolve a slot to the slot whose photo file actually exists.
 *
 * @param string $slot Photo slot name.
 * @return string|null Slot name with a file, or null.
 */
function fivef_photo_slot( $slot ) {
	$alts = fivef_photo_alternates();
	foreach ( array_merge( array( $slot ), isset( $alts[ $slot ] ) ? $alts[ $slot ] : array() ) as $candidate ) {
		if ( file_exists( get_theme_file_path( 'assets/photos/' . sanitize_file_name( $candidate ) . '.jpg' ) ) ) {
			return $candidate;
		}
	}
	return null;
}

/**
 * URL for a photo slot.
 *
 * @param string $slot     Photo slot name.
 * @param string $fallback Placeholder file in assets/images when no photo exists.
 * @return string Escaped URL.
 */
function fivef_photo( $slot, $fallback = 'hero-sunset.svg' ) {
	$found = fivef_photo_slot( $slot );
	if ( $found ) {
		return esc_url( get_theme_file_uri( 'assets/photos/' . $found . '.jpg' ) );
	}
	return fivef_img( $fallback );
}

/**
 * Navigation block "ref" attribute for the menu named "Main Menu", so the
 * header and footer always show that menu (edit it in Appearance → Editor →
 * Navigation). Without it the block falls back to the newest menu.
 *
 * @return string JSON fragment such as `"ref":12,` or an empty string.
 */
function fivef_nav_ref() {
	static $ref = null;
	if ( null === $ref ) {
		$nav = get_posts(
			array(
				'post_type'   => 'wp_navigation',
				'title'       => 'Main Menu',
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		$ref = $nav ? '"ref":' . (int) $nav[0] . ',' : '';
	}
	return $ref;
}

/**
 * Alt text for whichever photo a slot resolves to.
 *
 * @param string $slot Photo slot name.
 * @return string Escaped alt text.
 */
function fivef_photo_alt( $slot ) {
	$alts  = array(
		'aerial-ponds'   => __( 'Aerial view of the ranch ponds, pasture and a dirt ranch road', '5f-ranch' ),
		'long-pond'      => __( 'Long brush-lined pond between open pastures', '5f-ranch' ),
		'quarry-lake'    => __( 'Aerial view of the ranch lake with rock ledges and surrounding timber', '5f-ranch' ),
		'geese-lake'     => __( 'Canada geese on the ranch lake below a rock bluff', '5f-ranch' ),
		'doves-lake'     => __( 'Mourning doves flying over the tree line above a ranch lake', '5f-ranch' ),
		'stock-tank'     => __( 'Open pasture and stock tank on the dove hunting area', '5f-ranch' ),
		'creek'          => __( 'Creek winding through dense brush and timber', '5f-ranch' ),
		'creek-bottom'   => __( 'Timbered creek bottom between open pastures', '5f-ranch' ),
		'ranch-overview' => __( 'Aerial view across the ranch: pasture, tree lines and stock tanks', '5f-ranch' ),
		'headquarters'   => __( 'Ranch headquarters with the 5F barn, pens and pond', '5f-ranch' ),
		'hog-hunt-1'     => __( 'Hunter with a large feral hog taken at night on 5F Ranch', '5f-ranch' ),
		'hog-hunt-2'     => __( 'Hunter with a thermal-scoped rifle and a feral hog taken at night', '5f-ranch' ),
		'hog-hunt-3'     => __( 'Hunter kneeling beside a feral hog after a night hunt', '5f-ranch' ),
		'hog-hunt-4'     => __( 'Hunter with a suppressed, thermal-scoped rifle beside a feral hog taken at night', '5f-ranch' ),
		'hog-hunt-5'     => __( 'Smiling hunter kneeling behind a big black feral boar with tusks, taken at night', '5f-ranch' ),
		'hog-pair'       => __( 'Two feral hogs taken on a night hunt, with a thermal-scoped rifle', '5f-ranch' ),
		'hero-thermal'         => __( 'Thermal-style night view of 5F Ranch pasture and stock tank with feral hogs in a riflescope reticle (illustrated)', '5f-ranch' ),
		'gallery-banner'       => __( 'Trail camera photo of feral hogs at a feeder on 5F Ranch', '5f-ranch' ),
		'hero-trailcam'            => __( 'Infrared trail camera photo of a sounder of feral hogs feeding at night on 5F Ranch', '5f-ranch' ),
		'dove-fields'          => __( 'Aerial view of 5F Ranch fields and tree lines on the dove hunting area', '5f-ranch' ),
		'pricing-banner'       => __( 'Trail camera photo of a big sounder of feral hogs on 5F Ranch at night', '5f-ranch' ),
		'duck-banner'          => __( 'Duck decoys on a 5F Ranch pond under a red sunrise', '5f-ranch' ),
		'hog-boar-banner'      => __( 'Infrared trail camera photo of a big feral boar on 5F Ranch at dusk', '5f-ranch' ),
		'thermal-ranch-banner' => __( 'Thermal-style night view of feral hogs crossing 5F Ranch pasture (illustrated)', '5f-ranch' ),
	);
	$found = fivef_photo_slot( $slot );
	$key   = $found ? $found : $slot;
	return esc_attr( isset( $alts[ $key ] ) ? $alts[ $key ] : __( '5F Ranch', '5f-ranch' ) );
}

/**
 * Contact Form 7: keep the form markup exactly as written (no auto <p>/<br>),
 * so the theme's form styles control the layout.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/**
 * Favicons. The crisp SVG (letters only, made for 16-32px tabs) is always
 * offered; modern browsers prefer it. The .ico and touch icon are only
 * printed when no Site Icon is set, since WordPress prints its own then.
 */
function fivef_favicons() {
	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) ) );
	if ( has_site_icon() ) {
		return;
	}
	printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( get_theme_file_uri( 'assets/images/favicon.ico' ) ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/images/apple-touch-icon.png' ) ) );
}
add_action( 'wp_head', 'fivef_favicons', 2 );

/**
 * Gallery photos, listed in assets/gallery/gallery.json:
 * [{ "file": "...jpg", "alt": "...", "caption": "...", "featured": true }]
 *
 * @param bool|null $featured true = featured only, false = the rest, null = all.
 * @param string    $set      Folder under assets/ holding the photos and <set>.json (gallery, duck).
 * @return array
 */
function fivef_gallery_items( $featured = null, $set = 'gallery' ) {
	$set   = sanitize_key( $set );
	$file  = get_theme_file_path( 'assets/' . $set . '/' . $set . '.json' );
	$items = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
	$items = is_array( $items ) ? $items : array();
	$items = array_values(
		array_filter(
			$items,
			static function ( $item ) use ( $featured, $set ) {
				$dir = empty( $item['dir'] ) ? $set : sanitize_key( $item['dir'] );
				if ( empty( $item['file'] ) || ! file_exists( get_theme_file_path( 'assets/' . $dir . '/' . $item['file'] ) ) ) {
					return false;
				}
				return null === $featured || (bool) ( ! empty( $item['featured'] ) ) === $featured;
			}
		)
	);
	// Filter category on the Gallery page: from the item, or the set's default.
	$cats = array(
		'gallery' => 'hogs',
		'duck'    => 'ducks',
		'dove'    => 'dove',
		'ranch'   => 'ranch',
	);
	foreach ( $items as $i => $item ) {
		$items[ $i ]['dir'] = empty( $item['dir'] ) ? $set : sanitize_key( $item['dir'] );
		$items[ $i ]['cat'] = empty( $item['cat'] ) ? ( isset( $cats[ $set ] ) ? $cats[ $set ] : $set ) : sanitize_key( $item['cat'] );
	}
	return $items;
}

/**
 * Gallery block markup (core/gallery with click-to-enlarge images).
 *
 * @param array $items   Items from fivef_gallery_items().
 * @param int    $columns Columns on desktop.
 * @param string $class   Extra class for the gallery.
 * @return string
 */
function fivef_gallery_markup( $items, $columns = 3, $class = '' ) {
	$class = trim( 'fivef-gallery ' . sanitize_html_class( $class ) );
	if ( ! $items ) {
		return '';
	}
	$out = '<!-- wp:gallery {"columns":' . (int) $columns . ',"linkTo":"none","sizeSlug":"full","align":"wide","className":"' . $class . '"} -->' . "\n"
		. '<figure class="wp-block-gallery alignwide has-nested-images columns-' . (int) $columns . ' is-cropped ' . $class . '">';
	foreach ( $items as $item ) {
		$caption = ! empty( $item['caption'] ) ? '<figcaption class="wp-element-caption">' . esc_html( $item['caption'] ) . '</figcaption>' : '';
		$cat     = empty( $item['cat'] ) ? '' : 'fivef-cat-' . sanitize_html_class( $item['cat'] );
		$out    .= '<!-- wp:image {"lightbox":{"enabled":true},"sizeSlug":"full","linkDestination":"none"' . ( $cat ? ',"className":"' . $cat . '"' : '' ) . '} -->' . "\n"
			. '<figure class="wp-block-image size-full' . ( $cat ? ' ' . $cat : '' ) . '"><img src="' . esc_url( get_theme_file_uri( 'assets/' . ( isset( $item['dir'] ) ? $item['dir'] : 'gallery' ) . '/' . $item['file'] ) ) . '" alt="' . esc_attr( isset( $item['alt'] ) ? $item['alt'] : '' ) . '"/>' . $caption . '</figure>' . "\n"
			. '<!-- /wp:image -->' . "\n\n";
	}
	return $out . '</figure>' . "\n" . '<!-- /wp:gallery -->';
}

/**
 * Coming Soon mode: while the fivef_coming_soon option is on, visitors who aren't logged in
 * see a holding page (HTTP 503, so search engines come back later). Logged-in users,
 * wp-admin, the login page, REST and cron work as normal. The deploy sets the option from
 * $fivef_coming_soon at the top of setup/site-setup.php.
 */
function fivef_coming_soon() {
	if ( ! get_option( 'fivef_coming_soon' ) || is_user_logged_in() || is_admin() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( false !== strpos( (string) ( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '' ), 'wp-login.php' ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		return;
	}
	nocache_headers();
	status_header( 503 );
	header( 'Retry-After: 86400' );
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
	$logo = esc_url( get_theme_file_uri( 'assets/images/logo-stacked-cream.svg' ) );
	$bg   = esc_url( get_theme_file_uri( 'assets/photos/hero-trailcam.jpg' ) );
	?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?> · Coming Soon</title>
<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/images/favicon.svg' ) ); ?>" type="image/svg+xml">
<style>
	html, body { height: 100%; margin: 0; }
	body {
		display: flex; align-items: center; justify-content: center; text-align: center;
		padding: 1.5rem; box-sizing: border-box;
		background: #0e0d0b url('<?php echo $bg; // phpcs:ignore ?>') center / cover no-repeat;
		color: #f3ead8; font-family: Georgia, 'Times New Roman', serif;
	}
	body::before { content: ""; position: fixed; inset: 0; background: rgba(14, 13, 11, 0.78); }
	main { position: relative; max-width: 560px; }
	img { width: 200px; max-width: 60vw; height: auto; }
	h1 { font-weight: 400; letter-spacing: 0.08em; text-transform: uppercase; font-size: clamp(1.8rem, 6vw, 2.8rem); margin: 1.5rem 0 0.5rem; color: #d9c8a9; }
	p { font-size: 1.05rem; line-height: 1.6; margin: 0; }
	.rule { width: 60px; height: 1px; background: #c8963e; margin: 1.25rem auto; }
	.small { font-size: 0.85rem; letter-spacing: 0.14em; text-transform: uppercase; color: #c8963e; }
</style>
</head>
<body>
<main>
	<img src="<?php echo $logo; // phpcs:ignore ?>" alt="5F Ranch, Alvord, Texas">
	<h1>Coming Soon</h1>
	<div class="rule"></div>
	<p>Our new website is on its way.</p>
</main>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'fivef_coming_soon', 0 );

// In Coming Soon mode, don't take new bookings from logged-out visitors.
add_filter(
	'rest_pre_dispatch',
	static function ( $result, $server, $request ) {
		if ( get_option( 'fivef_coming_soon' ) && ! is_user_logged_in() && 0 === strpos( $request->get_route(), '/fivef/v1/book' ) ) {
			return new WP_Error( 'fivef_coming_soon', 'Online booking is not available right now.', array( 'status' => 503 ) );
		}
		return $result;
	},
	10,
	3
);
