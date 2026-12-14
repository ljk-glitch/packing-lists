<?php
/**
 * Automatic search-engine optimisation for tour and race reports: document title, one meta description,
 * JSON-LD (Person + WebSite on the home page; BlogPosting + BreadcrumbList on a report), robots rules for
 * drafts, previews and password-protected reports, and sitemap tidying. Nothing is typed per report: the facts
 * of the report are the source; a manual "search description" on the report wins when given.
 *
 * Not touched: the home page and Tour book overview descriptions (made in Elementor Custom Code). When another
 * SEO plugin is active (Yoast, Rank Math, …) this module stays silent so nothing is doubled.
 */

defined( 'ABSPATH' ) || exit;

function tourbook_seo_defaults() {
	return array(
		'name'        => 'Loris J. Kaufmann', // Name in titles and structured data.
		'job'         => 'Trail and ultra runner',
		'club'        => 'LC Uster',
		'photo'       => '',                   // Profile photo address.
		'same_as'     => "https://www.instagram.com/loriskaufmann/\nhttps://pics.loriskaufmann.ch/", // Profile addresses, one per line.
		'peak_min'    => 2,                    // Peak pages with fewer tours are noindex and stay out of the sitemap.
		'home_schema' => 1,
	);
}

function tourbook_seo( $key = '' ) {
	$o = wp_parse_args( (array) get_option( 'tourbook_seo', array() ), tourbook_seo_defaults() );
	return '' === $key ? $o : ( isset( $o[ $key ] ) ? $o[ $key ] : null );
}

/** Another plugin does the SEO job: this module prints nothing. */
function tourbook_seo_off() {
	$other = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
	return (bool) apply_filters( 'tourbook_seo_off', $other );
}

/** A report that search engines may show: published, no password. */
function tourbook_seo_public( $post_id ) {
	return 'publish' === get_post_status( $post_id ) && ! post_password_required( $post_id ) && ! is_preview();
}

/* ---------- Title ---------- */

/** Plain text of a title or name: tags and HTML entities from WordPress' title filters removed. */
function tourbook_seo_text( $s ) {
	return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
}

function tourbook_seo_type_label( $t ) {
	$l = array(
		'ski'      => __( 'Ski Touring', 'tourbook' ),
		'run'      => __( 'Trail Running', 'tourbook' ),
		'fastpack' => __( 'Fastpacking', 'tourbook' ),
		'hike'     => __( 'Hiking', 'tourbook' ),
		'ride'     => __( 'Cycling', 'tourbook' ),
		'race'     => __( 'Race Report', 'tourbook' ),
	);
	$a = $t['activity'];
	return isset( $l[ $a ] ) ? $l[ $a ] : tourbook_label( $t );
}

/** "Pizzo Lucendro + Couloirs | Ski Touring | Loris J. Kaufmann". */
function tourbook_seo_title( $t ) {
	$site  = trim( (string) tourbook_seo( 'name' ) );
	$title = tourbook_seo_text( $t['title'] );
	$parts = array( $title );
	$type  = tourbook_seo_type_label( $t );
	if ( '' !== $type && false === stripos( $title, $type ) ) {
		$parts[] = $type;
	}
	if ( '' !== $site && false === stripos( $title, $site ) ) {
		$parts[] = $site;
	}
	$out = implode( ' | ', $parts );
	if ( strlen( $out ) > 70 && count( $parts ) > 2 ) {
		// Too long: keep the title and the name, the type goes.
		$out = $title . ( '' !== $site && false === stripos( $title, $site ) ? ' | ' . $site : '' );
	}
	return apply_filters( 'tourbook_seo_title', $out, $t );
}

add_filter(
	'pre_get_document_title',
	function ( $title ) {
		if ( tourbook_seo_off() || ! is_singular( 'tour' ) ) {
			return $title;
		}
		return esc_html( tourbook_seo_title( tourbook_tour( get_queried_object_id() ) ) ); // WordPress prints this one as is.
	},
	20
);

/* ---------- Description ---------- */

function tourbook_seo_cut( $s, $max ) {
	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s );
	if ( $len <= $max ) {
		return $s;
	}
	$cut = function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $max - 1 ) : substr( $s, 0, $max - 1 );
	$sp  = strrpos( $cut, ' ' );
	return rtrim( false !== $sp && $sp > $max * 0.6 ? substr( $cut, 0, $sp ) : $cut, " ,;:.-–" ) . '…';
}

