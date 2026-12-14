<?php
/**
 * SEO Metadata, OpenGraph, Twitter Cards, Canonical URLs,
 * Robots.txt, WP Sitemaps, and JSON-LD Structured Data for DJ Links.
 *
 * @package dj-links-theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove WordPress core rel_canonical so we control canonical URLs uniformly
 * across singular posts, archives, author profiles, home, and explore pages.
 */
add_action( 'init', function() {
	remove_action( 'wp_head', 'rel_canonical' );
} );

/**
 * Resolve the current DJ/author WP_User when viewing an author archive.
 *
 * @return WP_User|null
 */
function djlinks_seo_get_author_context() {
	if ( ! is_author() ) {
		return null;
	}

	$queried = get_queried_object();
	if ( $queried instanceof WP_User ) {
		return $queried;
	}

	$author_slug = get_query_var( 'author_name' );
	if ( $author_slug ) {
		$user = get_user_by( 'slug', $author_slug );
		if ( $user instanceof WP_User ) {
			return $user;
		}
	}

	$author_id = (int) get_query_var( 'author' );
	if ( $author_id > 0 ) {
		$user = get_userdata( $author_id );
		if ( $user instanceof WP_User ) {
			return $user;
		}
	}

	return null;
}

/**
 * Clean and truncate text for meta descriptions without breaking words.
 *
 * @param string $text    Raw text.
 * @param int    $max_len Maximum character length.
 * @return string
 */
function djlinks_seo_truncate( $text, $max_len = 160 ) {
	$clean = wp_strip_all_tags( (string) $text );
	$clean = preg_replace( '/\s+/u', ' ', trim( $clean ) );

	if ( '' === $clean ) {
		return '';
	}

	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $clean, 'UTF-8' ) : strlen( $clean );
	if ( $length <= $max_len ) {
		return $clean;
	}

	$cut = function_exists( 'mb_substr' )
		? mb_substr( $clean, 0, $max_len - 1, 'UTF-8' )
		: substr( $clean, 0, $max_len - 1 );

	$last_space = strrpos( $cut, ' ' );
	if ( false !== $last_space && $last_space > (int) ( $max_len * 0.6 ) ) {
		$cut = substr( $cut, 0, $last_space );
	}

	return rtrim( $cut, " \t\n\r\0\x0B.,;:-" ) . '…';
}

/**
 * Determine the canonical URL for the current request.
 * Returns empty string for non-indexable views (search, 404).
 *
 * @return string
 */
function djlinks_seo_get_canonical_url() {
	if ( is_search() || is_404() ) {
		return '';
	}

	if ( is_front_page() || is_home() ) {
		$paged = max( 1, (int) get_query_var( 'paged' ) );
		if ( $paged > 1 ) {
			return get_pagenum_link( $paged );
		}
		return home_url( '/' );
	}

	if ( is_page( 'explore' ) || is_page_template( 'page-explore' ) ) {
		$page_id = get_queried_object_id();
		return $page_id ? get_permalink( $page_id ) : home_url( '/explore/' );
	}

	$author = djlinks_seo_get_author_context();
	if ( $author instanceof WP_User ) {
		$base_url = get_author_posts_url( $author->ID );
		$paged    = max( 1, (int) get_query_var( 'paged' ) );
		if ( $paged > 1 ) {
			global $wp_rewrite;
			if ( $wp_rewrite && $wp_rewrite->using_permalinks() ) {
				return user_trailingslashit( trailingslashit( $base_url ) . $wp_rewrite->pagination_base . '/' . $paged );
			}
			return add_query_arg( 'paged', $paged, $base_url );
		}
		return $base_url;
	}

	if ( is_tax( array( 'show_category', 'show_genre' ) ) || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$term_link = get_term_link( $term );
			if ( ! is_wp_error( $term_link ) ) {
				$paged = max( 1, (int) get_query_var( 'paged' ) );
				if ( $paged > 1 ) {
					global $wp_rewrite;
					if ( $wp_rewrite && $wp_rewrite->using_permalinks() ) {
						return user_trailingslashit( trailingslashit( $term_link ) . $wp_rewrite->pagination_base . '/' . $paged );
					}
					return add_query_arg( 'paged', $paged, $term_link );
				}
				return $term_link;
			}
		}
	}

	if ( is_post_type_archive( 'show' ) ) {
		$archive_link = get_post_type_archive_link( 'show' );
		if ( $archive_link ) {
			return $archive_link;
		}
	}

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		if ( $post_id ) {
			return get_permalink( $post_id );
		}
	}

	return home_url( '/' );
}

