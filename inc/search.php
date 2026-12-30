<?php
/**
 * Helmet search. WordPress only looks at names and descriptions, so "modular" or "xl" found nothing.
 *
 * Each search is read as a list of things to look for: a type, a model, a colour, a size, or words from the
 * name and the model's details. Colours and types find exactly what the store's own filters find.
 */

defined( 'ABSPATH' ) || exit;

/** Other names for the same thing, turned into the name this store uses. Add more here. */
function hjc_search_same() {
	return array(
		"/['’]s\\b/u"                                                     => '',
		'/\bflip[\s-]?(ups?|fronts?)?\b|\bmodulars?\b|\bconvertibles?\b/' => 'modular',
		'/\bopen[\s-]?faced?\b|\b(three[\s-]quarters?|3\/4|jet|half)\b/'  => 'open-face',
		'/\bfull[\s-]?faced?\b|\bintegral\b/'                             => 'full-face',
		'/\boff[\s-]?road\b|\bmoto(cross|x)\b|\bmx\b|\bdirt[\s-]?bikes?\b/' => 'off-road',
		'/\b(bluetooth|intercoms?|headsets?|comms)\b/'                    => 'intercom',
		'/\bspectacles\b/'                                                => 'glasses',
		'/\brac(ing|ers?)\b/'                                             => 'race',
		'/\bcommut(e|es|er|ers|ing)\b/'                                   => 'commut',
		'/\bcruis(e|er|ers|ing)\b/'                                       => 'cruis',
		'/\bvintage\b/'                                                   => 'retro',
		'/\bred[\s-]?bull\b/'                                             => 'red_bull',
		'/\b(gray|silver)\b/'                                             => 'grey',
		'/\bnavy\b/'                                                      => 'blue',
		'/\b(cream|ivory)\b/'                                             => 'beige',
		'/\bmatte?\b(\s+black\b)?/'                                       => 'matte_black',
		'/\b(extra|x)[\s-]?small\b/'                                      => 'xs',
		'/\b(extra|x)[\s-]?large\b/'                                      => 'xl',
		'/\bsmall\b/'                                                     => 's',
		'/\bmedium\b/'                                                    => 'm',
		'/\blarge\b/'                                                     => 'l',
		'/\bxxl\b/'                                                       => '2xl',
		'/\bxxxl\b/'                                                      => '3xl',
		// "rpha12n" and "i-31" are written "RPHA 12N" and "i31" here.
		'/\brpha[\s-]?(\d+n?)\b/'                                         => 'rpha_$1',
		'/\b([cfiv])[\s-](\d{1,3})\b/'                                    => '$1$2',
	);
}

/** Everything the store can say about its helmets: the names, and the words in the models' details. */
function hjc_search_texts() {
	static $texts = null;
	if ( null === $texts ) {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$posts = $wpdb->get_results( "SELECT post_title, post_excerpt, post_content FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'" );
		$about = $wpdb->get_col( $wpdb->prepare( "SELECT CONCAT( tt.description, ' ', COALESCE( GROUP_CONCAT( tm.meta_value SEPARATOR ' ' ), '' ) ) FROM {$wpdb->term_taxonomy} tt LEFT JOIN {$wpdb->termmeta} tm ON tm.term_id = tt.term_id AND tm.meta_key IN ( 'hjc_model_best_for', 'hjc_model_features', 'hjc_model_certification', 'hjc_model_liner', 'hjc_model_comms' ) WHERE tt.taxonomy = %s GROUP BY tt.term_taxonomy_id", HJC_MODEL_TAX ) );
		// phpcs:enable
		$texts = array(
			'names' => ' ' . strtolower( implode( ' ', wp_list_pluck( $posts, 'post_title' ) ) ) . ' ',
			'about' => ' ' . strtolower( implode( ' ', array_merge( $about, wp_list_pluck( $posts, 'post_excerpt' ), wp_list_pluck( $posts, 'post_content' ) ) ) ) . ' ',
		);
	}
	return $texts;
}

