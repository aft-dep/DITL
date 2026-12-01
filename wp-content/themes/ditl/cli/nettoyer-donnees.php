<?php
/**
 * Nettoyage des donnees obsoletes (phase 2 du devis, lot 6 de l'analyse WPML).
 *
 * Retire de la base ce qui ne sert plus depuis la refonte (Elementor, Ultimate
 * Post Kit, Ivory Search et All In One WP Security supprimes le 22/10/2026),
 * sans aucun effet sur l'affichage :
 * 1. revisions : les 5 plus recentes de chaque contenu sont gardees (historique
 *    recent de l'AFT), les plus anciennes supprimees avec leurs metas (pour
 *    l'essentiel des copies de la mise en page Elementor) ;
 * 2. metas _elementor_* de tous les contenus (le theme ne les lit plus : toutes
 *    les pages sont rendues par les gabarits et leurs champs _ditl_*) ;
 * 3. contenus residuels des extensions retirees : modeles Elementor
 *    (elementor_library) et formulaires d'Ivory Search (is_search_form) ;
 * 4. reglages des extensions retirees (elementor*, _elementor*, e_editor_counter,
 *    ultimate_post_kit*, woocommerce_*, is_menu_search, is_settings,
 *    aio_wp_security_configs, aiowpsec_*) ;
 * 5. tables des extensions retirees : wp_aiowps_* (dont le journal d'audit
 *    d'AIOS, qui ne doit jamais sortir du serveur) et wp_e_events (Elementor) ;
 * 6. transients expires ;
 * 7. OPTIMIZE des tables allegees (posts, postmeta, options).
 *
 * NON TOUCHES (decisions) : le contenu (post_content) des pages a gabarit, qui
 * sert encore a la recherche du site ; les donnees de Polylang (retirees avec
 * l'extension, 2 a 4 semaines apres la bascule WPML) ; les cartes MapGeo
 * (extension active).
 *
 * Idempotent : un rejeu n'ecrit rien. SAUVEGARDER LA BASE AVANT (console :
 * wp db export ... hors htdocs). Usage :
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/nettoyer-donnees.php dry-run
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/nettoyer-donnees.php
 * puis vider le cache de pages.
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$ditl_nd_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_nd_dry_run = in_array( 'dry-run', $ditl_nd_args, true );

if ( array_diff( $ditl_nd_args, array( 'dry-run' ) ) ) {
	WP_CLI::error( 'Argument inconnu : seul "dry-run" est accepte.' );
}

require_once ABSPATH . 'wp-admin/includes/plugin.php';

foreach ( array( 'elementor/elementor.php', 'ultimate-post-kit/ultimate-post-kit.php', 'add-search-to-menu/add-search-to-menu.php', 'all-in-one-wp-security-and-firewall/wp-security.php' ) as $ditl_nd_extension ) {
	if ( is_plugin_active( $ditl_nd_extension ) ) {
		WP_CLI::error( sprintf( 'Extension encore active : %s. Nettoyage refuse.', $ditl_nd_extension ) );
	}
}

global $wpdb;

if ( $ditl_nd_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

$ditl_nd_taille = static function () use ( $wpdb ) {
	// MySQL 8 garde les statistiques de taille en cache (24 h par defaut).
	$wpdb->query( 'SET SESSION information_schema_stats_expiry = 0' );
	return (float) $wpdb->get_var( 'SELECT ROUND(SUM(data_length + index_length) / 1048576, 1) FROM information_schema.tables WHERE table_schema = DATABASE()' );
};

$ditl_nd_total = 0;
$ditl_nd_log   = static function ( $etape, $nombre ) use ( $ditl_nd_dry_run, &$ditl_nd_total ) {
	$ditl_nd_total += $nombre;
	WP_CLI::log( sprintf( '  %s %s : %d', $ditl_nd_dry_run ? '[simulation]' : '[fait]', $etape, $nombre ) );
};

$ditl_nd_avant = $ditl_nd_taille();
WP_CLI::log( sprintf( 'Taille de la base avant : %s Mo', $ditl_nd_avant ) );

// 1. Revisions au-dela des 5 plus recentes de chaque contenu.
$ditl_nd_revisions = array_map(
	'intval',
	$wpdb->get_col(
		"SELECT ID FROM (
			SELECT ID, ROW_NUMBER() OVER (PARTITION BY post_parent ORDER BY post_date DESC, ID DESC) AS rang
			FROM {$wpdb->posts} WHERE post_type = 'revision'
		) r WHERE rang > 5"
	)
);
$ditl_nd_log( 'revisions anciennes (5 plus recentes gardees par contenu)', count( $ditl_nd_revisions ) );

if ( ! $ditl_nd_dry_run ) {
	foreach ( array_chunk( $ditl_nd_revisions, 500 ) as $ditl_nd_lot ) {
		$ditl_nd_liste = implode( ',', $ditl_nd_lot );
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ($ditl_nd_liste)" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- entiers.
		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ($ditl_nd_liste) AND post_type = 'revision'" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- entiers.
	}
}

// 2. Metas Elementor restantes (contenus et revisions gardees).
$ditl_nd_like = $wpdb->esc_like( '_elementor' ) . '%';
$ditl_nd_log( 'metas _elementor_*', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $ditl_nd_like ) ) );

if ( ! $ditl_nd_dry_run ) {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $ditl_nd_like ) );
}

// 3. Contenus residuels des extensions retirees.
$ditl_nd_residus = array_map( 'intval', $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('elementor_library', 'is_search_form')" ) );
$ditl_nd_log( 'modeles Elementor et formulaires Ivory Search', count( $ditl_nd_residus ) );

if ( ! $ditl_nd_dry_run ) {
	foreach ( $ditl_nd_residus as $ditl_nd_id ) {
		wp_delete_post( $ditl_nd_id, true );
	}
}

// 4. Reglages des extensions retirees.
$ditl_nd_options = $wpdb->get_col(
	"SELECT option_name FROM {$wpdb->options}
	 WHERE option_name REGEXP '^(elementor|_elementor|ultimate_post_kit|woocommerce_|aiowpsec_)'
	    OR option_name IN ('e_editor_counter', 'is_menu_search', 'is_settings', 'aio_wp_security_configs')"
);
$ditl_nd_log( 'reglages des extensions retirees', count( $ditl_nd_options ) );

if ( ! $ditl_nd_dry_run ) {
	foreach ( $ditl_nd_options as $ditl_nd_option ) {
		delete_option( $ditl_nd_option );
	}
}

// 5. Tables des extensions retirees.
$ditl_nd_tables = $wpdb->get_col(
	$wpdb->prepare(
		'SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND (table_name LIKE %s OR table_name = %s)',
		$wpdb->esc_like( $wpdb->prefix . 'aiowps_' ) . '%',
		$wpdb->prefix . 'e_events'
	)
);
$ditl_nd_log( 'tables (' . implode( ', ', $ditl_nd_tables ) . ')', count( $ditl_nd_tables ) );

if ( ! $ditl_nd_dry_run ) {
	foreach ( $ditl_nd_tables as $ditl_nd_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $ditl_nd_table ) . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- nom lu dans information_schema.
	}
}

// 6. Transients expires.
$ditl_nd_expires = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d",
		$wpdb->esc_like( '_transient_timeout_' ) . '%',
		time()
	)
);
$ditl_nd_log( 'transients expires', $ditl_nd_expires );

if ( ! $ditl_nd_dry_run ) {
	delete_expired_transients( true );
}

// 7. Optimisation (seulement si quelque chose a ete supprime).
if ( ! $ditl_nd_dry_run && $ditl_nd_total > 0 ) {
	foreach ( array( $wpdb->posts, $wpdb->postmeta, $wpdb->options ) as $ditl_nd_table ) {
		$wpdb->query( "OPTIMIZE TABLE `$ditl_nd_table`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tables du coeur.
	}
	wp_cache_flush();
	WP_CLI::log( sprintf( 'Taille de la base apres : %s Mo', $ditl_nd_taille() ) );
}

WP_CLI::success( sprintf( '%d element(s) %s.', $ditl_nd_total, $ditl_nd_dry_run ? 'a supprimer' : 'supprime(s)' ) );