/**
 * Build a dynamic meta description for the current view.
 *
 * @return string
 */
function djlinks_seo_get_description() {
	$site_name = get_bloginfo( 'name' );

	if ( is_front_page() || is_home() ) {
		$tagline = get_bloginfo( 'description' );
		if ( ! empty( $tagline ) ) {
			return djlinks_seo_truncate( $tagline . ' — Discover independent DJs, live radio shows, mixes, and upcoming gigs.' );
		}
		return djlinks_seo_truncate( "Discover independent DJs, live radio shows, mixes, and upcoming club gigs on {$site_name}." );
	}

	if ( is_page( 'explore' ) || is_page_template( 'page-explore' ) ) {
		return djlinks_seo_truncate( "Explore DJs, electronic music mixes, live broadcasts, and upcoming gigs by genre and category on {$site_name}." );
	}

	if ( is_page( 'signup' ) || is_page_template( 'signup' ) ) {
		return djlinks_seo_truncate( "Create your DJ profile on {$site_name} to share mixes, radio shows, booking links, and upcoming gigs." );
	}

	$author = djlinks_seo_get_author_context();
	if ( $author instanceof WP_User ) {
		$bio      = get_user_meta( $author->ID, 'description', true );
		$location = get_user_meta( $author->ID, 'dj_location', true );

		if ( ! empty( $bio ) ) {
			$prefix = $location ? "{$author->display_name} ({$location}) — " : "{$author->display_name} — ";
			return djlinks_seo_truncate( $prefix . $bio );
		}

		$desc = "Listen to mixes and radio shows by {$author->display_name}";
		if ( $location ) {
			$desc .= " from {$location}";
		}
		$desc .= ". View upcoming gigs and booking info on {$site_name}.";
		return djlinks_seo_truncate( $desc );
	}

	if ( is_tax( array( 'show_category', 'show_genre' ) ) || is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$term_desc = term_description( $term );
			if ( ! empty( $term_desc ) ) {
				return djlinks_seo_truncate( $term_desc );
			}
			return djlinks_seo_truncate( "Browse {$term->name} DJ sets, radio shows, and mixes published on {$site_name}." );
		}
	}

	if ( is_singular( 'show' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( has_excerpt( $post ) ) {
				return djlinks_seo_truncate( get_the_excerpt( $post ) );
			}
			$content = djlinks_seo_truncate( $post->post_content );
			if ( '' !== $content ) {
				return $content;
			}
			$author_name = get_the_author_meta( 'display_name', $post->post_author );
			$place       = get_post_meta( $post->ID, 'show_place', true );
			$date        = get_post_meta( $post->ID, 'show_date', true );
			$parts       = array( get_the_title( $post ) );
			if ( $author_name ) {
				$parts[] = "by {$author_name}";
			}
			if ( $place ) {
				$parts[] = "at {$place}";
			}
			if ( $date ) {
				$parts[] = "({$date})";
			}
			return djlinks_seo_truncate( implode( ' ', $parts ) . " on {$site_name}." );
		}
	}

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( has_excerpt( $post ) ) {
				return djlinks_seo_truncate( get_the_excerpt( $post ) );
			}
			$content = djlinks_seo_truncate( $post->post_content );
			if ( '' !== $content ) {
				return $content;
			}
		}
	}

	if ( is_search() ) {
		return djlinks_seo_truncate( sprintf( 'Search results for "%s" on %s.', get_search_query(), $site_name ) );
	}

	return djlinks_seo_truncate( get_bloginfo( 'description' ) ?: $site_name );
}

/**
 * Determine the best OpenGraph / Twitter image URL for the current view.
 *
 * @return string
 */
function djlinks_seo_get_image() {
	$author = djlinks_seo_get_author_context();
	if ( $author instanceof WP_User ) {
		$avatar = get_user_meta( $author->ID, 'dj_avatar', true );
		if ( ! empty( $avatar ) ) {
			return esc_url_raw( $avatar );
		}
		$gravatar = get_avatar_url( $author->ID, array( 'size' => 600 ) );
		if ( $gravatar ) {
			return esc_url_raw( $gravatar );
		}
	}

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$thumb   = get_the_post_thumbnail_url( $post_id, 'large' );
		if ( $thumb ) {
			return esc_url_raw( $thumb );
		}
		$post = get_post( $post_id );
		if ( $post instanceof WP_Post && $post->post_author ) {
			$avatar = get_user_meta( (int) $post->post_author, 'dj_avatar', true );
			if ( ! empty( $avatar ) ) {
				return esc_url_raw( $avatar );
			}
		}
	}

	$site_icon = get_site_icon_url( 512 );
	if ( $site_icon ) {
		return esc_url_raw( $site_icon );
	}

	$hero_path = get_theme_file_path( 'assets/img/hero-dj-links.webp' );
	if ( file_exists( $hero_path ) ) {
		return esc_url_raw( get_theme_file_uri( 'assets/img/hero-dj-links.webp' ) );
	}

	return '';
}