/**
 * Meta description of a report: the manual one, else written from the facts. Only public fields are used,
 * missing ones are left out, nothing is invented. About 140–160 characters where the facts allow it.
 */
function tourbook_seo_description( $t ) {
	$manual = trim( (string) ( $t['seo_desc'] ?? '' ) );
	if ( '' !== $manual ) {
		return tourbook_seo_cut( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $manual ) ) ), 200 );
	}
	$t['title'] = tourbook_seo_text( $t['title'] );
	$race   = tourbook_is_race( $t );
	$peaks  = array_values( array_filter( array_map( function ( $p ) { return is_object( $p ) ? tourbook_seo_text( $p->name ) : ''; }, (array) $t['peaks'] ) ) );
	if ( 'ride' === $t['activity'] ) {
		// Rides name the passes they cross where other reports name summits.
		$peaks = array_values( array_filter( array_map( function ( $x ) { return tourbook_seo_text( preg_replace( '/\s*\(.*\)\s*$/', '', $x ) ); }, tourbook_passes_list( $t ) ) ) );
	}
	$region = trim( (string) $t['region'] );
	$verb   = array(
		'ski'      => array( __( 'Ski touring on', 'tourbook' ), __( 'Ski tour', 'tourbook' ) ),
		'run'      => array( __( 'Trail run on', 'tourbook' ), __( 'Trail run', 'tourbook' ) ),
		'fastpack' => array( __( 'Fastpacking over', 'tourbook' ), __( 'Fastpacking trip', 'tourbook' ) ),
		'hike'     => array( __( 'Hike up', 'tourbook' ), __( 'Hike', 'tourbook' ) ),
		'ride'     => array( __( 'Cycling over', 'tourbook' ), __( 'Bike ride', 'tourbook' ) ),
	);
	$vk = isset( $verb[ $t['activity'] ] ) ? $verb[ $t['activity'] ] : array( tourbook_label( $t ) . ' on', tourbook_label( $t ) );
	$in = '' !== $region ? ' ' . sprintf( /* translators: %s: region */ __( 'in %s', 'tourbook' ), $region ) : '';

	if ( $race ) {
		$s1 = sprintf( /* translators: %s: race name */ __( 'Race report: %s', 'tourbook' ), $t['title'] );
		if ( ! empty( $t['race_cat'] ) ) {
			$s1 .= ' (' . $t['race_cat'] . ')';
		}
		$s1 .= $in . '.';
		if ( ! empty( $t['result'] ) ) {
			$s1 .= ' ' . sprintf( /* translators: %s: result */ __( 'Result: %s.', 'tourbook' ), $t['result'] );
		} elseif ( ! empty( $t['outcome'] ) ) {
			$s1 .= ' ' . sprintf( /* translators: %s: outcome */ __( 'Outcome: %s.', 'tourbook' ), $t['outcome'] );
		}
	} elseif ( $t['turned'] && ! empty( $t['goal'] ) && ! $peaks ) {
		/* translators: 1: activity, 2: goal */
		$s1 = sprintf( __( '%1$s towards %2$s, turned back before the summit', 'tourbook' ), $vk[1], $t['goal'] ) . $in . '.';
	} elseif ( $peaks ) {
		$list = count( $peaks ) > 2 ? implode( ', ', array_slice( $peaks, 0, 2 ) ) . ' ' . sprintf( /* translators: %d: more summits */ __( 'and %d more', 'tourbook' ), count( $peaks ) - 2 ) : implode( ' ' . __( 'and', 'tourbook' ) . ' ', $peaks );
		$s1   = $vk[0] . ' ' . $list . $in . '.';
	} else {
		$s1 = $vk[1] . ': ' . $t['title'] . $in . '.';
	}

	$sub = '';
	$st  = trim( (string) $t['subtitle'] );
	if ( '' !== $st ) {
		$sub = rtrim( $st, '. ' ) . '.';
	}

	$bits = array();
	if ( $t['distance'] ) {
		$bits[] = tourbook_km( $t['distance'] ) . ' km';
	}
	if ( $t['vert'] ) {
		$bits[] = sprintf( /* translators: %s: metres */ __( '%s m of elevation gain', 'tourbook' ), tourbook_num( $t['vert'] ) );
	}
	$s2 = $bits ? ucfirst( implode( ' ' . __( 'and', 'tourbook' ) . ' ', $bits ) ) . '.' : '';
	if ( $race && $t['time'] ) {
		$s2 .= ( $s2 ? ' ' : '' ) . sprintf( /* translators: %s: finish time */ __( 'Finish time %s.', 'tourbook' ), $t['time'] );
	}

	$extra = array();
	if ( tourbook_gallery_ids( $t['id'] ) || has_post_thumbnail( $t['id'] ) ) {
		$extra[] = __( 'photographs', 'tourbook' );
	}
	if ( ! empty( $t['conditions'] ) ) {
		$extra[] = $race ? __( 'race details', 'tourbook' ) : __( 'conditions', 'tourbook' );
	}
	if ( ! empty( $t['gpx'] ) ) {
		$extra[] = 'GPX';
	}
	$s3 = '';
	if ( $extra ) {
		$last = array_pop( $extra );
		$s3   = sprintf( /* translators: %s: list like "photographs, conditions and GPX" */ __( 'With %s.', 'tourbook' ), $extra ? implode( ', ', $extra ) . ' ' . __( 'and', 'tourbook' ) . ' ' . $last : $last );
	}

	// Keep what fits into 160 characters, least important last.
	$len   = function ( $s ) { return function_exists( 'mb_strlen' ) ? mb_strlen( $s ) : strlen( $s ); };
	// Priority: facts first, then extras, then the subtitle; shown in reading order.
	$keep = array( 0 => $s1, 2 => $s2, 3 => $s3, 1 => $sub );
	$used = array();
	$text = '';
	foreach ( $keep as $pos => $piece ) {
		if ( '' === $piece ) {
			continue;
		}
		$try = '' === $text ? $piece : $text . ' ' . $piece;
		if ( '' === $text || $len( $try ) <= 160 ) {
			$text         = $try;
			$used[ $pos ] = $piece;
		}
	}
	ksort( $used );
	$out = implode( ' ', $used );
	return apply_filters( 'tourbook_seo_description', tourbook_seo_cut( $out, 160 ), $t );
}

