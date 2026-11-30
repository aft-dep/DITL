<?php
/**
 * Passage de la boite a outils sur le referentiel definitif de l'AFT
 * (fichier du 27/11/2026, 5 langues) : retrait des termes de demonstration.
 *
 * A jouer APRES l'import du referentiel (referentiels-5-langues.csv, par
 * l'ecran "Boite a outils > Importer" ou cli/importer-fiches.php), qui cree
 * les nouveaux termes mais ne supprime jamais un terme absent du fichier.
 *
 * 1. Fiches : toute fiche (tous statuts, toutes langues) marquee sur un terme
 *    de demonstration est rattachee au terme equivalent du referentiel, dans
 *    sa langue (decision d'Aurélien du 30/11/2026 : les 10 fiches de demo
 *    restent en ligne jusqu'a l'import des vraies fiches) :
 *    - taches de demo -> taches du referentiel (code "famille-tache") ;
 *    - lecture -> comprehension, organisation_taches -> planification,
 *      petite_taille retire (la fiche garde ses autres empechements) ;
 *    - env_1..env_4 -> vehicule, aire_logistique, bureau,
 *      organisme_formation (env_5..env_8 : aucun equivalent, retires).
 * 2. Termes de demonstration supprimes dans toutes les langues (enfants
 *    avant parents), seulement s'ils ne sont plus utilises par aucune fiche.
 *
 * Rejouable : un second passage ne trouve plus rien a faire.
 *
 * Usage :
 *   wp eval-file wp-content/themes/ditl/cli/referentiel-aft-2026-11.php dry-run
 *   wp eval-file wp-content/themes/ditl/cli/referentiel-aft-2026-11.php
 * Puis purger le cache de page (wp fastest-cache clear all, ou l'admin).
 *
 * Pas de mode annuler : chaque ecriture est journalisee ; retour = sauvegarde
 * de la base prise avant le passage.
 *
 * Compatibilite requise : PHP 8.3 et plus.
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	// Usage : wp eval-file <script> [dry-run] - voir le docblock.
	// En acces web direct, reponse muette pour ne rien reveler du fichier.
	http_response_code( 404 );
	exit( 1 );
}

// Bibliotheque commune des scripts CLI du theme.
require_once __DIR__ . '/commun.php';

if ( ! function_exists( 'ditl_boite_terme_par_code' ) || ! function_exists( 'ditl_ml_langue_post' ) ) {
	WP_CLI::error( 'Modele de la boite a outils introuvable : theme DiTL actif ?' );
}

$ditl_modes = ditl_cli_lire_modes( $args );

if ( $ditl_modes['annuler'] ) {
	WP_CLI::error( 'Ce script n\'a pas de mode annuler : argument refuse.' );
}

$ditl_dry_run = $ditl_modes['dry_run'];

if ( $ditl_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

// Termes de demonstration => codes de remplacement (liste vide = retire sans remplacement).
$ditl_remplacements = array(
	'ditl_metier'        => array(
		'accessing_seating_position' => array( 'conducteur_pl-acces_poste_conduite' ),
		'driving_in_warehouse'       => array( 'operateur_logistique-conduire_entrepot' ),
		'armored_truck_driver'       => array(),
		'car_driver'                 => array(),
		'emergency_service_driver'   => array(),
		'home_moving_driver'         => array(),
		'light_goods_vehicle_driver' => array(),
		'minibus_driver'             => array(),
	),
	'ditl_aptitude'      => array(
		'lecture'             => array( 'comprehension' ),
		'organisation_taches' => array( 'planification' ),
		'petite_taille'       => array(),
	),
	'ditl_environnement' => array(
		'env_1' => array( 'vehicule' ),
		'env_2' => array( 'aire_logistique' ),
		'env_3' => array( 'bureau' ),
		'env_4' => array( 'organisme_formation' ),
		'env_5' => array(),
		'env_6' => array(),
		'env_7' => array(),
		'env_8' => array(),
	),
);

$ditl_langues = ditl_ml_langues();

// Garde-fou : le referentiel definitif doit etre importe dans toutes les langues.
foreach ( $ditl_remplacements as $ditl_taxonomie => $ditl_liste ) {
	foreach ( $ditl_liste as $ditl_cibles ) {
		foreach ( $ditl_cibles as $ditl_cible ) {
			foreach ( $ditl_langues as $ditl_lang ) {
				if ( ! ditl_boite_terme_par_code( $ditl_taxonomie, $ditl_cible, $ditl_lang ) instanceof WP_Term ) {
					WP_CLI::error( sprintf( 'Terme %1$s « %2$s » absent en langue %3$s : importer d\'abord le referentiel du 27/11/2026.', $ditl_taxonomie, $ditl_cible, $ditl_lang ) );
				}
			}
		}
	}
}

/**
 * Termes de demonstration d'une taxonomie, toutes langues, indexes par
 * term_id => code.
 *
 * @param string $taxonomie Taxonomie.
 * @param array  $codes     Codes de demonstration.
 * @param array  $langues   Langues du site.
 * @return array Tableau [term_id => code].
 */
