<?php
/**
 * Idempotent Demo Data & User Seeder for DJ Shows Manager.
 *
 * Creates realistic dj_artist users, show_category & show_genre terms,
 * audio shows/mixes with local GD cover art, and upcoming/past dj_gig posts.
 *
 * Runnable via:
 * - WP-CLI: `wp djsm seed-demo`
 * - Admin UI: Shows -> Demo Seeder (requires `manage_options` + nonce)
 * - Direct PHP call: `djsm_seed_demo_data()`
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates a stylized local PNG image using PHP GD and registers it as a WP attachment.
 * Idempotent via `_djsm_demo_slug` post meta.
 *
 * @param string $slug        Unique identifier for idempotency.
 * @param string $title       Attachment title.
 * @param string $accent_hex  Hex color for accent (e.g. '#00f3ff').
 * @param string $bg_hex      Hex color for background (e.g. '#120417').
 * @param string $initials    1-3 character label rendered in the center.
 * @param int    $size        Width & height in pixels.
 * @return array{id:int, url:string, created:bool}|null
 */
function djsm_demo_ensure_image( $slug, $title, $accent_hex, $bg_hex, $initials = 'DJ', $size = 600 ) {
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_djsm_demo_slug',
			'meta_value'     => $slug,
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $existing ) ) {
		$att_id = (int) $existing[0];
		$url    = wp_get_attachment_url( $att_id );
		if ( $url ) {
			return array(
				'id'      => $att_id,
				'url'     => $url,
				'created' => false,
			);
		}
	}

	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return null;
	}

	$upload_dir = wp_upload_dir();
	if ( ! empty( $upload_dir['error'] ) ) {
		return null;
	}

	$demo_dir = trailingslashit( $upload_dir['basedir'] ) . 'djsm-demo';
	if ( ! file_exists( $demo_dir ) ) {
		wp_mkdir_p( $demo_dir );
	}

	$filename = sanitize_file_name( $slug . '.png' );
	$filepath = trailingslashit( $demo_dir ) . $filename;

	$parse_hex = static function( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	};

	list( $br, $bg, $bb ) = $parse_hex( $bg_hex );
	list( $ar, $ag, $ab ) = $parse_hex( $accent_hex );

	$img = imagecreatetruecolor( $size, $size );
	if ( ! $img ) {
		return null;
	}

	// Subtle vertical gradient background.
	for ( $y = 0; $y < $size; $y++ ) {
		$ratio = $y / $size;
		$r     = (int) max( 0, min( 255, $br + ( $ar - $br ) * $ratio * 0.22 ) );
		$g     = (int) max( 0, min( 255, $bg + ( $ag - $bg ) * $ratio * 0.22 ) );
		$b     = (int) max( 0, min( 255, $bb + ( $ab - $bb ) * $ratio * 0.22 ) );
		$line_color = imagecolorallocate( $img, $r, $g, $b );
		imageline( $img, 0, $y, $size, $y, $line_color );
	}

	$accent_color = imagecolorallocate( $img, $ar, $ag, $ab );
	$soft_accent  = imagecolorallocatealpha( $img, $ar, $ag, $ab, 85 );
	$white        = imagecolorallocate( $img, 245, 245, 248 );

	// Concentric vinyl-style rings.
	$cx = (int) ( $size / 2 );
	$cy = (int) ( $size / 2 );
	for ( $radius = (int) ( $size * 0.25 ); $radius <= (int) ( $size * 0.85 ); $radius += (int) ( $size * 0.12 ) ) {
		imageellipse( $img, $cx, $cy, $radius, $radius, $soft_accent );
	}

	// Inner badge circle.
	$badge_d = (int) ( $size * 0.34 );
	imagefilledellipse( $img, $cx, $cy, $badge_d, $badge_d, $accent_color );

	// Centered initials using built-in GD font 5.
	$label  = strtoupper( substr( $initials, 0, 3 ) );
	$font   = 5;
	$fw     = imagefontwidth( $font ) * strlen( $label );
	$fh     = imagefontheight( $font );
	$tx     = (int) ( $cx - $fw / 2 );
	$ty     = (int) ( $cy - $fh / 2 );
	$dark   = imagecolorallocate( $img, $br, $bg, $bb );
	imagestring( $img, $font, $tx, $ty, $label, $dark );

	// Subtle corner mark.
	imagestring( $img, 3, 20, $size - 32, 'DJ-LINKS', $white );

	imagepng( $img, $filepath );
	imagedestroy( $img );

	$filetype   = wp_check_filetype( $filename, null );
	$attachment = array(
		'guid'           => trailingslashit( $upload_dir['baseurl'] ) . 'djsm-demo/' . $filename,
		'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'image/png',
		'post_title'     => sanitize_text_field( $title ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	);

	$att_id = wp_insert_attachment( $attachment, $filepath );
	if ( is_wp_error( $att_id ) || ! $att_id ) {
		return null;
	}

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$attach_data = wp_generate_attachment_metadata( $att_id, $filepath );
	if ( is_array( $attach_data ) ) {
		wp_update_attachment_metadata( $att_id, $attach_data );
	}

	update_post_meta( $att_id, '_djsm_demo_slug', $slug );

	return array(
		'id'      => (int) $att_id,
		'url'     => wp_get_attachment_url( $att_id ),
		'created' => true,
	);
}