/* ---------- Head output ---------- */

/** Everything printed in the head of a report: description, Open Graph, Twitter card, JSON-LD. */
add_action(
	'wp_head',
	function () {
		if ( tourbook_seo_off() ) {
			return;
		}
		if ( is_singular( 'tour' ) ) {
			$id = get_queried_object_id();
			if ( ! tourbook_seo_public( $id ) ) {
				return; // Drafts, previews, password-protected: no metadata for the public.
			}
			$t = tourbook_tour( $id );
			tourbook_seo_print_tour( $t );
		} elseif ( is_front_page() && tourbook_seo( 'home_schema' ) ) {
			tourbook_seo_print_json( array( '@context' => 'https://schema.org', '@graph' => tourbook_seo_home_graph() ) );
		}
	},
	6
);

function tourbook_seo_print_json( $data ) {
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP ) . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < > & escaped.
}

/** The report's main picture: the featured image, when it is safe to show. */
function tourbook_seo_image( $t, $size = 'large' ) {
	$tid = (int) get_post_thumbnail_id( $t['id'] );
	if ( ! $tid || ! tourbook_image_safe( $tid, $t['id'] ) ) {
		return null;
	}
	$img = wp_get_attachment_image_src( $tid, $size );
	return $img ? array( 'url' => $img[0], 'w' => $img[1], 'h' => $img[2], 'alt' => tourbook_photo_alt( $tid, $t['id'] ) ) : null;
}