/**
 * Filter document title parts for FSE pages, DJ profiles, taxonomies, and shows.
 *
 * @param array $title Document title parts.
 * @return array
 */
function djlinks_seo_document_title_parts( $title ) {
	if ( is_front_page() || is_home() ) {
		$title['title'] = get_bloginfo( 'name' );
		if ( empty( $title['tagline'] ) ) {
			$title['tagline'] = 'DJs, Radio Shows & Upcoming Gigs';
		}
		return $title;
	}

	if ( is_page( 'explore' ) || is_page_template( 'page-explore' ) ) {
		$title['title'] = 'Explore DJs, Shows & Genres';
		return $title;
	}

	$author = djlinks_seo_get_author_context();
	if ( $author instanceof WP_User ) {
		$location = get_user_meta( $author->ID, 'dj_location', true );
		$suffix   = '';

		// Reflect active taxonomy filter on the DJ profile if present.
		if ( isset( $_GET['show_genre'] ) && '' !== $_GET['show_genre'] ) {
			$term = get_term_by( 'slug', sanitize_text_field( wp_unslash( $_GET['show_genre'] ) ), 'show_genre' );
			if ( $term instanceof WP_Term ) {
				$suffix = $term->name . ' Sets';
			}
		} elseif ( isset( $_GET['show_category'] ) && '' !== $_GET['show_category'] ) {
			$term = get_term_by( 'slug', sanitize_text_field( wp_unslash( $_GET['show_category'] ) ), 'show_category' );
			if ( $term instanceof WP_Term ) {
				$suffix = $term->name;
			}
		}

		if ( '' !== $suffix ) {
			$title['title'] = "{$author->display_name} — {$suffix}";
		} elseif ( ! empty( $location ) ) {
			$title['title'] = "{$author->display_name} — DJ Profile ({$location})";
		} else {
			$title['title'] = "{$author->display_name} — DJ Profile";
		}
		return $title;
	}

	if ( is_tax( 'show_genre' ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$title['title'] = "{$term->name} DJ Sets & Mixes";
		}
		return $title;
	}

	if ( is_tax( 'show_category' ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$title['title'] = "{$term->name} Shows & Broadcasts";
		}
		return $title;
	}

	if ( is_singular( 'show' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$author_name = get_the_author_meta( 'display_name', $post->post_author );
			if ( $author_name ) {
				$title['title'] = get_the_title( $post ) . ' by ' . $author_name;
			}
		}
		return $title;
	}

	return $title;
}
add_filter( 'document_title_parts', 'djlinks_seo_document_title_parts' );

/**
 * Build a Schema.org Person/MusicGroup node for a DJ user.
 *
 * @param WP_User $user DJ user object.
 * @return array
 */
function djlinks_seo_build_dj_schema( WP_User $user ) {
	$profile_url = get_author_posts_url( $user->ID );
	$schema      = array(
		'@type' => array( 'Person', 'MusicGroup' ),
		'@id'   => $profile_url . '#artist',
		'name'  => $user->display_name,
		'url'   => $profile_url,
	);

	$bio = get_user_meta( $user->ID, 'description', true );
	if ( ! empty( $bio ) ) {
		$schema['description'] = djlinks_seo_truncate( $bio, 300 );
	}

	$avatar = get_user_meta( $user->ID, 'dj_avatar', true );
	if ( ! empty( $avatar ) ) {
		$schema['image'] = esc_url_raw( $avatar );
	}

	$location = get_user_meta( $user->ID, 'dj_location', true );
	if ( ! empty( $location ) ) {
		$schema['homeLocation'] = array(
			'@type' => 'Place',
			'name'  => $location,
		);
	}

	$social_keys = array(
		'dj_soundcloud',
		'dj_mixcloud',
		'dj_resident_advisor',
		'dj_spotify',
		'dj_instagram',
		'dj_youtube',
	);

	$same_as = array();
	foreach ( $social_keys as $key ) {
		$val = get_user_meta( $user->ID, $key, true );
		if ( ! empty( $val ) && filter_var( $val, FILTER_VALIDATE_URL ) ) {
			$same_as[] = esc_url_raw( $val );
		}
	}
	if ( ! empty( $same_as ) ) {
		$schema['sameAs'] = $same_as;
	}

	return $schema;
}