/** The closest word the store knows to one it doesn't, for small typing mistakes. Empty when nothing is close. */
function hjc_search_closest( $word, $known ) {
	$most  = strlen( $word ) < 8 ? 1 : 2;
	$best  = '';
	$least = $most + 1;
	if ( strlen( $word ) < 3 || preg_match( '/\d/', $word ) ) {
		return '';
	}
	foreach ( $known as $try ) {
		if ( $try[0] !== $word[0] ) {
			continue;
		}
		if ( str_starts_with( $try, $word ) ) {
			return $try;
		}
		$off = levenshtein( $word, $try );
		// Two letters the wrong way round count as one mistake.
		if ( 2 === $off && count_chars( $word, 1 ) === count_chars( $try, 1 ) ) {
			$off = 1;
		}
		if ( $off < $least && strlen( $word ) > 3 ) {
			$least = $off;
			$best  = $try;
		}
	}
	return $best;
}

/**
 * What a search asks for:
 * types, models, colours and sizes (lists of slugs), words (each a list of alternatives), names (parts of a helmet's name),
 * fixed (typed word => word used instead), ignored (words that match nothing), and exact (how a full name would be written).
 */
function hjc_search_plan( $typed ) {
	static $plans = array();
	if ( isset( $plans[ $typed ] ) ) {
		return $plans[ $typed ];
	}
	$list  = function ( $tax ) {
		$terms = taxonomy_exists( $tax ) ? get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true ) ) : array();
		return is_wp_error( $terms ) ? array() : array_map( 'strtolower', wp_list_pluck( $terms, 'name', 'slug' ) );
	};
	$types    = $list( 'product_cat' );
	$models   = $list( HJC_MODEL_TAX );
	$sizes    = $list( HJC_SIZE_TAX );
	$shades   = $list( HJC_COLOUR_TAX );
	$families = array_flip( array_map( 'strtolower', hjc_colour_families() ) );
	$texts    = hjc_search_texts();
	// Words that are true of every helmet, or that say nothing about one.
	$skip  = array( 'helmet', 'helmets', 'hjc', 'size', 'sizes', 'colour', 'color', 'coloured', 'colored', 'motorcycle', 'motorbike', 'a', 'an', 'the', 'and', 'or', 'for', 'with', 'in', 'of', 'to', 'my', 'me', 'on', 'is', 'under' );
	$also  = array( 'intercom' => array( 'intercom', 'smart hjc' ) );
	$known = array_unique(
		array_merge(
			array_keys( $families ),
			array_values( $types ),
			array( 'helmet', 'modular', 'motocross', 'bluetooth', 'intercom', 'glasses', 'touring', 'adventure', 'racing', 'retro', 'scooter' ),
			array_filter( preg_split( '/[^a-z]+/', $texts['names'] . ' ' . implode( ' ', $shades ) ), fn( $word ) => strlen( $word ) > 3 )
		)
	);

	$fixed = array();
	$plain = trim( preg_replace( '/\s+/', ' ', strtolower( remove_accents( $typed ) ) ) );
	// The second time round, words with small typing mistakes have been put right.
	for ( $round = 0; $round < 2; $round++ ) {
		$plan = array( 'types' => array(), 'models' => array(), 'colours' => array(), 'sizes' => array(), 'words' => array(), 'names' => array(), 'fixed' => $fixed, 'ignored' => array() );
		$text = ' ' . $plain . ' ';
		// HJC's own two-colour names, such as "Black/Red", also typed "red and black".
		foreach ( $shades as $slug => $name ) {
			if ( str_contains( $name, '/' ) ) {
				list( $one, $two ) = array_map( fn( $part ) => preg_quote( $part, '~' ), explode( '/', $name, 2 ) );
				$between           = '(\s*/\s*|\s+and\s+|\s*&\s*|\s+)';
				$text              = preg_replace( "~\\b($one$between$two|$two$between$one)\\b~", ' shade:' . $slug . ' ', $text );
			}
		}
		$same  = hjc_search_same();
		$text  = preg_replace( array_keys( $same ), array_values( $same ), $text );
		$words = array_unique( preg_split( '/[^a-z0-9_:\/-]+/', $text, -1, PREG_SPLIT_NO_EMPTY ) );
		$again = false;

		foreach ( $words as $word ) {
			$word = trim( $word, '-/' );
			if ( '' === $word || in_array( $word, $skip, true ) ) {
				continue;
			}
			if ( str_starts_with( $word, 'shade:' ) ) {
				$plan['colours'][] = substr( $word, 6 );
			} elseif ( 'matte_black' === $word && isset( $shades['matte-black'] ) ) {
				$plan['colours'][] = 'matte-black';
			} elseif ( isset( $families[ $word ] ) ) {
				array_push( $plan['colours'], ...explode( ',', $families[ $word ] ) );
			} elseif ( in_array( $word, $shades, true ) ) {
				$plan['colours'][] = (string) array_search( $word, $shades, true );
			} elseif ( in_array( $word, $sizes, true ) ) {
				$plan['sizes'][] = (string) array_search( $word, $sizes, true );
			} elseif ( in_array( $word, $types, true ) ) {
				$plan['types'][] = (string) array_search( $word, $types, true );
			} elseif ( preg_match( '/^rpha_\d+n$/', $word ) ) {
				$plan['names'][] = str_replace( '_', ' ', $word );
			} elseif ( preg_match( '/^(rpha_|[cfiv])\d+$/', $word ) ) {
				// "rpha 1" is the RPHA 1 and not the 12. With no such model, "rpha 7" finds the 71 and 72.
				$name  = str_replace( '_', ' ', $word );
				$found = array_keys( $models, $name, true );
				$found = $found ? $found : array_keys( array_filter( $models, fn( $model ) => str_starts_with( $model, $name ) ) );
				if ( $found ) {
					array_push( $plan['models'], ...array_map( 'strval', $found ) );
				} else {
					$plan['ignored'][] = $name;
				}
			} elseif ( preg_match( '/^\d+n?$/', $word ) ) {
				// A number is part of a name ("2025"), or a model's number ("31" is the RPHA 31, i31 and V31).
				$found = array_keys( array_filter( $models, fn( $model ) => preg_match( "/(^|\\D)$word\$/", $model ) ) );
				if ( str_contains( $texts['names'], " $word " ) && ( ! $found || $plan['names'] || $plan['models'] ) ) {
					$plan['names'][] = $word;
				} elseif ( $found ) {
					array_push( $plan['models'], ...array_map( 'strval', $found ) );
				} else {
					$plan['ignored'][] = $word;
				}
			} else {
				$word = str_replace( '_', ' ', $word );
				if ( str_contains( $texts['names'], $word ) ) {
					$plan['words'][] = array( $word );
				} elseif ( str_contains( $texts['about'], ' ' . $word ) || str_contains( $texts['about'], '-' . $word ) ) {
					$plan['words'][] = $also[ $word ] ?? array( $word );
				} else {
					$close = $round ? '' : hjc_search_closest( $word, $known );
					if ( $close ) {
						$fixed[ $word ] = $close;
						$plain          = preg_replace( '/\b' . preg_quote( $word, '/' ) . '\b/', $close, $plain );
						$again          = true;
					}
					$plan['ignored'][] = $word;
				}
			}
		}
		if ( ! $again ) {
			break;
		}
	}

	$plan['fixed'] = $fixed;
	$plan['some']  = $plan['types'] || $plan['models'] || $plan['colours'] || $plan['sizes'] || $plan['words'] || $plan['names'];
	$plan['exact'] = array_unique( array( $plain, trim( preg_replace( '/\s+/', ' ', str_replace( '_', ' ', preg_replace( array( '/\b(hjc|helmets?)\b/', '/\brpha[\s-]?(\d+n?)\b/', '/\b([cfiv])[\s-](\d{1,3})\b/' ), array( '', 'rpha $1', '$1$2' ), $plain ) ) ) ) ) );
	$plans[ $typed ] = $plan;
	return $plan;
}