function tourbook_seo_print_tour( $t ) {
	$desc  = tourbook_seo_description( $t );
	$title = tourbook_seo_title( $t );
	$url   = get_permalink( $t['id'] );
	$img   = tourbook_seo_image( $t );
	if ( ! tourbook_other_og() ) {
		$tags = array(
			'og:type'             => 'article',
			'og:site_name'        => get_bloginfo( 'name' ),
			'og:locale'           => 'en_GB',
			'og:title'            => $title,
			'og:description'      => $desc,
			'og:url'              => $url,
			'article:published_time' => get_post_time( 'c', true, $t['id'] ),
			'article:modified_time'  => get_post_modified_time( 'c', true, $t['id'] ),
			'twitter:card'        => $img ? 'summary_large_image' : 'summary',
			'twitter:title'       => $title,
			'twitter:description' => $desc,
		);
		if ( $img ) {
			$tags['og:image']        = $img['url'];
			$tags['og:image:width']  = $img['w'];
			$tags['og:image:height'] = $img['h'];
			$tags['og:image:alt']    = $img['alt'];
			$tags['twitter:image']   = $img['url'];
			$tags['twitter:image:alt'] = $img['alt'];
		}
		echo "\n<!-- Tour book SEO -->\n";
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		foreach ( $tags as $k => $v ) {
			$attr = 0 === strpos( $k, 'twitter:' ) ? 'name' : 'property';
			echo '<meta ' . $attr . '="' . esc_attr( $k ) . '" content="' . esc_attr( (string) $v ) . '">' . "\n";
		}
	} else {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	tourbook_seo_print_json( array( '@context' => 'https://schema.org', '@graph' => tourbook_seo_tour_graph( $t, $desc, $url, $img ) ) );
}

/* ---------- JSON-LD ---------- */

function tourbook_seo_person_id() {
	return trailingslashit( home_url( '/' ) ) . '#person';
}

/** Verified profile addresses (https only), one per line in the settings. */
function tourbook_seo_same_as() {
	$out = array();
	foreach ( preg_split( '/\R/', (string) tourbook_seo( 'same_as' ) ) as $l ) {
		$l = esc_url_raw( trim( $l ), array( 'https' ) );
		if ( $l ) {
			$out[] = $l;
		}
	}
	return array_values( array_unique( $out ) );
}

function tourbook_seo_person() {
	$p = array(
		'@type' => 'Person',
		'@id'   => tourbook_seo_person_id(),
		'name'  => (string) tourbook_seo( 'name' ),
		'url'   => home_url( '/' ),
	);
	if ( tourbook_seo( 'job' ) ) {
		$p['jobTitle'] = (string) tourbook_seo( 'job' );
	}
	if ( tourbook_seo( 'club' ) ) {
		$p['affiliation'] = array( '@type' => 'SportsOrganization', 'name' => (string) tourbook_seo( 'club' ) );
	}
	$photo = esc_url_raw( (string) tourbook_seo( 'photo' ), array( 'http', 'https' ) );
	if ( $photo ) {
		$p['image'] = $photo;
	}
	$same = tourbook_seo_same_as();
	if ( $same ) {
		$p['sameAs'] = $same;
	}
	return $p;
}

function tourbook_seo_home_graph() {
	return array(
		tourbook_seo_person(),
		array(
			'@type'       => 'WebSite',
			'@id'         => trailingslashit( home_url( '/' ) ) . '#website',
			'url'         => home_url( '/' ),
			'name'        => (string) tourbook_seo( 'name' ),
			'inLanguage'  => 'en',
			'publisher'   => array( '@id' => tourbook_seo_person_id() ),
			'author'      => array( '@id' => tourbook_seo_person_id() ),
		),
	);
}

function tourbook_seo_tour_graph( $t, $desc, $url, $img ) {
	$post = array(
		'@type'            => 'BlogPosting',
		'@id'              => $url . '#article',
		'mainEntityOfPage' => array( '@type' => 'WebPage', '@id' => $url ),
		'url'              => $url,
		'headline'         => tourbook_seo_cut( tourbook_seo_text( $t['title'] ), 110 ),
		'description'      => $desc,
		'inLanguage'       => 'en',
		'author'           => array( '@id' => tourbook_seo_person_id() ),
		'publisher'        => array( '@id' => tourbook_seo_person_id() ),
		'datePublished'    => get_post_time( 'c', true, $t['id'] ),
		'dateModified'     => get_post_modified_time( 'c', true, $t['id'] ),
	);
	if ( $img ) {
		$post['image'] = array( '@type' => 'ImageObject', 'url' => $img['url'], 'width' => $img['w'], 'height' => $img['h'] );
	}
	// The day of the tour is not the day of publishing.
	if ( $t['date'] ) {
		$post['temporalCoverage'] = $t['date'];
	}
	$kw = array_filter( array_merge( array( tourbook_seo_type_label( $t ) ), array_map( 'tourbook_seo_text', wp_list_pluck( (array) $t['peaks'], 'name' ) ), 'ride' === $t['activity'] ? array_map( function ( $x ) { return tourbook_seo_text( preg_replace( '/\s*\(.*\)\s*$/', '', $x ) ); }, tourbook_passes_list( $t ) ) : array() ) );
	if ( $kw ) {
		$post['keywords'] = implode( ', ', $kw );
	}
	// Place: the first summit with a known position (never the start, which can be a home address), else the region.
	$place = null;
	foreach ( (array) $t['peaks'] as $p ) {
		if ( is_object( $p ) ) {
			$lat = get_term_meta( $p->term_id, '_tb_lat', true );
			$lon = get_term_meta( $p->term_id, '_tb_lon', true );
			if ( is_numeric( $lat ) && is_numeric( $lon ) ) {
				$place = array( '@type' => 'Place', 'name' => tourbook_seo_text( $p->name ), 'geo' => array( '@type' => 'GeoCoordinates', 'latitude' => round( (float) $lat, 5 ), 'longitude' => round( (float) $lon, 5 ) ) );
				break;
			}
		}
	}
	if ( ! $place && '' !== trim( (string) $t['region'] ) ) {
		$place = array( '@type' => 'Place', 'name' => trim( (string) $t['region'] ) );
	}
	if ( $place ) {
		$post['contentLocation'] = $place;
	}
	$crumbs = array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $url . '#breadcrumb',
		'itemListElement' => array(
			array( '@type' => 'ListItem', 'position' => 1, 'name' => __( 'Home', 'tourbook' ), 'item' => home_url( '/' ) ),
			array( '@type' => 'ListItem', 'position' => 2, 'name' => __( 'Tour Book', 'tourbook' ), 'item' => tourbook_overview_url() ),
			array( '@type' => 'ListItem', 'position' => 3, 'name' => tourbook_seo_text( $t['title'] ), 'item' => $url ),
		),
	);
	return array( tourbook_seo_person(), $post, $crumbs );
}