/**
 * Build a Schema.org AudioObject node for a 'show' post.
 *
 * @param WP_Post     $show      Show post object.
 * @param string|null $artist_id Optional @id of the performer/creator.
 * @return array
 */
function djlinks_seo_build_audio_schema( WP_Post $show, $artist_id = null ) {
	$permalink = get_permalink( $show );
	$embed_url = get_post_meta( $show->ID, 'show_embed_url', true );
	$ext_url   = get_post_meta( $show->ID, 'show_external_url', true );
	$show_date = get_post_meta( $show->ID, 'show_date', true );
	$place     = get_post_meta( $show->ID, 'show_place', true );

	$audio = array(
		'@type'         => 'AudioObject',
		'@id'           => $permalink . '#audio',
		'name'          => get_the_title( $show ),
		'url'           => $permalink,
		'datePublished' => ! empty( $show_date ) ? $show_date : get_the_date( 'c', $show ),
	);

	if ( ! empty( $embed_url ) ) {
		$audio['embedUrl'] = esc_url_raw( $embed_url );
	}
	if ( ! empty( $ext_url ) ) {
		$audio['contentUrl'] = esc_url_raw( $ext_url );
	} elseif ( ! empty( $embed_url ) ) {
		$audio['contentUrl'] = esc_url_raw( $embed_url );
	}

	$thumb = get_the_post_thumbnail_url( $show->ID, 'large' );
	if ( $thumb ) {
		$audio['thumbnailUrl'] = esc_url_raw( $thumb );
	}

	if ( ! empty( $place ) ) {
		$audio['locationCreated'] = array(
			'@type' => 'Place',
			'name'  => $place,
		);
	}

	$genres = get_the_terms( $show->ID, 'show_genre' );
	if ( ! is_wp_error( $genres ) && ! empty( $genres ) ) {
		$audio['genre'] = array_values( wp_list_pluck( $genres, 'name' ) );
	}

	if ( $artist_id ) {
		$audio['creator'] = array( '@id' => $artist_id );
	} elseif ( $show->post_author ) {
		$author_user = get_userdata( (int) $show->post_author );
		if ( $author_user instanceof WP_User ) {
			$audio['creator'] = array(
				'@type' => array( 'Person', 'MusicGroup' ),
				'name'  => $author_user->display_name,
				'url'   => get_author_posts_url( $author_user->ID ),
			);
		}
	}

	return $audio;
}

/**
 * Build a Schema.org MusicEvent node for an upcoming 'dj_gig' post.
 *
 * @param WP_Post     $gig       Gig post object.
 * @param string|null $artist_id Optional @id of the performer.
 * @return array
 */
function djlinks_seo_build_event_schema( WP_Post $gig, $artist_id = null ) {
	$gig_date    = get_post_meta( $gig->ID, 'gig_date', true );
	$gig_venue   = get_post_meta( $gig->ID, 'gig_venue', true );
	$gig_city    = get_post_meta( $gig->ID, 'gig_city', true );
	$gig_country = get_post_meta( $gig->ID, 'gig_country', true );
	$tickets_url = get_post_meta( $gig->ID, 'gig_tickets_url', true );

	$event_name = get_the_title( $gig );
	if ( '' === trim( $event_name ) && ! empty( $gig_venue ) ) {
		$event_name = $gig_venue;
	}

	$event = array(
		'@type'       => 'MusicEvent',
		'name'        => $event_name,
		'startDate'   => $gig_date,
		'eventStatus' => 'https://schema.org/EventScheduled',
	);

	$address = array( '@type' => 'PostalAddress' );
	if ( ! empty( $gig_city ) ) {
		$address['addressLocality'] = $gig_city;
	}
	if ( ! empty( $gig_country ) ) {
		$address['addressCountry'] = $gig_country;
	}

	$location = array(
		'@type' => 'Place',
		'name'  => ! empty( $gig_venue ) ? $gig_venue : ( $gig_city ?: 'TBA' ),
	);
	if ( count( $address ) > 1 ) {
		$location['address'] = $address;
	}
	$event['location'] = $location;

	if ( $artist_id ) {
		$event['performer'] = array( '@id' => $artist_id );
	}

	if ( ! empty( $tickets_url ) && filter_var( $tickets_url, FILTER_VALIDATE_URL ) ) {
		$clean_ticket_url = esc_url_raw( $tickets_url );
		$event['url']     = $clean_ticket_url;
		$event['offers']  = array(
			'@type'        => 'Offer',
			'url'          => $clean_ticket_url,
			'availability' => 'https://schema.org/InStock',
		);
	}

	return $event;
}