/**
 * Ensures a taxonomy term exists and returns its term_id.
 *
 * @param string $name     Display name.
 * @param string $slug     Term slug.
 * @param string $taxonomy Taxonomy name.
 * @param bool   $created  Output flag indicating whether term was newly created.
 * @return int
 */
function djsm_demo_ensure_term( $name, $slug, $taxonomy, &$created = false ) {
	$created = false;
	$term    = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term && ! is_wp_error( $term ) ) {
		return (int) $term->term_id;
	}

	$inserted = wp_insert_term(
		$name,
		$taxonomy,
		array( 'slug' => $slug )
	);

	if ( is_wp_error( $inserted ) ) {
		if ( isset( $inserted->error_data['term_exists'] ) ) {
			return (int) $inserted->error_data['term_exists'];
		}
		return 0;
	}

	$created = true;
	return (int) $inserted['term_id'];
}

/**
 * Seeds realistic demo users, taxonomy terms, shows, and gigs idempotently.
 *
 * @return array<string, int> Summary counts of created/existing records.
 */
function djsm_seed_demo_data() {
	$stats = array(
		'users_created'       => 0,
		'users_existing'      => 0,
		'categories_created'  => 0,
		'genres_created'      => 0,
		'shows_created'       => 0,
		'shows_existing'      => 0,
		'gigs_created'        => 0,
		'gigs_existing'       => 0,
		'attachments_created' => 0,
	);

	// Ensure dj_artist role exists even if activation hook was not re-run.
	if ( ! get_role( 'dj_artist' ) && function_exists( 'djsm_activate_plugin' ) ) {
		djsm_activate_plugin();
	}

	// 1. Seed show_category terms.
	$categories = array(
		'mix'      => 'Mix',
		'radio'    => 'Radio',
		'playlist' => 'Playlist',
		'live-set' => 'Live Set',
		'podcast'  => 'Podcast',
	);
	foreach ( $categories as $slug => $name ) {
		$was_created = false;
		djsm_demo_ensure_term( $name, $slug, 'show_category', $was_created );
		if ( $was_created ) {
			$stats['categories_created']++;
		}
	}

	// 2. Seed show_genre terms.
	$genres = array(
		'techno'       => 'Techno',
		'house'        => 'House',
		'deep-house'   => 'Deep House',
		'minimal'      => 'Minimal',
		'disco'        => 'Disco',
		'disco-house'  => 'Disco House',
		'funk'         => 'Funk',
		'soul'         => 'Soul',
		'jazz'         => 'Jazz',
		'breakbeat'    => 'Breakbeat',
		'ambient'      => 'Ambient',
		'afro-house'   => 'Afro House',
		'uk-garage'    => 'UK Garage',
		'italo-disco'  => 'Italo Disco',
		'dub'          => 'Dub',
	);
	foreach ( $genres as $slug => $name ) {
		$was_created = false;
		djsm_demo_ensure_term( $name, $slug, 'show_genre', $was_created );
		if ( $was_created ) {
			$stats['genres_created']++;
		}
	}

	// 3. Seed realistic dj_artist users.
	$artists_data = array(
		array(
			'user_login'   => 'elena_vance',
			'user_email'   => 'elena.vance@djlinks.demo',
			'first_name'   => 'Elena',
			'last_name'    => 'Vance',
			'display_name' => 'Elena Vance',
			'location'     => 'Berlin, Germany',
			'bio'          => 'Berlin-based selector and resident exploring hypnotic minimal techno, dub textures, and late-night warehouse grooves.',
			'preset'       => 'minimal-berlin',
			'accent'       => '#e0e0e0',
			'bg'           => '#050505',
			'initials'     => 'EV',
			'socials'      => array(
				'dj_soundcloud'       => 'https://soundcloud.com/elenavance-demo',
				'dj_resident_advisor' => 'https://ra.co/dj/elenavance',
				'dj_instagram'        => 'https://instagram.com/elenavance.dj',
				'dj_booking_email'    => 'bookings@elenavance.demo',
			),
		),
		array(
			'user_login'   => 'mateo_sol',
			'user_email'   => 'mateo.sol@djlinks.demo',
			'first_name'   => 'Mateo',
			'last_name'    => 'Sol',
			'display_name' => 'Mateo Sol',
			'location'     => 'Buenos Aires, Argentina',
			'bio'          => 'Vinyl collector weaving Balearic disco, South American funk, and warm Chicago house into sun-drenched marathon sets.',
			'preset'       => 'sunset-amber',
			'accent'       => '#ff7b54',
			'bg'           => '#040b17',
			'initials'     => 'MS',
			'socials'      => array(
				'dj_soundcloud' => 'https://soundcloud.com/mateosol-demo',
				'dj_mixcloud'   => 'https://www.mixcloud.com/mateosol/',
				'dj_spotify'    => 'https://open.spotify.com/artist/mateosol',
				'dj_instagram'  => 'https://instagram.com/mateosol.music',
				'dj_booking_email' => 'hola@mateosol.demo',
			),
		),
		array(
			'user_login'   => 'kaori_takahashi',
			'user_email'   => 'kaori@djlinks.demo',
			'first_name'   => 'Kaori',
			'last_name'    => 'Takahashi',
			'display_name' => 'Kaori Takahashi',
			'location'     => 'Tokyo, Japan',
			'bio'          => 'Sound designer and club DJ bridging Tokyo ambient listening bars with razor-sharp breakbeat and electro.',
			'preset'       => 'neon-cyber',
			'accent'       => '#00f3ff',
			'bg'           => '#120417',
			'initials'     => 'KT',
			'socials'      => array(
				'dj_soundcloud' => 'https://soundcloud.com/kaoritakahashi-demo',
				'dj_youtube'    => 'https://youtube.com/@kaoritakahashi',
				'dj_instagram'  => 'https://instagram.com/kaori.takahashi',
				'dj_booking_email' => 'tokyo@kaoritakahashi.demo',
			),
		),
		array(
			'user_login'   => 'marcus_reed',
			'user_email'   => 'marcus.reed@djlinks.demo',
			'first_name'   => 'Marcus',
			'last_name'    => 'Reed',
			'display_name' => 'Marcus Reed',
			'location'     => 'London, UK',
			'bio'          => 'South London pirate-radio alumnus spinning UK garage, dubplate pressure, and soulful broken-beat rhythms.',
			'preset'       => 'acid-lime',
			'accent'       => '#ccff00',
			'bg'           => '#120417',
			'initials'     => 'MR',
			'socials'      => array(
				'dj_mixcloud'         => 'https://www.mixcloud.com/marcusreed/',
				'dj_resident_advisor' => 'https://ra.co/dj/marcusreed',
				'dj_instagram'        => 'https://instagram.com/marcusreed.uk',
				'dj_booking_email'    => 'agency@marcusreed.demo',
			),
		),
		array(
			'user_login'   => 'amara_diallo',
			'user_email'   => 'amara.diallo@djlinks.demo',
			'first_name'   => 'Amara',
			'last_name'    => 'Diallo',
			'display_name' => 'Amara Diallo',
			'location'     => 'Paris, France',
			'bio'          => 'Curator and DJ celebrating Afro-house percussion, spiritual jazz, and deep soulful electronics across European clubs.',
			'preset'       => 'velvet-purple',
			'accent'       => '#d8b4fe',
			'bg'           => '#061208',
			'initials'     => 'AD',
			'socials'      => array(
				'dj_soundcloud' => 'https://soundcloud.com/amaradiallo-demo',
				'dj_spotify'    => 'https://open.spotify.com/artist/amaradiallo',
				'dj_instagram'  => 'https://instagram.com/amaradiallo.paris',
				'dj_booking_email' => 'bookings@amaradiallo.demo',
			),
		),
		array(
			'user_login'   => 'soren_lindqvist',
			'user_email'   => 'soren@djlinks.demo',
			'first_name'   => 'Soren',
			'last_name'    => 'Lindqvist',
			'display_name' => 'Soren Lindqvist',
			'location'     => 'Stockholm, Sweden',
			'bio'          => 'Nordic synth enthusiast blending cosmic Italo disco, dusty boogie 12-inches, and modern club edits.',
			'preset'       => 'default-rose',
			'accent'       => '#ffb3ba',
			'bg'           => '#061311',
			'initials'     => 'SL',
			'socials'      => array(
				'dj_soundcloud' => 'https://soundcloud.com/sorenlindqvist-demo',
				'dj_mixcloud'   => 'https://www.mixcloud.com/sorenlindqvist/',
				'dj_youtube'    => 'https://youtube.com/@sorenlindqvist',
				'dj_booking_email' => 'soren@nordicgroove.demo',
			),
		),
	);

	$user_ids = array();
	foreach ( $artists_data as $artist ) {
		$existing_user = get_user_by( 'login', $artist['user_login'] );
		if ( $existing_user ) {
			$user_id = (int) $existing_user->ID;
			$stats['users_existing']++;
		} else {
			$user_id = wp_insert_user(
				array(
					'user_login'   => $artist['user_login'],
					'user_email'   => $artist['user_email'],
					'user_pass'    => wp_generate_password( 20, true ),
					'first_name'   => $artist['first_name'],
					'last_name'    => $artist['last_name'],
					'display_name' => $artist['display_name'],
					'description'  => $artist['bio'],
					'role'         => 'dj_artist',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				continue;
			}
			$user_id = (int) $user_id;
			$stats['users_created']++;
		}

		$user_ids[ $artist['user_login'] ] = $user_id;

		// Ensure profile metadata & avatar are populated idempotently.
		update_user_meta( $user_id, 'dj_location', $artist['location'] );
		update_user_meta( $user_id, 'dj_theme_preset', $artist['preset'] );
		foreach ( $artist['socials'] as $meta_key => $meta_val ) {
			update_user_meta( $user_id, $meta_key, $meta_val );
		}

		$avatar = djsm_demo_ensure_image(
			'avatar-' . $artist['user_login'],
			$artist['display_name'] . ' Avatar',
			$artist['accent'],
			$artist['bg'],
			$artist['initials'],
			480
		);
		if ( $avatar ) {
			if ( $avatar['created'] ) {
				$stats['attachments_created']++;
			}
			update_user_meta( $user_id, 'dj_avatar', $avatar['url'] );
		}
	}

	// 4. Seed realistic shows/mixes.
	$shows_data = array(
		array(
			'slug'     => 'demo-show-elena-tresor-nacht',
			'author'   => 'elena_vance',
			'title'    => 'Tresor Basement Session #042',
			'content'  => 'Two hours of stripped-back minimal techno and dub-infused Berlin warehouse rollers recorded live.',
			'source'   => 'soundcloud',
			'place'    => 'Tresor, Berlin',
			'date'     => '2026-11-18',
			'ext_url'  => 'https://soundcloud.com/elenavance-demo/tresor-042',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/1895404959&color=%23e0e0e0&auto_play=false',
			'cats'     => array( 'live-set' ),
			'genres'   => array( 'techno', 'minimal', 'dub' ),
			'accent'   => '#e0e0e0',
			'bg'       => '#050505',
			'initials' => 'T42',
		),
		array(
			'slug'     => 'demo-show-elena-hor-radio',
			'author'   => 'elena_vance',
			'title'    => 'HÖR Berlin: Subterranean Dub',
			'content'  => 'Mid-week afternoon radio broadcast focusing on hypnotic chords and analog percussion.',
			'source'   => 'youtube',
			'place'    => 'HÖR Berlin',
			'date'     => '2026-10-04',
			'ext_url'  => 'https://www.youtube.com/watch?v=5BiBmhEs_iM',
			'embed'    => 'https://www.youtube.com/embed/5BiBmhEs_iM',
			'cats'     => array( 'radio' ),
			'genres'   => array( 'minimal', 'dub' ),
			'accent'   => '#b8b8c2',
			'bg'       => '#101014',
			'initials' => 'HOR',
		),
		array(
			'slug'     => 'demo-show-mateo-sunset-disco',
			'author'   => 'mateo_sol',
			'title'    => 'Rio de la Plata Sunset Mix',
			'content'  => 'Warm Balearic disco, rare Argentine funk 45s, and uplifting house cuts for golden hour.',
			'source'   => 'soundcloud',
			'place'    => 'Buenos Aires',
			'date'     => '2026-11-28',
			'ext_url'  => 'https://soundcloud.com/mateosol-demo/rio-sunset',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/668604836&color=%23ff7b54&auto_play=false',
			'cats'     => array( 'mix' ),
			'genres'   => array( 'disco', 'funk', 'house' ),
			'accent'   => '#ff7b54',
			'bg'       => '#040b17',
			'initials' => 'RIO',
		),
		array(
			'slug'     => 'demo-show-mateo-crate-diggers',
			'author'   => 'mateo_sol',
			'title'    => 'Crate Diggers Playlist Vol. 9',
			'content'  => 'Essential deep house and disco-boogie selections curated for Sunday listening.',
			'source'   => 'spotify',
			'place'    => 'Buenos Aires',
			'date'     => '2026-09-15',
			'ext_url'  => 'https://open.spotify.com/playlist/5k3M5kwIwpTKJGSC1rXEIK',
			'embed'    => 'https://open.spotify.com/embed/playlist/5k3M5kwIwpTKJGSC1rXEIK?utm_source=generator',
			'cats'     => array( 'playlist' ),
			'genres'   => array( 'disco-house', 'soul', 'funk' ),
			'accent'   => '#ff9e7d',
			'bg'       => '#091224',
			'initials' => 'CD9',
		),
		array(
			'slug'     => 'demo-show-kaori-shibuya-breaks',
			'author'   => 'kaori_takahashi',
			'title'    => 'Shibuya Midnight: Breakbeat & Ambient',
			'content'  => 'From tranquil modular ambient intros into kinetic Tokyo breakbeat and electro.',
			'source'   => 'mixcloud',
			'place'    => 'Contact, Tokyo',
			'date'     => '2026-12-01',
			'ext_url'  => 'https://www.mixcloud.com/kaoritakahashi/shibuya-midnight/',
			'embed'    => 'https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&light=1&feed=%2Fdublabes%2Fb-sides-080426-w-juan-falibene%2F',
			'cats'     => array( 'mix' ),
			'genres'   => array( 'breakbeat', 'ambient' ),
			'accent'   => '#00f3ff',
			'bg'       => '#120417',
			'initials' => 'SHB',
		),
		array(
			'slug'     => 'demo-show-kaori-listening-bar',
			'author'   => 'kaori_takahashi',
			'title'    => 'Kissa Listening Room #14',
			'content'  => 'Deep ambient, environmental synthesis, and late-night Japanese jazz records.',
			'source'   => 'soundcloud',
			'place'    => 'Aoyama, Tokyo',
			'date'     => '2026-10-22',
			'ext_url'  => 'https://soundcloud.com/kaoritakahashi-demo/kissa-14',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/2301547544&color=%2300f3ff&auto_play=false',
			'cats'     => array( 'podcast' ),
			'genres'   => array( 'ambient', 'jazz' ),
			'accent'   => '#80f9ff',
			'bg'       => '#0d0314',
			'initials' => 'K14',
		),
		array(
			'slug'     => 'demo-show-marcus-rinse-ukg',
			'author'   => 'marcus_reed',
			'title'    => 'South London Dubplate Pressure',
			'content'  => 'Classic 2-step UK garage, heavy sub-bass dubs, and unreleased South London white labels.',
			'source'   => 'mixcloud',
			'place'    => 'Brixton, London',
			'date'     => '2026-11-24',
			'ext_url'  => 'https://www.mixcloud.com/marcusreed/dubplate-pressure/',
			'embed'    => 'https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&light=1&feed=%2Fdublabes%2Fb-sides-080426-w-juan-falibene%2F',
			'cats'     => array( 'radio' ),
			'genres'   => array( 'uk-garage', 'dub', 'breakbeat' ),
			'accent'   => '#ccff00',
			'bg'       => '#120417',
			'initials' => 'UKG',
		),
		array(
			'slug'     => 'demo-show-marcus-fabric-warmup',
			'author'   => 'marcus_reed',
			'title'    => 'Room 2 Warmup: Deep & Broken',
			'content'  => 'Warmup pressure blending broken beat, deep house, and soulful UK basslines.',
			'source'   => 'soundcloud',
			'place'    => 'London',
			'date'     => '2026-09-30',
			'ext_url'  => 'https://soundcloud.com/marcusreed-demo/room2-warmup',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/1895404959&color=%23ccff00&auto_play=false',
			'cats'     => array( 'live-set' ),
			'genres'   => array( 'deep-house', 'uk-garage' ),
			'accent'   => '#e0ff66',
			'bg'       => '#10061a',
			'initials' => 'RM2',
		),
		array(
			'slug'     => 'demo-show-amara-afro-horizon',
			'author'   => 'amara_diallo',
			'title'    => 'Afro Horizon: Paris Sessions',
			'content'  => 'Percussive Afro-house rhythms intertwined with spiritual jazz horns and deep soulful vocals.',
			'source'   => 'soundcloud',
			'place'    => 'Rex Club, Paris',
			'date'     => '2026-12-03',
			'ext_url'  => 'https://soundcloud.com/amaradiallo-demo/afro-horizon',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/668604836&color=%23d8b4fe&auto_play=false',
			'cats'     => array( 'live-set' ),
			'genres'   => array( 'afro-house', 'soul', 'jazz' ),
			'accent'   => '#d8b4fe',
			'bg'       => '#061208',
			'initials' => 'AFH',
		),
		array(
			'slug'     => 'demo-show-amara-nts-spirit',
			'author'   => 'amara_diallo',
			'title'    => 'Spiritual Jazz & Deep Grooves',
			'content'  => 'Monthly radio show spotlighting independent soul, jazz-funk, and deep house.',
			'source'   => 'radio',
			'place'    => 'Paris',
			'date'     => '2026-10-12',
			'ext_url'  => 'https://soundcloud.com/amaradiallo-demo/spiritual-jazz',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/2301547544&color=%23d8b4fe&auto_play=false',
			'cats'     => array( 'radio' ),
			'genres'   => array( 'jazz', 'soul', 'deep-house' ),
			'accent'   => '#e9d5ff',
			'bg'       => '#08180b',
			'initials' => 'SJZ',
		),
		array(
			'slug'     => 'demo-show-soren-cosmic-italo',
			'author'   => 'soren_lindqvist',
			'title'    => 'Cosmic Italo & Nordic Boogie',
			'content'  => 'Arpeggiated 80s Italo disco classics, Scandinavian synth edits, and nocturnal disco-house.',
			'source'   => 'soundcloud',
			'place'    => 'Stockholm',
			'date'     => '2026-11-11',
			'ext_url'  => 'https://soundcloud.com/sorenlindqvist-demo/cosmic-italo',
			'embed'    => 'https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/1895404959&color=%23ffb3ba&auto_play=false',
			'cats'     => array( 'mix' ),
			'genres'   => array( 'italo-disco', 'disco', 'disco-house' ),
			'accent'   => '#ffb3ba',
			'bg'       => '#061311',
			'initials' => 'ITL',
		),
		array(
			'slug'     => 'demo-show-soren-midnight-express',
			'author'   => 'soren_lindqvist',
			'title'    => 'Midnight Express Synth Selection',
			'content'  => 'High-energy analog synthwave and nu-disco cuts road-tested at Under Bron.',
			'source'   => 'youtube',
			'place'    => 'Under Bron, Stockholm',
			'date'     => '2026-08-29',
			'ext_url'  => 'https://www.youtube.com/watch?v=5BiBmhEs_iM',
			'embed'    => 'https://www.youtube.com/embed/5BiBmhEs_iM',
			'cats'     => array( 'live-set' ),
			'genres'   => array( 'italo-disco', 'house' ),
			'accent'   => '#ffccd0',
			'bg'       => '#0a1c19',
			'initials' => 'MDE',
		),
	);

	foreach ( $shows_data as $show ) {
		if ( empty( $user_ids[ $show['author'] ] ) ) {
			continue;
		}
		$author_id = $user_ids[ $show['author'] ];

		$existing_show = get_posts(
			array(
				'post_type'      => 'show',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_djsm_demo_slug',
				'meta_value'     => $show['slug'],
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $existing_show ) ) {
			$post_id = (int) $existing_show[0];
			$stats['shows_existing']++;
		} else {
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'show',
					'post_status'  => 'publish',
					'post_author'  => $author_id,
					'post_title'   => $show['title'],
					'post_content' => $show['content'],
					'post_date'    => $show['date'] . ' 18:00:00',
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}
			$post_id = (int) $post_id;
			update_post_meta( $post_id, '_djsm_demo_slug', $show['slug'] );
			$stats['shows_created']++;
		}

		update_post_meta( $post_id, 'show_source', $show['source'] );
		update_post_meta( $post_id, 'show_place', $show['place'] );
		update_post_meta( $post_id, 'show_date', $show['date'] );
		update_post_meta( $post_id, 'show_external_url', $show['ext_url'] );
		update_post_meta( $post_id, 'show_embed_url', $show['embed'] );

		wp_set_object_terms( $post_id, $show['cats'], 'show_category', false );
		wp_set_object_terms( $post_id, $show['genres'], 'show_genre', false );

		$cover = djsm_demo_ensure_image(
			'cover-' . $show['slug'],
			$show['title'] . ' Cover',
			$show['accent'],
			$show['bg'],
			$show['initials'],
			640
		);
		if ( $cover ) {
			if ( $cover['created'] ) {
				$stats['attachments_created']++;
			}
			set_post_thumbnail( $post_id, $cover['id'] );
		}
	}

	// 5. Seed upcoming and past gigs relative to current WordPress date.
	$today_ts = strtotime( current_time( 'Y-m-d' ) );
	$gigs_data = array(
		// Upcoming gigs.
		array( 'slug' => 'demo-gig-elena-up-1', 'author' => 'elena_vance', 'title' => 'Tresor Klubnacht', 'offset' => '+5 days', 'venue' => 'Tresor', 'city' => 'Berlin', 'country' => 'DE', 'url' => 'https://ra.co/events/tresor-demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-elena-up-2', 'author' => 'elena_vance', 'title' => 'De School All Night', 'offset' => '+18 days', 'venue' => 'Garage Noord', 'city' => 'Amsterdam', 'country' => 'NL', 'url' => 'https://ra.co/events/garagenoord-demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-mateo-up-1', 'author' => 'mateo_sol', 'title' => 'Crobar Disco Edition', 'offset' => '+7 days', 'venue' => 'Crobar', 'city' => 'Buenos Aires', 'country' => 'AR', 'url' => 'https://ra.co/events/crobar-demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-mateo-up-2', 'author' => 'mateo_sol', 'title' => 'Nitsa Club Guest', 'offset' => '+25 days', 'venue' => 'Sala Apolo / Nitsa', 'city' => 'Barcelona', 'country' => 'ES', 'url' => 'https://nitsa.com/tickets-demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-kaori-up-1', 'author' => 'kaori_takahashi', 'title' => 'Vent Tokyo Showcase', 'offset' => '+9 days', 'venue' => 'Vent', 'city' => 'Tokyo', 'country' => 'JP', 'url' => 'https://vent-tokyo.net/demo', 'type' => 'rsvp' ),
		array( 'slug' => 'demo-gig-marcus-up-1', 'author' => 'marcus_reed', 'title' => 'Phonox Friday Residency', 'offset' => '+4 days', 'venue' => 'Phonox', 'city' => 'London', 'country' => 'GB', 'url' => 'https://phonox.co.uk/demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-amara-up-1', 'author' => 'amara_diallo', 'title' => 'Rex Club Afro Horizon', 'offset' => '+12 days', 'venue' => 'Rex Club', 'city' => 'Paris', 'country' => 'FR', 'url' => 'https://rexclub.com/demo', 'type' => 'tickets' ),
		array( 'slug' => 'demo-gig-soren-up-1', 'author' => 'soren_lindqvist', 'title' => 'Under Bron Winter Gala', 'offset' => '+15 days', 'venue' => 'Under Bron', 'city' => 'Stockholm', 'country' => 'SE', 'url' => 'https://underbron.com/demo', 'type' => 'info' ),
		// Past gigs.
		array( 'slug' => 'demo-gig-elena-past-1', 'author' => 'elena_vance', 'title' => 'Robert Johnson Open Air', 'offset' => '-14 days', 'venue' => 'Robert Johnson', 'city' => 'Offenbach', 'country' => 'DE', 'url' => 'https://ra.co/events/rj-past', 'type' => 'info' ),
		array( 'slug' => 'demo-gig-mateo-past-1', 'author' => 'mateo_sol', 'title' => 'Niceto Club Vinyl Night', 'offset' => '-21 days', 'venue' => 'Niceto Club', 'city' => 'Buenos Aires', 'country' => 'AR', 'url' => 'https://nicetoclub.com/past', 'type' => 'info' ),
		array( 'slug' => 'demo-gig-kaori-past-1', 'author' => 'kaori_takahashi', 'title' => 'Circus Osaka Ambient Night', 'offset' => '-30 days', 'venue' => 'Circus Osaka', 'city' => 'Osaka', 'country' => 'JP', 'url' => 'https://circus-osaka.com/past', 'type' => 'info' ),
		array( 'slug' => 'demo-gig-marcus-past-1', 'author' => 'marcus_reed', 'title' => 'Corsica Studios Dub Session', 'offset' => '-19 days', 'venue' => 'Corsica Studios', 'city' => 'London', 'country' => 'GB', 'url' => 'https://corsicastudios.com/past', 'type' => 'info' ),
		array( 'slug' => 'demo-gig-amara-past-1', 'author' => 'amara_diallo', 'title' => 'La Machine du Moulin Rouge', 'offset' => '-27 days', 'venue' => 'La Machine', 'city' => 'Paris', 'country' => 'FR', 'url' => 'https://lamachinedumoulinrouge.com/past', 'type' => 'info' ),
		array( 'slug' => 'demo-gig-soren-past-1', 'author' => 'soren_lindqvist', 'title' => 'Trädgården Closing Party', 'offset' => '-45 days', 'venue' => 'Trädgården', 'city' => 'Stockholm', 'country' => 'SE', 'url' => 'https://tradgarden.com/past', 'type' => 'info' ),
	);

	foreach ( $gigs_data as $gig ) {
		if ( empty( $user_ids[ $gig['author'] ] ) ) {
			continue;
		}
		$author_id = $user_ids[ $gig['author'] ];
		$gig_date  = gmdate( 'Y-m-d', strtotime( $gig['offset'], $today_ts ) );

		$existing_gig = get_posts(
			array(
				'post_type'      => 'dj_gig',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'meta_key'       => '_djsm_demo_slug',
				'meta_value'     => $gig['slug'],
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $existing_gig ) ) {
			$gig_id = (int) $existing_gig[0];
			$stats['gigs_existing']++;
		} else {
			$gig_id = wp_insert_post(
				array(
					'post_type'   => 'dj_gig',
					'post_status' => 'publish',
					'post_author' => $author_id,
					'post_title'  => $gig['title'],
				)
			);
			if ( is_wp_error( $gig_id ) || ! $gig_id ) {
				continue;
			}
			$gig_id = (int) $gig_id;
			update_post_meta( $gig_id, '_djsm_demo_slug', $gig['slug'] );
			$stats['gigs_created']++;
		}

		update_post_meta( $gig_id, 'gig_date', $gig_date );
		update_post_meta( $gig_id, 'gig_venue', $gig['venue'] );
		update_post_meta( $gig_id, 'gig_city', $gig['city'] );
		update_post_meta( $gig_id, 'gig_country', $gig['country'] );
		update_post_meta( $gig_id, 'gig_tickets_url', $gig['url'] );
		update_post_meta( $gig_id, 'gig_link_type', $gig['type'] );
	}

	return $stats;
}