/* ---------- Robots and sitemap ---------- */

/** Peak pages with fewer than "peak_min" published tours. */
function tourbook_seo_thin_peaks() {
	$min = max( 1, (int) tourbook_seo( 'peak_min' ) );
	$out = array();
	foreach ( (array) get_terms( array( 'taxonomy' => 'tour_peak', 'hide_empty' => false, 'fields' => 'all' ) ) as $term ) {
		if ( is_object( $term ) && count( tourbook_posts_of_peak( $term->term_id ) ) < $min ) {
			$out[] = $term->term_id;
		}
	}
	return $out;
}

/** Ids of published, unprotected tours of a peak. */
function tourbook_posts_of_peak( $term_id ) {
	return get_posts( array( 'post_type' => 'tour', 'post_status' => 'publish', 'has_password' => false, 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => 'tour_peak', 'terms' => (int) $term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
}

add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( tourbook_seo_off() ) {
			return $robots;
		}
		$noindex = false;
		if ( is_singular( 'tour' ) ) {
			$noindex = ! tourbook_seo_public( get_queried_object_id() );
		} elseif ( is_tax( 'tour_peak' ) ) {
			$term    = get_queried_object();
			$noindex = $term && count( tourbook_posts_of_peak( $term->term_id ) ) < max( 1, (int) tourbook_seo( 'peak_min' ) );
		}
		if ( $noindex ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
			if ( is_singular( 'tour' ) ) {
				$robots['nofollow'] = true;
				unset( $robots['follow'] );
			}
		}
		return $robots;
	}
);