/**
 * Assemble the JSON-LD @graph for the current request.
 *
 * @return array
 */
function djlinks_seo_get_structured_data() {
	$graph = array();

	if ( is_front_page() || is_home() ) {
		$graph[] = array(
			'@type'           => 'WebSite',
			'@id'             => home_url( '/#website' ),
			'name'            => get_bloginfo( 'name' ),
			'url'             => home_url( '/' ),
			'description'     => djlinks_seo_get_description(),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
	}

	$author = djlinks_seo_get_author_context();
	if ( $author instanceof WP_User ) {
		$dj_schema = djlinks_seo_build_dj_schema( $author );
		$artist_id = $dj_schema['@id'];
		$graph[]   = $dj_schema;

		// Upcoming gigs (MusicEvent) for this DJ.
		$today      = current_time( 'Y-m-d' );
		$gigs_query = new WP_Query( array(
			'post_type'              => 'dj_gig',
			'post_status'            => 'publish',
			'author'                 => $author->ID,
			'posts_per_page'         => 20,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_key'               => 'gig_date',
			'orderby'                => 'meta_value',
			'order'                  => 'ASC',
			'meta_query'             => array(
				array(
					'key'     => 'gig_date',
					'value'   => $today,
					'compare' => '>=',
					'type'    => 'DATE',
				),
			),
		) );

		if ( ! empty( $gigs_query->posts ) ) {
			foreach ( $gigs_query->posts as $gig_post ) {
				$graph[] = djlinks_seo_build_event_schema( $gig_post, $artist_id );
			}
		}

		// Recent shows (AudioObject) for this DJ.
		$shows_query = new WP_Query( array(
			'post_type'      => 'show',
			'post_status'    => 'publish',
			'author'         => $author->ID,
			'posts_per_page' => 10,
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );

		if ( ! empty( $shows_query->posts ) ) {
			foreach ( $shows_query->posts as $show_post ) {
				$graph[] = djlinks_seo_build_audio_schema( $show_post, $artist_id );
			}
		}
	}

	if ( is_singular( 'show' ) ) {
		$show_post = get_queried_object();
		if ( $show_post instanceof WP_Post ) {
			$graph[] = djlinks_seo_build_audio_schema( $show_post );
		}
	}

	if ( is_tax( array( 'show_category', 'show_genre' ) ) ) {
		global $wp_query;
		$term      = get_queried_object();
		$term_link = $term instanceof WP_Term ? get_term_link( $term ) : '';
		if ( $term instanceof WP_Term && ! is_wp_error( $term_link ) ) {
			$items = array();
			if ( ! empty( $wp_query->posts ) ) {
				$pos = 1;
				foreach ( $wp_query->posts as $post_item ) {
					if ( $post_item instanceof WP_Post && 'show' === $post_item->post_type ) {
						$items[] = array(
							'@type'    => 'ListItem',
							'position' => $pos++,
							'item'     => djlinks_seo_build_audio_schema( $post_item ),
						);
					}
				}
			}
			$collection = array(
				'@type'       => 'CollectionPage',
				'@id'         => $term_link . '#collection',
				'name'        => $term->name,
				'url'         => $term_link,
				'description' => djlinks_seo_get_description(),
			);
			if ( ! empty( $items ) ) {
				$collection['mainEntity'] = array(
					'@type'           => 'ItemList',
					'itemListElement' => $items,
				);
			}
			$graph[] = $collection;
		}
	}

	if ( empty( $graph ) ) {
		return array();
	}

	return array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
}

/**
 * Output SEO meta tags, canonical link, OpenGraph, Twitter Cards, and JSON-LD in wp_head.
 */
function djlinks_seo_render_head() {
	if ( is_feed() || is_embed() ) {
		return;
	}

	$title       = wp_get_document_title();
	$description = djlinks_seo_get_description();
	$canonical   = djlinks_seo_get_canonical_url();
	$image       = djlinks_seo_get_image();
	$site_name   = get_bloginfo( 'name' );
	$author      = djlinks_seo_get_author_context();

	if ( is_search() || is_404() ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}

	if ( '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	}

	if ( '' !== $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	// OpenGraph.
	$og_type = 'website';
	if ( $author instanceof WP_User ) {
		$og_type = 'profile';
	} elseif ( is_singular( 'show' ) ) {
		$og_type = 'music.song';
	} elseif ( is_singular() ) {
		$og_type = 'article';
	}

	$og_url = '' !== $canonical ? $canonical : home_url( '/' );

	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $description ) {
		echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	}
	echo '<meta property="og:url" content="' . esc_url( $og_url ) . '">' . "\n";
	if ( '' !== $image ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	if ( $author instanceof WP_User ) {
		echo '<meta property="profile:username" content="' . esc_attr( $author->user_nicename ) . '">' . "\n";
	}

	// Twitter Cards.
	$twitter_card = '' !== $image ? 'summary_large_image' : 'summary';
	echo '<meta name="twitter:card" content="' . esc_attr( $twitter_card ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( '' !== $description ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
	}
	if ( '' !== $image ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
	}

	// JSON-LD Structured Data.
	$structured_data = djlinks_seo_get_structured_data();
	if ( ! empty( $structured_data ) ) {
		$json = wp_json_encode( $structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
		if ( $json ) {
			echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
		}
	}
}
add_action( 'wp_head', 'djlinks_seo_render_head', 5 );

/**
 * Customize robots.txt output with crawl directives and XML sitemap URL.
 *
 * @param string $output Robots.txt content.
 * @param bool   $public Whether the site is considered public.
 * @return string
 */
function djlinks_seo_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return $output;
	}

	$lines = array();
	if ( false === stripos( $output, 'Disallow: /?s=' ) ) {
		$lines[] = 'Disallow: /?s=';
	}
	if ( false === stripos( $output, 'Disallow: /search/' ) ) {
		$lines[] = 'Disallow: /search/';
	}

	$sitemap_url = home_url( '/wp-sitemap.xml' );
	if ( false === stripos( $output, 'Sitemap:' ) ) {
		$lines[] = 'Sitemap: ' . esc_url_raw( $sitemap_url );
	}

	if ( ! empty( $lines ) ) {
		$output = rtrim( $output ) . "\n" . implode( "\n", $lines ) . "\n";
	}

	return $output;
}
add_filter( 'robots_txt', 'djlinks_seo_robots_txt', 10, 2 );

/**
 * Ensure internal CPTs (like dj_gig) are excluded from WP core XML sitemaps
 * while keeping 'show' included.
 *
 * @param array $post_types Registered sitemap post types.
 * @return array
 */
function djlinks_seo_sitemaps_post_types( $post_types ) {
	unset( $post_types['dj_gig'] );
	return $post_types;
}
add_filter( 'wp_sitemaps_post_types', 'djlinks_seo_sitemaps_post_types' );

/**
 * Ensure show_genre and show_category taxonomies remain in WP core XML sitemaps.
 *
 * @param array $taxonomies Registered sitemap taxonomies.
 * @return array
 */
function djlinks_seo_sitemaps_taxonomies( $taxonomies ) {
	if ( ! isset( $taxonomies['show_genre'] ) && taxonomy_exists( 'show_genre' ) ) {
		$tax_obj = get_taxonomy( 'show_genre' );
		if ( $tax_obj && $tax_obj->public ) {
			$taxonomies['show_genre'] = $tax_obj;
		}
	}
	if ( ! isset( $taxonomies['show_category'] ) && taxonomy_exists( 'show_category' ) ) {
		$tax_obj = get_taxonomy( 'show_category' );
		if ( $tax_obj && $tax_obj->public ) {
			$taxonomies['show_category'] = $tax_obj;
		}
	}
	return $taxonomies;
}
add_filter( 'wp_sitemaps_taxonomies', 'djlinks_seo_sitemaps_taxonomies' );

/**
 * Include all dj_artist profiles in the users XML sitemap (even before they
 * publish their first 'show' post) and exclude non-artist accounts.
 *
 * @param array $args WP_User_Query arguments for the users sitemap.
 * @return array
 */
function djlinks_seo_sitemaps_users_query_args( $args ) {
	$args['role__in']            = array( 'dj_artist' );
	$args['has_published_posts'] = false;
	return $args;
}
add_filter( 'wp_sitemaps_users_query_args', 'djlinks_seo_sitemaps_users_query_args' );