/** The plan for the search on this page, or an empty one when nobody is searching. */
function hjc_search_now() {
	return is_search() ? hjc_search_plan( get_search_query( false ) ) : array( 'colours' => array(), 'sizes' => array(), 'fixed' => array(), 'ignored' => array(), 'some' => false );
}

/** A list of texts for use inside IN ( ... ). */
function hjc_sql_list( $values ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders
	return $wpdb->prepare( implode( ', ', array_fill( 0, count( $values ), '%s' ) ), array_values( $values ) );
}

add_filter(
	'posts_search',
	function ( $sql, $query ) {
		if ( is_admin() || ! $query->is_search() || 'product' !== $query->get( 'post_type' ) || ! taxonomy_exists( HJC_MODEL_TAX ) ) {
			return $sql;
		}
		global $wpdb;
		$plan    = hjc_search_plan( $query->get( 's' ) );
		$open    = is_user_logged_in() ? '' : " AND ( {$wpdb->posts}.post_password = '' )";
		$in_term = "{$wpdb->posts}.ID IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE %s )";
		if ( ! $plan['some'] ) {
			// Only words like "helmet" show the whole store. Words that match nothing show nothing.
			return $plan['ignored'] ? ' AND 1 = 0' : $open;
		}

		// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.PreparedSQLPlaceholders
		$all = array();
		foreach ( array( 'types' => 'product_cat', 'models' => HJC_MODEL_TAX, 'colours' => HJC_COLOUR_TAX, 'sizes' => HJC_SIZE_TAX ) as $kind => $tax ) {
			if ( $plan[ $kind ] ) {
				$all[] = sprintf( $in_term, $wpdb->prepare( 'tt.taxonomy = %s', $tax ) . ' AND t.slug IN ( ' . hjc_sql_list( $plan[ $kind ] ) . ' )' );
			}
		}
		foreach ( $plan['names'] as $part ) {
			$all[] = $wpdb->prepare( "CONCAT( ' ', {$wpdb->posts}.post_title, ' ' ) LIKE %s", '% ' . $wpdb->esc_like( $part ) . ' %' );
		}
		foreach ( $plan['words'] as $alternatives ) {
			$any = array();
			foreach ( $alternatives as $word ) {
				$any[] = $wpdb->prepare( "{$wpdb->posts}.post_title LIKE %s", '%' . $wpdb->esc_like( $word ) . '%' );
				// In longer text only the start of a word counts, so "art" doesn't find "part".
				foreach ( array( '% ', '%-' ) as $before ) {
					$start = $before . $wpdb->esc_like( $word ) . '%';
					$any[] = $wpdb->prepare( "CONCAT( ' ', {$wpdb->posts}.post_excerpt, ' ', {$wpdb->posts}.post_content ) LIKE %s", $start );
					$any[] = sprintf(
						$in_term,
						$wpdb->prepare(
							"tt.taxonomy = %s AND ( CONCAT( ' ', tt.description ) LIKE %s OR EXISTS ( SELECT 1 FROM {$wpdb->termmeta} tm WHERE tm.term_id = t.term_id AND tm.meta_key IN ( 'hjc_model_best_for', 'hjc_model_features', 'hjc_model_certification', 'hjc_model_liner', 'hjc_model_comms' ) AND CONCAT( ' ', tm.meta_value ) LIKE %s ) )",
							HJC_MODEL_TAX,
							$start,
							$start
						)
					);
				}
			}
			$all[] = '( ' . implode( ' OR ', $any ) . ' )';
		}
		// phpcs:enable
		// A helmet's full name always finds that helmet, whatever its words mean on their own.
		return "$open AND ( {$wpdb->posts}.post_title IN ( " . hjc_sql_list( $plan['exact'] ) . ' ) OR ( ' . implode( ' AND ', $all ) . ' ) )';
	},
	10,
	2
);