/* Sitemap: no password-protected reports, no peak pages with too few tours. Drafts and private ones are never in it. */
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $type ) {
		if ( 'tour' === $type ) {
			$args['has_password'] = false;
			$args['post_status']  = 'publish';
		}
		return $args;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies_query_args',
	function ( $args, $tax ) {
		if ( 'tour_peak' === $tax ) {
			$args['hide_empty'] = true;
			$thin               = tourbook_seo_thin_peaks();
			if ( $thin ) {
				$args['exclude'] = $thin;
			}
		}
		return $args;
	},
	10,
	2
);
/* ---------- Settings page ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=tour', __( 'Search (SEO)', 'tourbook' ), __( 'Search (SEO)', 'tourbook' ), 'manage_options', 'tourbook-seo', 'tourbook_seo_page' );
	}
);

function tourbook_seo_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['tourbook_seo_save'] ) && check_admin_referer( 'tourbook_seo' ) ) {
		$in    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$same  = array();
		foreach ( preg_split( '/\R/', isset( $in['same_as'] ) ? (string) $in['same_as'] : '' ) as $l ) {
			$l = esc_url_raw( trim( $l ), array( 'https' ) );
			if ( $l ) {
				$same[] = $l;
			}
		}
		update_option(
			'tourbook_seo',
			array(
				'name'        => sanitize_text_field( isset( $in['name'] ) ? $in['name'] : '' ),
				'job'         => sanitize_text_field( isset( $in['job'] ) ? $in['job'] : '' ),
				'club'        => sanitize_text_field( isset( $in['club'] ) ? $in['club'] : '' ),
				'photo'       => esc_url_raw( isset( $in['photo'] ) ? trim( $in['photo'] ) : '', array( 'http', 'https' ) ),
				'same_as'     => implode( "\n", array_unique( $same ) ),
				'peak_min'    => max( 1, min( 20, (int) ( isset( $in['peak_min'] ) ? $in['peak_min'] : 2 ) ) ),
				'home_schema' => empty( $in['home_schema'] ) ? 0 : 1,
			),
			false
		);
		$msg = __( 'Saved.', 'tourbook' );
	}
	$o = tourbook_seo();
	echo '<div class="wrap"><h1>' . esc_html__( 'Search (SEO)', 'tourbook' ) . '</h1>';
	if ( $msg ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $msg ) . '</p></div>';
	}
	if ( tourbook_seo_off() ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Another SEO plugin is active, so the tour book prints no titles, descriptions or structured data of its own.', 'tourbook' ) . '</p></div>';
	}
	echo '<p style="max-width:720px">' . esc_html__( 'Every published tour and race report gets a title, a meta description, share tags and structured data on its own, from its facts. You do not have to do anything per report. To say it your own way, fill in "Search description" in the tour details. The home page and the Tour book overview keep the descriptions you made in Elementor.', 'tourbook' ) . '</p>';
	echo '<form method="post">';
	wp_nonce_field( 'tourbook_seo' );
	echo '<table class="form-table"><tbody>';
	$row = function ( $k, $label, $help = '', $type = 'text' ) use ( $o ) {
		echo '<tr><th scope="row"><label for="tbs_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><input id="tbs_' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" type="' . esc_attr( $type ) . '" class="regular-text" value="' . esc_attr( $o[ $k ] ) . '">' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
	};
	$row( 'name', __( 'Name', 'tourbook' ), __( 'In titles ("… | Race Report | Loris J. Kaufmann") and structured data.', 'tourbook' ) );
	$row( 'job', __( 'Athlete line', 'tourbook' ), __( 'e.g. Trail and ultra runner.', 'tourbook' ) );
	$row( 'club', __( 'Club', 'tourbook' ) );
	$row( 'photo', __( 'Profile photo address', 'tourbook' ), __( 'Full address of a picture of you (Media → click the picture → copy the file address). Empty = left out.', 'tourbook' ), 'url' );
	echo '<tr><th scope="row"><label for="tbs_same_as">' . esc_html__( 'Your profiles', 'tourbook' ) . '</label></th><td><textarea id="tbs_same_as" name="same_as" rows="5" class="large-text code" placeholder="https://www.strava.com/athletes/…&#10;https://www.instagram.com/…">' . esc_textarea( $o['same_as'] ) . '</textarea><p class="description">' . esc_html__( 'One address per line, only profiles that are really yours (https). Google uses them to connect this site with you.', 'tourbook' ) . '</p></td></tr>';
	echo '<tr><th scope="row"><label for="tbs_peak_min">' . esc_html__( 'Peak pages', 'tourbook' ) . '</label></th><td><input id="tbs_peak_min" name="peak_min" type="number" min="1" max="20" class="small-text" value="' . esc_attr( $o['peak_min'] ) . '"> ' . esc_html__( 'tours needed before a peak page is shown to search engines', 'tourbook' ) . '</td></tr>';
	echo '<tr><th scope="row">' . esc_html__( 'Home page', 'tourbook' ) . '</th><td><label><input type="checkbox" name="home_schema" value="1"' . checked( $o['home_schema'], 1, false ) . '> ' . esc_html__( 'Add structured data about you and the website (the title and description stay as they are)', 'tourbook' ) . '</label></td></tr>';
	echo '</tbody></table><p class="submit"><button class="button button-primary" name="tourbook_seo_save" value="1">' . esc_html__( 'Save', 'tourbook' ) . '</button></p></form></div>';
}