/**
 * Registers the WP-CLI command `wp djsm seed-demo` when WP-CLI is active.
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'djsm seed-demo',
		static function () {
			$stats = djsm_seed_demo_data();
			WP_CLI::success(
				sprintf(
					'Demo seed complete: %d users created (%d existing), %d categories, %d genres, %d shows created (%d existing), %d gigs created (%d existing), %d images.',
					$stats['users_created'],
					$stats['users_existing'],
					$stats['categories_created'],
					$stats['genres_created'],
					$stats['shows_created'],
					$stats['shows_existing'],
					$stats['gigs_created'],
					$stats['gigs_existing'],
					$stats['attachments_created']
				)
			);
		}
	);
}

/**
 * Registers a safe admin-only trigger page under Shows -> Demo Seeder.
 */
function djsm_register_demo_seeder_admin_page() {
	add_submenu_page(
		'edit.php?post_type=show',
		__( 'Demo Seeder', 'djsm' ),
		__( 'Demo Seeder', 'djsm' ),
		'manage_options',
		'djsm-demo-seeder',
		'djsm_render_demo_seeder_admin_page'
	);
}
add_action( 'admin_menu', 'djsm_register_demo_seeder_admin_page' );

/**
 * Renders the admin-only Demo Seeder page and handles nonce-protected POST execution.
 */
