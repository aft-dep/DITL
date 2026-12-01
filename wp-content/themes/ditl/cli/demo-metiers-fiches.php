<?php
/**
 * Rattache des metiers (taxonomie ditl_poste, filtre "Metiers") aux 10 fiches
 * d'exemple de la boite a outils, pour que le filtre et les badges metiers
 * soient visibles et testables en preprod avant les vraies fiches de l'AFT.
 *
 * Fiches visees : celles importees avec les id 1 a 10 du jeu d'exemple
 * (meta _ditl_import_id), dans toutes leurs langues. Metiers choisis dans la
 * ou les familles de chaque fiche (2 a 3 par fiche), retrouves par leur code
 * (_ditl_code) dans la langue de la fiche. AJOUT seulement : aucun metier
 * deja rattache n'est retire. Les vraies fiches de l'AFT (import du CSV)
 * remplaceront ces exemples.
 *
 * GARDE-FOU : hotes local (ditlproject.test) et preprod
 * (preprod.ditlproject.eu) seulement.
 *
 * Idempotent. Usage :
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/demo-metiers-fiches.php dry-run
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/demo-metiers-fiches.php
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$ditl_dm_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_dm_dry_run = in_array( 'dry-run', $ditl_dm_args, true );

if ( array_diff( $ditl_dm_args, array( 'dry-run' ) ) ) {
	WP_CLI::error( 'Argument inconnu : seul "dry-run" est accepte.' );
}

$ditl_dm_hote = (string) wp_parse_url( home_url(), PHP_URL_HOST );

if ( ! in_array( $ditl_dm_hote, array( 'ditlproject.test', 'preprod.ditlproject.eu' ), true ) ) {
	WP_CLI::error( sprintf( 'Hote "%s" non autorise (local et preprod seulement).', $ditl_dm_hote ) );
}

// Identifiant d'import de la fiche d'exemple => codes des metiers.
$ditl_dm_carte = array(
	'1'  => array( 'conducteur_porteur', 'conducteur_semi_remorque' ),                     // Rallonges de pedales.
	'2'  => array( 'cariste', 'preparateur_commandes' ),                                  // Planning de conduite adaptee.
	'3'  => array( 'conducteur_porteur', 'conducteur_plateau' ),                          // Transfer Plate.
	'4'  => array( 'magasinier', 'agent_quai' ),                                          // SAMMI.
	'5'  => array( 'conducteur_porteur', 'conducteur_demenageur' ),                       // Siege pivotant.
	'6'  => array( 'conducteur_semi_remorque', 'conducteur_citerne' ),                    // Accelerateur a gachette.
	'7'  => array( 'conducteur_semi_remorque', 'conducteur_frigorifique', 'cariste' ),    // Aide a la vigilance.
	'8'  => array( 'preparateur_commandes', 'magasinier' ),                               // Assistance par pictogrammes.
	'9'  => array( 'preparateur_commandes', 'agent_quai' ),                               // Lunettes intelligentes.
	'10' => array( 'conducteur_porteur', 'conducteur_benne' ),                            // Spinner de direction.
);

if ( $ditl_dm_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

global $wpdb;
$ditl_dm_ecritures = 0;

foreach ( $ditl_dm_carte as $ditl_dm_import => $ditl_dm_codes ) {
	$ditl_dm_fiches = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ditl_import_id' AND m.meta_value = %s
			 WHERE p.post_type = %s AND p.post_status <> 'trash'",
			(string) $ditl_dm_import,
			DITL_RESSOURCE_POST_TYPE
		)
	);

	if ( ! $ditl_dm_fiches ) {
		WP_CLI::warning( sprintf( 'Fiche d\'exemple %s introuvable.', $ditl_dm_import ) );
		continue;
	}

	foreach ( array_map( 'intval', $ditl_dm_fiches ) as $ditl_dm_fiche ) {
		$ditl_dm_lang   = ditl_ml_langue_post( $ditl_dm_fiche );
		// Lecture directe : sous WPML, wp_get_object_terms() filtre par la langue courante.
		$ditl_dm_actuel = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT tt.term_id FROM {$wpdb->term_relationships} tr
				 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'ditl_poste'
				 WHERE tr.object_id = %d",
				$ditl_dm_fiche
			)
		);
		$ditl_dm_ajout  = array();

		foreach ( $ditl_dm_codes as $ditl_dm_code ) {
			$ditl_dm_terme = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT t.term_id FROM {$wpdb->terms} t
					 JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = 'ditl_poste'
					 JOIN {$wpdb->termmeta} c ON c.term_id = t.term_id AND c.meta_key = '_ditl_code' AND c.meta_value = %s
					 ORDER BY t.term_id",
					$ditl_dm_code
				)
			);
			$ditl_dm_terme = $ditl_dm_terme ? (int) apply_filters( 'wpml_object_id', $ditl_dm_terme, 'ditl_poste', true, ditl_ml_code_extension( $ditl_dm_lang ) ) : 0;

			if ( ! $ditl_dm_terme ) {
				WP_CLI::warning( sprintf( 'Metier "%s" introuvable en %s.', $ditl_dm_code, $ditl_dm_lang ) );
				continue;
			}

			if ( ! in_array( $ditl_dm_terme, array_map( 'intval', (array) $ditl_dm_actuel ), true ) ) {
				$ditl_dm_ajout[] = $ditl_dm_terme;
			}
		}

		if ( $ditl_dm_ajout ) {
			++$ditl_dm_ecritures;
			WP_CLI::log( sprintf( '  %s fiche %d [%s] "%s" : +%d metier(s)', $ditl_dm_dry_run ? '[simulation]' : '[ecrit]', $ditl_dm_fiche, $ditl_dm_lang, get_the_title( $ditl_dm_fiche ), count( $ditl_dm_ajout ) ) );

			if ( ! $ditl_dm_dry_run ) {
				wp_set_object_terms( $ditl_dm_fiche, $ditl_dm_ajout, 'ditl_poste', true );
			}
		}
	}
}

if ( ! $ditl_dm_dry_run && $ditl_dm_ecritures > 0 ) {
	$ditl_dm_cache = WP_CONTENT_DIR . '/cache/all';

	if ( is_dir( $ditl_dm_cache ) && function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
}

WP_CLI::success( sprintf( '%d fiche(s) %s.', $ditl_dm_ecritures, $ditl_dm_dry_run ? 'a completer' : 'completee(s)' ) );