// Best matches first: the exact name, then words found in the name, then the store's own order. A chosen sort order is left alone.
add_filter(
	'posts_search_orderby',
	function ( $sql, $query ) {
		if ( is_admin() || 'product' !== $query->get( 'post_type' ) || ! in_array( $query->get( 'orderby' ), array( '', 'relevance' ), true ) ) {
			return $sql;
		}
		global $wpdb;
		$plan  = hjc_search_plan( $query->get( 's' ) );
		$order = array( "{$wpdb->posts}.post_title IN ( " . hjc_sql_list( $plan['exact'] ) . ' ) DESC' );
		$named = array();
		foreach ( $plan['words'] as $alternatives ) {
			$named[] = $wpdb->prepare( "( {$wpdb->posts}.post_title LIKE %s )", '%' . $wpdb->esc_like( $alternatives[0] ) . '%' );
		}
		if ( $named ) {
			$order[] = '( ' . implode( ' + ', $named ) . ' ) DESC';
		}
		return implode( ', ', $order ) . ", {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC";
	},
	10,
	2
);

/** Say so when a word was put right or left out, so nobody wonders where the results came from. */
function hjc_search_note() {
	$plan  = hjc_search_now();
	$lines = array();
	foreach ( $plan['fixed'] as $typed => $used ) {
		/* translators: 1: the word typed, 2: the word used instead */
		$lines[] = sprintf( __( 'Nothing matches “%1$s”, so these are the results for “%2$s”.', 'hjc-helmets' ), $typed, $used );
	}
	if ( $plan['some'] ) {
		foreach ( $plan['ignored'] as $word ) {
			/* translators: %s: a word from the search */
			$lines[] = sprintf( __( 'Nothing matches “%s”, so that word was left out.', 'hjc-helmets' ), $word );
		}
	}
	return implode( ' ', $lines );
}