function djsm_render_demo_seeder_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'djsm' ) );
	}

	$stats = null;
	if (
		isset( $_SERVER['REQUEST_METHOD'] ) &&
		'POST' === $_SERVER['REQUEST_METHOD'] &&
		isset( $_POST['djsm_run_demo_seeder'] )
	) {
		check_admin_referer( 'djsm_run_demo_seeder', 'djsm_demo_seeder_nonce' );
		$stats = djsm_seed_demo_data();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'DJ Shows Manager — Demo Seeder', 'djsm' ); ?></h1>
		<p><?php esc_html_e( 'Idempotently seeds realistic DJ artist profiles, categories, genres, audio shows, and upcoming/past gigs.', 'djsm' ); ?></p>

		<?php if ( is_array( $stats ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					echo esc_html(
						sprintf(
							'Seeded: %d new DJs (%d existing), %d new categories, %d new genres, %d new shows (%d existing), %d new gigs (%d existing), %d new images.',
							$stats['users_created'],
							$stats['users_existing'],
							$stats['categories_created'],
							$stats['genres_created'],
							$stats['shows_created'],
							$stats['shows_existing'],
							$stats['gigs_created'],
							$stats['gigs_existing'],
							$stats['attachments_created']
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'djsm_run_demo_seeder', 'djsm_demo_seeder_nonce' ); ?>
			<p>
				<button type="submit" name="djsm_run_demo_seeder" value="1" class="button button-primary">
					<?php esc_html_e( 'Run Demo Seeder (Idempotent)', 'djsm' ); ?>
				</button>
			</p>
		</form>
	</div>
	<?php
}
