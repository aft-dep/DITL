<?php
/**
 * Import des contenus definitifs de la Reglementation (5 pays x 5 langues).
 *
 * Source : textes fournis par l'AFT le 01/12/2026 (carte Trello "Phase 6 -
 * Reglementation", 25 documents Word), convertis en sections
 * {titre, contenu} dans cli/donnees/reglementation-2026-12-01.json : une
 * question numerotee du document = une section (question depliable) ; les
 * sous-parties a, b, c et les intertitres deviennent des sous-titres (h4) ;
 * liens, listes, gras et italique conserves. Le titre de chaque document
 * ("Vers l'inclusion : cadre national et ressources cles en ...") n'est pas
 * repris (le nom du pays est celui de l'onglet).
 *
 * Le script :
 * 1. cree ou met a jour une fiche pays par pays et par langue (type
 *    ditl_reglementation, publiee), nom du pays dans la langue, ordre des
 *    onglets France, Irlande, Espagne, Allemagne, Portugal (liste du client
 *    du 10/11/2026), sections du fichier ;
 * 2. affecte la langue de chaque fiche et relie les 5 langues d'un pays ;
 * 3. reprend le drapeau de demonstration du pays s'il existe (France,
 *    Irlande, Espagne ; drapeaux definitifs a fournir), aucun sinon ;
 * 4. supprime les fiches pays du jeu de demonstration
 *    (cli/demo-reglementation.php, meta _ditl_demo_reglementation "pays-*"
 *    portant leur propre ID), Italie comprise ; la page Reglementation du jeu
 *    de demonstration, devenue la vraie page francaise, est conservee ;
 * 5. purge le cache de page s'il y a eu une ecriture.
 * Chaque fiche creee porte la meta _ditl_regl_import = "<pays>-<langue>"
 * (cle de rejeu). Une fiche retouchee dans l'administration depuis l'import
 * est mise a jour quand meme si le fichier change (le fichier fait foi tant
 * que l'AFT n'a pas relu) : relancer avec "garder" pour ne toucher qu'aux
 * fiches manquantes.
 *
 * GARDE-FOU : hotes autorises seulement (local ditlproject.test et preprod
 * preprod.ditlproject.eu) ; arret sur tout autre hote, production comprise.
 *
 * Idempotent : un rejeu n'ecrit rien si tout est conforme.
 * Usage (console preprod, puis verifier /fr/reglementation/) :
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/importer-reglementation.php dry-run
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/importer-reglementation.php
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$ditl_ri_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_ri_dry_run = in_array( 'dry-run', $ditl_ri_args, true );
$ditl_ri_garder  = in_array( 'garder', $ditl_ri_args, true );

if ( array_diff( $ditl_ri_args, array( 'dry-run', 'garder' ) ) ) {
	WP_CLI::error( 'Argument inconnu : "dry-run" et "garder" seulement.' );
}

$ditl_ri_hote = (string) wp_parse_url( home_url(), PHP_URL_HOST );

if ( ! in_array( $ditl_ri_hote, array( 'ditlproject.test', 'preprod.ditlproject.eu' ), true ) ) {
	WP_CLI::error( sprintf( 'Hote "%s" non autorise (local et preprod seulement).', $ditl_ri_hote ) );
}

if ( ! post_type_exists( DITL_REGL_POST_TYPE ) || ! function_exists( 'ditl_ml_definir_langue_post' ) ) {
	WP_CLI::error( 'Type Reglementation ou adaptateur multilingue introuvable : theme DiTL actif ?' );
}

$ditl_ri_fichier = __DIR__ . '/donnees/reglementation-2026-12-01.json';
$ditl_ri_donnees = json_decode( (string) file_get_contents( $ditl_ri_fichier ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local du theme.

if ( ! is_array( $ditl_ri_donnees ) ) {
	WP_CLI::error( 'Fichier de donnees illisible : ' . $ditl_ri_fichier );
}

// Pays : ordre des onglets, nom dans chaque langue, cle du drapeau de demonstration.
$ditl_ri_pays = array(
	'france'    => array( 1, array( 'fr' => 'France', 'en' => 'France', 'es' => 'Francia', 'pt' => 'França', 'de' => 'Frankreich' ) ),
	'irlande'   => array( 2, array( 'fr' => 'Irlande', 'en' => 'Ireland', 'es' => 'Irlanda', 'pt' => 'Irlanda', 'de' => 'Irland' ) ),
	'espagne'   => array( 3, array( 'fr' => 'Espagne', 'en' => 'Spain', 'es' => 'España', 'pt' => 'Espanha', 'de' => 'Spanien' ) ),
	'allemagne' => array( 4, array( 'fr' => 'Allemagne', 'en' => 'Germany', 'es' => 'Alemania', 'pt' => 'Alemanha', 'de' => 'Deutschland' ) ),
	'portugal'  => array( 5, array( 'fr' => 'Portugal', 'en' => 'Portugal', 'es' => 'Portugal', 'pt' => 'Portugal', 'de' => 'Portugal' ) ),
);

if ( $ditl_ri_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

global $wpdb;
$ditl_ri_ecritures = 0;
$ditl_ri_log       = static function ( $message ) use ( $ditl_ri_dry_run, &$ditl_ri_ecritures ) {
	++$ditl_ri_ecritures;
	WP_CLI::log( ( $ditl_ri_dry_run ? '  [simulation] ' : '  [ecrit] ' ) . $message );
};

// Retrouve une publication par meta marqueur (premiere trouvee).
$ditl_ri_par_marqueur = static function ( $cle, $valeur, $type ) use ( $wpdb ) {
	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = %s
			 WHERE p.post_type = %s AND p.post_status <> 'trash' ORDER BY p.ID LIMIT 1",
			$cle,
			$valeur,
			$type
		)
	);
};

foreach ( $ditl_ri_pays as $ditl_ri_cle => $ditl_ri_def ) {
	list( $ditl_ri_ordre, $ditl_ri_noms ) = $ditl_ri_def;

	WP_CLI::log( sprintf( '--- %s ---', $ditl_ri_noms['fr'] ) );

	$ditl_ri_drapeau = $ditl_ri_par_marqueur( '_ditl_demo_reglementation', 'drapeau-' . $ditl_ri_cle, 'attachment' );
	$ditl_ri_groupe  = array();

	foreach ( $ditl_ri_noms as $ditl_ri_lang => $ditl_ri_nom ) {
		if ( empty( $ditl_ri_donnees[ $ditl_ri_cle ][ $ditl_ri_lang ]['sections'] ) ) {
			WP_CLI::warning( sprintf( '%s [%s] : aucune section dans le fichier, ignore.', $ditl_ri_cle, $ditl_ri_lang ) );
			continue;
		}

		$ditl_ri_sections = array();

		foreach ( $ditl_ri_donnees[ $ditl_ri_cle ][ $ditl_ri_lang ]['sections'] as $ditl_ri_section ) {
			$ditl_ri_sections[] = ditl_reglementation_sanitize_section(
				array(
					'titre'    => (string) $ditl_ri_section['titre'],
					'image_id' => 0,
					'contenu'  => (string) $ditl_ri_section['contenu'],
				)
			);
		}

		$ditl_ri_json   = (string) wp_json_encode( $ditl_ri_sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$ditl_ri_marque = $ditl_ri_cle . '-' . $ditl_ri_lang;
		$ditl_ri_id     = $ditl_ri_par_marqueur( '_ditl_regl_import', $ditl_ri_marque, DITL_REGL_POST_TYPE );

		if ( ! $ditl_ri_id ) {
			$ditl_ri_log( sprintf( '%s [%s] "%s" : creee (%d questions)', $ditl_ri_cle, $ditl_ri_lang, $ditl_ri_nom, count( $ditl_ri_sections ) ) );

			if ( ! $ditl_ri_dry_run ) {
				$ditl_ri_id = wp_insert_post(
					array(
						'post_type'   => DITL_REGL_POST_TYPE,
						'post_status' => 'publish',
						'post_title'  => wp_slash( $ditl_ri_nom ),
						'menu_order'  => $ditl_ri_ordre,
					),
					true
				);

				if ( is_wp_error( $ditl_ri_id ) ) {
					WP_CLI::error( $ditl_ri_id->get_error_message() );
				}

				ditl_ml_definir_langue_post( $ditl_ri_id, $ditl_ri_lang );
				update_post_meta( $ditl_ri_id, '_ditl_regl_import', $ditl_ri_marque );
				update_post_meta( $ditl_ri_id, '_ditl_regl_sections', wp_slash( $ditl_ri_json ) );
				update_post_meta( $ditl_ri_id, '_ditl_regl_drapeau_id', $ditl_ri_drapeau );
			}
		} else {
			$ditl_ri_post = get_post( $ditl_ri_id );

			if ( ! $ditl_ri_garder ) {
				if ( $ditl_ri_post->post_title !== $ditl_ri_nom || (int) $ditl_ri_post->menu_order !== $ditl_ri_ordre || 'publish' !== $ditl_ri_post->post_status ) {
					$ditl_ri_log( sprintf( '%s [%s] : titre, ordre ou statut', $ditl_ri_cle, $ditl_ri_lang ) );

					if ( ! $ditl_ri_dry_run ) {
						wp_update_post( array( 'ID' => $ditl_ri_id, 'post_title' => wp_slash( $ditl_ri_nom ), 'menu_order' => $ditl_ri_ordre, 'post_status' => 'publish' ) );
					}
				}

				if ( (string) get_post_meta( $ditl_ri_id, '_ditl_regl_sections', true ) !== $ditl_ri_json ) {
					$ditl_ri_log( sprintf( '%s [%s] : questions et reponses', $ditl_ri_cle, $ditl_ri_lang ) );

					if ( ! $ditl_ri_dry_run ) {
						update_post_meta( $ditl_ri_id, '_ditl_regl_sections', wp_slash( $ditl_ri_json ) );
					}
				}

				if ( (int) get_post_meta( $ditl_ri_id, '_ditl_regl_drapeau_id', true ) !== $ditl_ri_drapeau && $ditl_ri_drapeau > 0 ) {
					$ditl_ri_log( sprintf( '%s [%s] : drapeau', $ditl_ri_cle, $ditl_ri_lang ) );

					if ( ! $ditl_ri_dry_run ) {
						update_post_meta( $ditl_ri_id, '_ditl_regl_drapeau_id', $ditl_ri_drapeau );
					}
				}
			}

			if ( ditl_ml_langue_post( $ditl_ri_id ) !== $ditl_ri_lang ) {
				$ditl_ri_log( sprintf( '%s [%s] : langue', $ditl_ri_cle, $ditl_ri_lang ) );

				if ( ! $ditl_ri_dry_run ) {
					ditl_ml_definir_langue_post( $ditl_ri_id, $ditl_ri_lang );
				}
			}
		}

		if ( $ditl_ri_id ) {
			$ditl_ri_groupe[ $ditl_ri_lang ] = (int) $ditl_ri_id;
		}
	}

	// Liaison des traductions du pays.
	if ( count( $ditl_ri_groupe ) > 1 ) {
		$ditl_ri_actuel = ditl_ml_traductions_post( reset( $ditl_ri_groupe ) );
		ksort( $ditl_ri_actuel );
		$ditl_ri_voulu = $ditl_ri_groupe;
		ksort( $ditl_ri_voulu );

		if ( $ditl_ri_actuel !== $ditl_ri_voulu ) {
			$ditl_ri_log( sprintf( '%s : liaison des %d langues', $ditl_ri_cle, count( $ditl_ri_voulu ) ) );

			if ( ! $ditl_ri_dry_run ) {
				ditl_ml_lier_traductions_posts( $ditl_ri_voulu );
			}
		}
	}
}

// Fiches pays du jeu de demonstration (portant leur propre ID, donc pas une copie).
WP_CLI::log( '--- Fiches pays de demonstration ---' );

$ditl_ri_demo = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT p.ID FROM {$wpdb->posts} p
		 JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ditl_demo_reglementation' AND m.meta_value LIKE %s
		 JOIN {$wpdb->postmeta} i ON i.post_id = p.ID AND i.meta_key = '_ditl_demo_reglementation_id' AND i.meta_value = p.ID
		 WHERE p.post_type = %s",
		$wpdb->esc_like( 'pays-' ) . '%',
		DITL_REGL_POST_TYPE
	)
);

foreach ( array_map( 'intval', $ditl_ri_demo ) as $ditl_ri_id ) {
	$ditl_ri_log( sprintf( 'fiche de demonstration "%s" (%d) supprimee', get_the_title( $ditl_ri_id ), $ditl_ri_id ) );

	if ( ! $ditl_ri_dry_run ) {
		wp_delete_post( $ditl_ri_id, true );
	}
}

if ( ! $ditl_ri_dry_run && $ditl_ri_ecritures > 0 && function_exists( 'ditl_reglementation_purger_cache' ) ) {
	ditl_reglementation_purger_cache();
}

WP_CLI::success( sprintf( '%d ecriture(s) %s.', $ditl_ri_ecritures, $ditl_ri_dry_run ? 'prevue(s)' : 'faite(s)' ) );