function ditl_referentiel_termes_demo( $taxonomie, $codes, $langues ) {
	$termes = array();

	foreach ( $codes as $code ) {
		foreach ( $langues as $lang ) {
			$terme = ditl_boite_terme_par_code( $taxonomie, $code, $lang );

			if ( $terme instanceof WP_Term ) {
				$termes[ (int) $terme->term_id ] = $code;
			}
		}
	}

	return $termes;
}

$ditl_compteurs = array(
	'fiches' => 0,
	'termes' => 0,
	'gardes' => 0,
);

WP_CLI::log( '' );
WP_CLI::log( '--- 1. Fiches marquees sur un terme de demonstration ---' );

// Sous WPML, get_terms, wp_get_object_terms et get_posts ne voient que la
// langue courante : toutes les langues le temps du script ("lang" => '' pour
// Polylang).
ditl_ml_toutes_langues(
	static function () use ( $ditl_remplacements, $ditl_langues, $ditl_dry_run, &$ditl_compteurs ) {
		foreach ( $ditl_remplacements as $ditl_taxonomie => $ditl_liste ) {
			$ditl_demo = ditl_referentiel_termes_demo( $ditl_taxonomie, array_keys( $ditl_liste ), $ditl_langues );

			if ( array() === $ditl_demo ) {
				continue;
			}

			$ditl_fiches = get_posts(
				array(
					'post_type'        => DITL_RESSOURCE_POST_TYPE,
					'post_status'      => array( 'any', 'trash' ),
					'numberposts'      => -1,
					'fields'           => 'ids',
					'suppress_filters' => true,
					'lang'             => '',
					'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- script ponctuel.
						array(
							'taxonomy'         => $ditl_taxonomie,
							'field'            => 'term_id',
							'terms'            => array_keys( $ditl_demo ),
							'include_children' => false,
						),
					),
				)
			);

			foreach ( $ditl_fiches as $ditl_fiche ) {
				$ditl_lang     = (string) ditl_ml_langue_post( $ditl_fiche );
				$ditl_actuels  = wp_get_object_terms( $ditl_fiche, $ditl_taxonomie, array( 'fields' => 'ids' ) );
				$ditl_actuels  = is_wp_error( $ditl_actuels ) ? array() : array_map( 'intval', $ditl_actuels );
				$ditl_nouveaux = array();
				$ditl_avant    = array();
				$ditl_apres    = array();

				foreach ( $ditl_actuels as $ditl_term_id ) {
					$ditl_avant[] = ditl_boite_code_terme( $ditl_term_id );

					// Terme hors demonstration : garde tel quel.
					if ( ! isset( $ditl_demo[ $ditl_term_id ] ) ) {
						$ditl_nouveaux[] = $ditl_term_id;
						continue;
					}

					foreach ( $ditl_liste[ $ditl_demo[ $ditl_term_id ] ] as $ditl_cible ) {
						$ditl_terme = ditl_boite_terme_par_code( $ditl_taxonomie, $ditl_cible, $ditl_lang );

						if ( ! $ditl_terme instanceof WP_Term ) {
							WP_CLI::error( sprintf( 'Fiche %1$d : terme %2$s « %3$s » absent en langue %4$s.', $ditl_fiche, $ditl_taxonomie, $ditl_cible, $ditl_lang ) );
						}

						$ditl_nouveaux[] = (int) $ditl_terme->term_id;
					}
				}

				$ditl_nouveaux = array_values( array_unique( $ditl_nouveaux ) );

				foreach ( $ditl_nouveaux as $ditl_term_id ) {
					$ditl_apres[] = ditl_boite_code_terme( $ditl_term_id );
				}

				WP_CLI::log( sprintf( '  %1$s fiche %2$d [%3$s] « %4$s » %5$s : %6$s -> %7$s', $ditl_dry_run ? '[simulation]' : '[ecrit]', $ditl_fiche, $ditl_lang, get_the_title( $ditl_fiche ), $ditl_taxonomie, implode( ',', $ditl_avant ), array() === $ditl_apres ? '(aucun)' : implode( ',', $ditl_apres ) ) );

				if ( ! $ditl_dry_run ) {
					$ditl_resultat = wp_set_object_terms( $ditl_fiche, $ditl_nouveaux, $ditl_taxonomie, false );

					if ( is_wp_error( $ditl_resultat ) ) {
						WP_CLI::error( sprintf( 'Fiche %1$d : %2$s', $ditl_fiche, $ditl_resultat->get_error_message() ) );
					}
				}

				++$ditl_compteurs['fiches'];
			}
		}
	}
);

WP_CLI::log( '' );
WP_CLI::log( '--- 2. Termes de demonstration supprimes (toutes langues) ---' );

ditl_ml_toutes_langues(
	static function () use ( $ditl_remplacements, $ditl_langues, $ditl_dry_run, &$ditl_compteurs ) {
		// Termes supprimes (ou dont la suppression est simulee) par ce passage.
		$ditl_supprimes = array();

		foreach ( $ditl_remplacements as $ditl_taxonomie => $ditl_liste ) {
			$ditl_demo = ditl_referentiel_termes_demo( $ditl_taxonomie, array_keys( $ditl_liste ), $ditl_langues );

			// Enfants avant parents.
			uksort(
				$ditl_demo,
				static function ( $a, $b ) {
					// Terme brut : sous WPML, get_term() renverrait sa traduction.
					$ta = ditl_ml_terme_brut( (int) $a );
					$tb = ditl_ml_terme_brut( (int) $b );
					$pa = $ta instanceof WP_Term ? (int) $ta->parent : 0;
					$pb = $tb instanceof WP_Term ? (int) $tb->parent : 0;
					return ( 0 === $pa ? 1 : 0 ) <=> ( 0 === $pb ? 1 : 0 );
				}
			);

			foreach ( $ditl_demo as $ditl_term_id => $ditl_code ) {
				// Deja supprime (ex. traduction supprimee avec l'original par WPML).
				if ( ! ditl_ml_terme_brut( $ditl_term_id ) instanceof WP_Term ) {
					continue;
				}

				$ditl_utilisations = get_posts(
					array(
						'post_type'        => 'any',
						'post_status'      => array( 'any', 'trash' ),
						'numberposts'      => 1,
						'fields'           => 'ids',
						'suppress_filters' => true,
						'lang'             => '',
						'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- script ponctuel.
							array(
								'taxonomy'         => $ditl_taxonomie,
								'field'            => 'term_id',
								'terms'            => array( $ditl_term_id ),
								'include_children' => false,
							),
						),
					)
				);

				// En simulation, les fiches de l'etape 1 portent encore le terme.
				if ( array() !== $ditl_utilisations && ! $ditl_dry_run ) {
					WP_CLI::warning( sprintf( 'Terme %1$s « %2$s » (%3$d) encore utilise (fiche %4$d) : garde.', $ditl_taxonomie, $ditl_code, $ditl_term_id, $ditl_utilisations[0] ) );
					++$ditl_compteurs['gardes'];
					continue;
				}

				// Un terme qui garde des enfants n'est jamais supprime : WordPress
				// remonterait ses enfants a la racine (nouvelles familles a l'etape 1).
				$ditl_enfants = get_terms(
					array(
						'taxonomy'   => $ditl_taxonomie,
						'parent'     => $ditl_term_id,
						'hide_empty' => false,
						'fields'     => 'ids',
						'lang'       => '',
					)
				);
				$ditl_enfants = is_wp_error( $ditl_enfants ) ? array() : array_diff( array_map( 'intval', $ditl_enfants ), $ditl_supprimes );

				if ( array() !== $ditl_enfants ) {
					WP_CLI::warning( sprintf( 'Terme %1$s « %2$s » (%3$d) : %4$d enfant(s) hors demonstration ou garde(s) : garde.', $ditl_taxonomie, $ditl_code, $ditl_term_id, count( $ditl_enfants ) ) );
					++$ditl_compteurs['gardes'];
					continue;
				}

				WP_CLI::log( sprintf( '  %1$s %2$s « %3$s » [%4$s] (%5$d)', $ditl_dry_run ? '[simulation]' : '[supprime]', $ditl_taxonomie, $ditl_code, (string) ditl_ml_langue_terme( $ditl_term_id ), $ditl_term_id ) );

				if ( ! $ditl_dry_run ) {
					$ditl_resultat = wp_delete_term( $ditl_term_id, $ditl_taxonomie );

					if ( true !== $ditl_resultat ) {
						WP_CLI::error( sprintf( 'Suppression du terme %d impossible.', $ditl_term_id ) );
					}
				}

				$ditl_supprimes[] = (int) $ditl_term_id;
				++$ditl_compteurs['termes'];
			}
		}
	}
);

WP_CLI::log( '' );
WP_CLI::success( sprintf( '%1$s : %2$d marquage(s) de fiche remplace(s), %3$d terme(s) de demonstration supprime(s), %4$d garde(s).', $ditl_dry_run ? 'Simulation terminee' : 'Termine', $ditl_compteurs['fiches'], $ditl_compteurs['termes'], $ditl_compteurs['gardes'] ) );
