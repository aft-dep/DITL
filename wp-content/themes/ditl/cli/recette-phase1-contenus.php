<?php
/**
 * Corrections de contenu issues de la recette de la phase 1 (26/11/2026).
 *
 * Retour du client sur la carte "Phase 1 - Revoir certains points" :
 * harmonisation de toutes les langues sur le rendu de la page anglaise
 * (la mise en page est dans le theme 0.39.0 ; ce script aligne les
 * reglages de contenu qui la completent) et corrections validees.
 *
 * Harmonisation sur la page de la langue par defaut (anglais), gabarit
 * par gabarit, pour toutes ses traductions :
 * - Accueil : bloc Partenaires en carrousel ou en grille, avec les memes
 *   logos (versions rondes du carrousel), comme la page de reference (meta
 *   _ditl_accueil_partenaires, cles "carrousel" et "logo_ids" ; titre,
 *   texte et bouton restent propres a chaque langue) ;
 * - Resultats : en-tete transparent comme la page de reference (meta
 *   theme-transparent-header-meta d'Astra) ;
 * - Contact : meme image de banniere que la page de reference
 *   (_ditl_hero_image_id) ;
 * - Livrable : titres de section debarrasses des <span style="..."> colles
 *   depuis un traitement de texte (police et taille en ligne qui grossissent
 *   les titres 3 et 4 de la page francaise).
 *
 * Retraits faits par le client en FR et EN, appliques aux autres langues
 * (decision d'Aurélien du 27/11/2026) :
 * - Accueil : bouton de la banniere retire ; paragraphe du bloc Partenaires
 *   retire, son texte devenant celui du bouton (comme en FR et EN) ;
 * - Livrable : carte interactive retiree (map_id a 0, alternative textuelle
 *   gardee), comme en FR et EN ;
 * - Projet : galerie retiree (_ditl_carousel_ids alignee sur la page de
 *   reference, liste vide), comme en FR et EN.
 * Liens des boutons Presentation et Partenaires des accueils : page Projet
 * et page Partenaires de la meme langue, sans redirection (en ES/PT/DE ils
 * menaient a la page Projet anglaise et a la page Partenaires francaise).
 *
 * Corrections validees par le client :
 * - 16 : bloc <style> parasite (copie d'un outil externe, sans effet)
 *   retire des articles qui le portent (premiere newsletter FR/ES/PT/DE),
 *   par ecriture directe de post_content : ni revision, ni date de
 *   modification changee ;
 * - 21 : doublon "ditl-project-2" depublie (passe en brouillon) ;
 * - 23 : avertissement de la Commission europeenne du pied de page (widget
 *   bloc commun aux 5 langues) : le lien mailto devient un lien vers la
 *   page Contact de la langue par defaut, que le theme traduit a
 *   l'affichage (inc/pied-de-page.php) ; lang="en" sur ce lien (texte
 *   anglais affiche dans toutes les langues, RGAA 8.7) ;
 * - 25 : textes alternatifs des logos EPALE et LinkedIn du pied de page
 *   (et rel invalide du lien LinkedIn remplace par "noopener") ; widgets
 *   vides du pied de page retires (deplaces dans les widgets inactifs,
 *   recuperables), la rangee haute du pied de page passant en alignement
 *   vertical centre (les widgets vides decalaient les logos EPALE et
 *   LinkedIn vers le bas, a hauteur du logo DiTL) ; icone Twitter / X sans
 *   adresse du pied de page desactivee ; passage anglais du texte de presentation des accueils
 *   balise en lang="en".
 *
 * Chaque etape lit l'etat reel et n'ecrit que si la valeur differe :
 * script idempotent, rejouable sans degat (local, preprod, prod).
 * BASE DE REFERENCE = PREPROD : jouer en console preprod (le client y
 * edite les contenus), apres le deploiement du theme 0.39.0.
 *
 * Usage :
 *   wp eval-file wp-content/themes/ditl/cli/recette-phase1-contenus.php dry-run
 *   wp eval-file wp-content/themes/ditl/cli/recette-phase1-contenus.php
 * Puis purger le cache de page (wp fastest-cache clear all, ou l'admin).
 *
 * Pas de mode annuler : chaque ecriture est journalisee (valeur avant ->
 * apres) pour un retour manuel ; les widgets retires sont dans
 * Apparence > Widgets > Widgets inactifs.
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

if ( ! function_exists( 'ditl_ml_langue_defaut' ) || ! function_exists( 'ditl_ml_langue_post' ) ) {
	WP_CLI::error( 'Adaptateur multilingue du theme introuvable (inc/boite/multilingue.php) : theme DiTL actif ?' );
}

$ditl_modes = ditl_cli_lire_modes( $args );

if ( $ditl_modes['annuler'] ) {
	WP_CLI::error( 'Ce script n\'a pas de mode annuler : argument refuse.' );
}

$ditl_dry_run = $ditl_modes['dry_run'];

if ( $ditl_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

// wp eval-file execute le script dans la portee d'une methode : l'etat
// partage avec les fonctions ci-dessous passe donc explicitement par
// $GLOBALS (un "global" seul ne verrait pas ces variables).
$GLOBALS['ditl_recette_dry_run']    = $ditl_dry_run;
$GLOBALS['ditl_recette_ecritures']  = 0;
$GLOBALS['ditl_recette_lang_defaut'] = ditl_ml_langue_defaut();
$ditl_json                           = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

/**
 * Journalise une ecriture (ou sa simulation) et compte les ecritures.
 *
 * @param string $message Description "avant -> apres".
 * @return bool True si l'ecriture doit avoir lieu (hors simulation).
 */
function ditl_recette_ecrire( $message ) {
	++$GLOBALS['ditl_recette_ecritures'];
	WP_CLI::log( ( $GLOBALS['ditl_recette_dry_run'] ? '  [simulation] ' : '  [ecrit] ' ) . $message );

	return ! $GLOBALS['ditl_recette_dry_run'];
}

/**
 * Pages publiees d'un gabarit, reparties en page de reference (langue par
 * defaut) et autres langues.
 *
 * @param string $gabarit Fichier du gabarit (page-templates/xxx.php).
 * @return array{0:int,1:int[]} ID de la reference (0 si absente) et IDs des autres pages.
 */
function ditl_recette_pages( $gabarit ) {
	$lang_defaut = (string) $GLOBALS['ditl_recette_lang_defaut'];

	$ids = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'numberposts'      => -1,
			'fields'           => 'ids',
			'meta_key'         => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $gabarit, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'suppress_filters' => true,
			'lang'             => '',
		)
	);

	$reference = 0;
	$autres    = array();

	foreach ( $ids as $id ) {
		$lang = ditl_ml_langue_post( $id );

		if ( '' === $lang ) {
			continue; // Page sans langue (doublon) : ignoree.
		}

		if ( $lang === $lang_defaut && 0 === $reference ) {
			$reference = (int) $id;
		} else {
			$autres[] = (int) $id;
		}
	}

	if ( 0 === $reference ) {
		WP_CLI::warning( sprintf( 'Gabarit %s : aucune page de reference en langue "%s", etape ignoree.', $gabarit, $lang_defaut ) );
	}

	return array( $reference, $autres );
}

/**
 * Libelle court d'une page pour le journal.
 *
 * @param int $id ID de la page.
 * @return string "ID (langue)".
 */
function ditl_recette_libelle( $id ) {
	return sprintf( '%d (%s)', $id, ditl_ml_langue_post( $id ) );
}

// ---------------------------------------------------------------------------
// 1. Accueil : carrousel des partenaires comme la page de reference.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Accueil : bloc Partenaires ---' );
list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( 'page-templates/accueil.php' );

if ( $ditl_ref ) {
	$ditl_ref_part  = ditl_get_meta_json( $ditl_ref, '_ditl_accueil_partenaires' );
	$ditl_carrousel = ! empty( $ditl_ref_part['carrousel'] );
	$ditl_logos     = isset( $ditl_ref_part['logo_ids'] ) && is_array( $ditl_ref_part['logo_ids'] ) ? array_values( array_map( 'absint', $ditl_ref_part['logo_ids'] ) ) : array();

	foreach ( $ditl_autres as $ditl_id ) {
		$ditl_part     = ditl_get_meta_json( $ditl_id, '_ditl_accueil_partenaires' );
		$ditl_logos_id = isset( $ditl_part['logo_ids'] ) && is_array( $ditl_part['logo_ids'] ) ? array_values( array_map( 'absint', $ditl_part['logo_ids'] ) ) : array();
		$ditl_changes  = array();

		if ( array() === $ditl_part ) {
			continue;
		}

		if ( ! empty( $ditl_part['carrousel'] ) !== $ditl_carrousel ) {
			$ditl_part['carrousel'] = $ditl_carrousel;
			$ditl_changes[]         = $ditl_carrousel ? 'carrousel active' : 'carrousel desactive';
		}

		if ( array() !== $ditl_logos && $ditl_logos_id !== $ditl_logos ) {
			$ditl_part['logo_ids'] = $ditl_logos;
			$ditl_changes[]        = sprintf( 'logos %s -> %s', implode( ',', $ditl_logos_id ), implode( ',', $ditl_logos ) );
		}

		if ( array() === $ditl_changes ) {
			continue;
		}

		if ( ditl_recette_ecrire( sprintf( 'accueil %s : %s', ditl_recette_libelle( $ditl_id ), implode( ' ; ', $ditl_changes ) ) ) ) {
			update_post_meta( $ditl_id, '_ditl_accueil_partenaires', wp_slash( (string) wp_json_encode( $ditl_part, $ditl_json ) ) );
		}
	}
}

// ---------------------------------------------------------------------------
// 2. Resultats : en-tete transparent comme la page de reference.
// 3. Contact : image de banniere de la page de reference.
// ---------------------------------------------------------------------------

$ditl_alignements = array(
	'page-templates/resultats.php' => 'theme-transparent-header-meta',
	'page-templates/contact.php'   => '_ditl_hero_image_id',
	// Galerie du gabarit Projet : retiree par le client en FR et EN.
	'page-templates/projet-ditl.php' => '_ditl_carousel_ids',
);

foreach ( $ditl_alignements as $ditl_gabarit => $ditl_meta ) {
	WP_CLI::log( '' );
	WP_CLI::log( sprintf( '--- %s : %s ---', $ditl_gabarit, $ditl_meta ) );
	list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( $ditl_gabarit );

	if ( ! $ditl_ref ) {
		continue;
	}

	$ditl_valeur_ref = (string) get_post_meta( $ditl_ref, $ditl_meta, true );

	if ( '' === $ditl_valeur_ref ) {
		WP_CLI::warning( sprintf( 'Page de reference %d : %s vide, etape ignoree.', $ditl_ref, $ditl_meta ) );
		continue;
	}

	foreach ( $ditl_autres as $ditl_id ) {
		$ditl_valeur = (string) get_post_meta( $ditl_id, $ditl_meta, true );

		if ( $ditl_valeur === $ditl_valeur_ref ) {
			continue;
		}

		if ( ditl_recette_ecrire( sprintf( '%s %s : "%s" -> "%s"', $ditl_meta, ditl_recette_libelle( $ditl_id ), $ditl_valeur, $ditl_valeur_ref ) ) ) {
			update_post_meta( $ditl_id, $ditl_meta, $ditl_valeur_ref );
		}
	}
}

// ---------------------------------------------------------------------------
// 4. Livrable : titres de section sans <span style="...">.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Livrable : styles en ligne des titres de section ---' );
list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( 'page-templates/livrable.php' );

foreach ( array_filter( array_merge( array( $ditl_ref ), $ditl_autres ) ) as $ditl_id ) {
	$ditl_livrables = ditl_get_meta_json( $ditl_id, '_ditl_livrables' );
	$ditl_modifie   = false;

	foreach ( $ditl_livrables as $ditl_i => $ditl_livrable ) {
		if ( ! is_array( $ditl_livrable ) || ! isset( $ditl_livrable['titre'] ) ) {
			continue;
		}

		$ditl_avant = (string) $ditl_livrable['titre'];
		$ditl_apres = $ditl_avant;

		// Retire les <span style="..."> en gardant leur texte (boucle pour
		// les spans imbriques).
		do {
			$ditl_precedent = $ditl_apres;
			$ditl_apres     = (string) preg_replace( '#<span\b[^>]*\bstyle\s*=[^>]*>(.*?)</span>#is', '$1', $ditl_apres ); // Erreur (null) -> '' : ecarte plus bas.
		} while ( $ditl_apres !== $ditl_precedent );

		$ditl_apres = trim( $ditl_apres );

		if ( $ditl_apres === $ditl_avant || '' === $ditl_apres ) {
			continue;
		}

		$ditl_livrables[ $ditl_i ]['titre'] = $ditl_apres;
		$ditl_modifie                       = true;
		ditl_recette_ecrire( sprintf( 'livrable %s, section %d : titre "%s" -> "%s"', ditl_recette_libelle( $ditl_id ), $ditl_i + 1, $ditl_avant, $ditl_apres ) );
	}

	if ( $ditl_modifie && ! $ditl_dry_run ) {
		update_post_meta( $ditl_id, '_ditl_livrables', wp_slash( (string) wp_json_encode( $ditl_livrables, $ditl_json ) ) );
	}
}

// ---------------------------------------------------------------------------
// 5. Accueil : passage anglais du texte de presentation (RGAA 8.7).
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Accueil : passage anglais de la presentation ---' );
list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( 'page-templates/accueil.php' );
$ditl_passage_en                = 'Disabled people inclusion and training in transport and logistics';

foreach ( $ditl_autres as $ditl_id ) {
	$ditl_pres  = ditl_get_meta_json( $ditl_id, '_ditl_accueil_presentation' );
	$ditl_texte = isset( $ditl_pres['texte'] ) ? (string) $ditl_pres['texte'] : '';

	if ( false === stripos( $ditl_texte, $ditl_passage_en ) || false !== stripos( $ditl_texte, 'lang="en"' ) ) {
		continue;
	}

	$ditl_balise = preg_replace( '#(' . preg_quote( $ditl_passage_en, '#' ) . ')#i', '<span lang="en">$1</span>', $ditl_texte, 1 );

	if ( ! is_string( $ditl_balise ) || '' === $ditl_balise ) {
		continue;
	}

	$ditl_pres['texte'] = $ditl_balise;

	if ( ditl_recette_ecrire( sprintf( 'accueil %s : passage anglais balise lang="en"', ditl_recette_libelle( $ditl_id ) ) ) ) {
		update_post_meta( $ditl_id, '_ditl_accueil_presentation', wp_slash( (string) wp_json_encode( $ditl_pres, $ditl_json ) ) );
	}
}

// ---------------------------------------------------------------------------
// 5 bis. Retraits faits par le client en FR et EN (27/11, decision
// d'Aurélien : les appliquer aux autres langues) et liens des boutons.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Accueil : boutons et paragraphe comme la page de reference ---' );
list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( 'page-templates/accueil.php' );

// Pages cibles des boutons, par langue. Liste explicite : la page de projet
// espagnole (3132) est classee en portugais dans Polylang (a reclasser avec
// WPML), une recherche par langue la manquerait.
$ditl_cibles = array(
	'projet'      => array(
		'en' => 3167,
		'fr' => 1924,
		'es' => 3132,
		'pt' => 3104,
		'de' => 2593,
	),
	'partenaires' => array(
		'en' => 3169,
		'fr' => 2420,
		'es' => 3135,
		'pt' => 3109,
		'de' => 2601,
	),
);
$ditl_gabarits_cibles = array(
	'projet'      => 'page-templates/projet-ditl.php',
	'partenaires' => 'page-templates/partenaires.php',
);

/**
 * URL relative de la page cible d'un bouton pour une langue, verifiee.
 *
 * @param array  $cibles   Table [nature][langue] => ID.
 * @param array  $gabarits Table [nature] => gabarit attendu.
 * @param string $nature   "projet" ou "partenaires".
 * @param string $langue   Code de langue.
 * @return string URL relative, ou chaine vide si la cible n'est pas sure.
 */
function ditl_recette_url_cible( $cibles, $gabarits, $nature, $langue ) {
	$id = isset( $cibles[ $nature ][ $langue ] ) ? (int) $cibles[ $nature ][ $langue ] : 0;

	if ( ! $id || 'publish' !== get_post_status( $id ) || $gabarits[ $nature ] !== get_post_meta( $id, '_wp_page_template', true ) ) {
		WP_CLI::warning( sprintf( 'Cible "%s" introuvable ou inattendue pour la langue %s (ID %d) : lien laisse tel quel.', $nature, $langue, $id ) );
		return '';
	}

	return wp_make_link_relative( (string) get_permalink( $id ) );
}

if ( $ditl_ref ) {
	$ditl_ref_hero = ditl_get_meta_json( $ditl_ref, '_ditl_accueil_hero' );
	$ditl_sans_bt  = '' === trim( (string) ( $ditl_ref_hero['bouton_texte'] ?? '' ) );

	foreach ( array_merge( array( $ditl_ref ), $ditl_autres ) as $ditl_id ) {
		$ditl_langue = ditl_ml_langue_post( $ditl_id );
		$ditl_hero   = ditl_get_meta_json( $ditl_id, '_ditl_accueil_hero' );
		$ditl_pres   = ditl_get_meta_json( $ditl_id, '_ditl_accueil_presentation' );
		$ditl_part   = ditl_get_meta_json( $ditl_id, '_ditl_accueil_partenaires' );
		$ditl_ecrire = array();

		// Bouton de la banniere : retire comme sur la page de reference.
		if ( $ditl_sans_bt && $ditl_id !== $ditl_ref && ( '' !== (string) ( $ditl_hero['bouton_texte'] ?? '' ) || '' !== (string) ( $ditl_hero['bouton_url'] ?? '' ) ) ) {
			ditl_recette_ecrire( sprintf( 'accueil %s : bouton de banniere "%s" retire', ditl_recette_libelle( $ditl_id ), (string) ( $ditl_hero['bouton_texte'] ?? '' ) ) );
			$ditl_hero['bouton_texte']        = '';
			$ditl_hero['bouton_url']          = '';
			$ditl_ecrire['_ditl_accueil_hero'] = $ditl_hero;
		}

		// Bloc Partenaires : le paragraphe devient le texte du bouton (ce que
		// le client a fait en FR et EN).
		$ditl_texte_part = trim( html_entity_decode( wp_strip_all_tags( (string) ( $ditl_part['texte'] ?? '' ) ), ENT_QUOTES, 'UTF-8' ) );

		if ( $ditl_id !== $ditl_ref && '' !== $ditl_texte_part ) {
			ditl_recette_ecrire( sprintf( 'accueil %s : paragraphe Partenaires retire, bouton "%s" -> "%s"', ditl_recette_libelle( $ditl_id ), (string) ( $ditl_part['bouton_texte'] ?? '' ), $ditl_texte_part ) );
			$ditl_part['bouton_texte']               = $ditl_texte_part;
			$ditl_part['texte']                      = '';
			$ditl_ecrire['_ditl_accueil_partenaires'] = $ditl_part;
		}

		// Liens des boutons : page de la meme langue, sans redirection.
		foreach ( array(
			'projet'      => '_ditl_accueil_presentation',
			'partenaires' => '_ditl_accueil_partenaires',
		) as $ditl_nature => $ditl_meta ) {
			$ditl_bloc = '_ditl_accueil_presentation' === $ditl_meta ? $ditl_pres : $ditl_part;

			if ( '' === trim( (string) ( $ditl_bloc['bouton_texte'] ?? '' ) ) ) {
				continue;
			}

			$ditl_url = ditl_recette_url_cible( $ditl_cibles, $ditl_gabarits_cibles, $ditl_nature, $ditl_langue );

			if ( '' === $ditl_url || (string) ( $ditl_bloc['bouton_url'] ?? '' ) === $ditl_url ) {
				continue;
			}

			ditl_recette_ecrire( sprintf( 'accueil %s : lien du bouton %s "%s" -> "%s"', ditl_recette_libelle( $ditl_id ), $ditl_nature, (string) ( $ditl_bloc['bouton_url'] ?? '' ), $ditl_url ) );
			$ditl_bloc['bouton_url'] = $ditl_url;

			if ( '_ditl_accueil_presentation' === $ditl_meta ) {
				$ditl_pres = $ditl_bloc;
			} else {
				$ditl_part = $ditl_bloc;
			}

			$ditl_ecrire[ $ditl_meta ] = $ditl_bloc;
		}

		if ( ! $GLOBALS['ditl_recette_dry_run'] ) {
			foreach ( $ditl_ecrire as $ditl_meta => $ditl_valeur ) {
				update_post_meta( $ditl_id, $ditl_meta, wp_slash( (string) wp_json_encode( $ditl_valeur, $ditl_json ) ) );
			}
		}
	}
}

WP_CLI::log( '' );
WP_CLI::log( '--- Livrable : carte interactive comme la page de reference ---' );
list( $ditl_ref, $ditl_autres ) = ditl_recette_pages( 'page-templates/livrable.php' );

if ( $ditl_ref ) {
	$ditl_ref_carte = ditl_get_meta_json( $ditl_ref, '_ditl_livrable_carte' );

	if ( 0 === (int) ( $ditl_ref_carte['map_id'] ?? 0 ) ) {
		foreach ( $ditl_autres as $ditl_id ) {
			$ditl_carte = ditl_get_meta_json( $ditl_id, '_ditl_livrable_carte' );

			if ( 0 === (int) ( $ditl_carte['map_id'] ?? 0 ) ) {
				continue;
			}

			// Comme en FR et EN : carte retiree, alternative textuelle gardee.
			if ( ditl_recette_ecrire( sprintf( 'livrable %s : carte %d retiree', ditl_recette_libelle( $ditl_id ), (int) $ditl_carte['map_id'] ) ) ) {
				$ditl_carte['map_id'] = 0;
				update_post_meta( $ditl_id, '_ditl_livrable_carte', wp_slash( (string) wp_json_encode( $ditl_carte, $ditl_json ) ) );
			}
		}
	}
}

// ---------------------------------------------------------------------------
// 6. Point 16 : bloc <style> parasite des articles.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Point 16 : bloc <style> parasite des articles ---' );
global $wpdb;
$ditl_articles = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	"SELECT ID, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_content LIKE '%<style%'"
);

foreach ( $ditl_articles as $ditl_article ) {
	// Seul le bloc identifie (couleur de lien #464feb et bordures de
	// tableau copiees d'un outil externe) est retire, rien d'autre.
	$ditl_apres = preg_replace( '~\s*<style\b[^>]*>(?:(?!</style>).)*#464feb(?:(?!</style>).)*</style>~is', '', $ditl_article->post_content );

	if ( null === $ditl_apres ) {
		WP_CLI::warning( sprintf( 'article %d : motif en erreur, article ignore.', (int) $ditl_article->ID ) );
		continue;
	}

	if ( $ditl_apres === $ditl_article->post_content ) {
		continue;
	}

	$ditl_retire = strlen( $ditl_article->post_content ) - strlen( $ditl_apres );

	// Garde-fou : seul un petit bloc de style doit partir, jamais le texte.
	if ( '' === trim( $ditl_apres ) || $ditl_retire > 1000 ) {
		WP_CLI::warning( sprintf( 'article %d : retrait anormal (%d octets), article ignore.', (int) $ditl_article->ID, $ditl_retire ) );
		continue;
	}

	if ( ditl_recette_ecrire( sprintf( 'article %s : bloc <style> retire (%d octets)', ditl_recette_libelle( (int) $ditl_article->ID ), $ditl_retire ) ) ) {
		$wpdb->update( $wpdb->posts, array( 'post_content' => $ditl_apres ), array( 'ID' => (int) $ditl_article->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( (int) $ditl_article->ID );
	}
}

// ---------------------------------------------------------------------------
// 7. Point 21 : doublon ditl-project-2 depublie.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Point 21 : doublon ditl-project-2 ---' );
$ditl_doublon = get_page_by_path( 'ditl-project-2', OBJECT, 'page' );

if ( $ditl_doublon && 'publish' === $ditl_doublon->post_status ) {
	if ( ditl_recette_ecrire( sprintf( 'page %d "%s" : publish -> draft', $ditl_doublon->ID, $ditl_doublon->post_name ) ) ) {
		wp_update_post(
			array(
				'ID'          => $ditl_doublon->ID,
				'post_status' => 'draft',
			)
		);
	}
}

// ---------------------------------------------------------------------------
// 8. Points 23 et 25 : widgets du pied de page.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
WP_CLI::log( '--- Points 23 et 25 : widgets du pied de page ---' );
$ditl_widgets    = get_option( 'widget_block', array() );
$ditl_zones      = get_option( 'sidebars_widgets', array() );
$ditl_widgets_ok = is_array( $ditl_widgets ) && is_array( $ditl_zones );
$ditl_w_modifies = false;
$ditl_z_modifies = false;

list( $ditl_ref_contact ) = ditl_recette_pages( 'page-templates/contact.php' );
$ditl_url_contact         = $ditl_ref_contact ? wp_make_link_relative( (string) get_permalink( $ditl_ref_contact ) ) : '';

// Remplacements cibles : motif exact -> remplacement (aucun effet au rejeu).
$ditl_remplacements = array(
	'lien mailto de l\'avertissement CE -> page Contact' => array(
		'#<a href="mailto:webmaster@aft-dev\.com">#',
		'' !== $ditl_url_contact ? '<a lang="en" href="' . esc_url( $ditl_url_contact ) . '">' : '',
	),
	'alt du logo EPALE'                                   => array(
		'#(<a href="https://epale\.ec\.europa\.eu/[^"]*"><img [^>]*?)alt=""#',
		'$1alt="EPALE"',
	),
	'alt du logo LinkedIn'                                => array(
		'#(<a href="https://www\.linkedin\.com/company/ditlproject/?"[^>]*><img [^>]*?)alt=""#',
		'$1alt="LinkedIn DiTL"',
	),
	'rel invalide du lien LinkedIn'                       => array(
		'#rel="https://www\.linkedin\.com/company/ditlproject/?"#',
		'rel="noopener"',
	),
);

if ( $ditl_widgets_ok ) {
	// Widgets places dans les zones du pied de page.
	$ditl_ids_pied = array();

	foreach ( $ditl_zones as $ditl_zone => $ditl_liste ) {
		if ( 0 === strpos( (string) $ditl_zone, 'footer-widget-' ) && is_array( $ditl_liste ) ) {
			foreach ( $ditl_liste as $ditl_widget_id ) {
				$ditl_ids_pied[ (string) $ditl_widget_id ] = (string) $ditl_zone;
			}
		}
	}

	foreach ( $ditl_ids_pied as $ditl_widget_id => $ditl_zone ) {
		if ( ! preg_match( '/^block-(\d+)$/', $ditl_widget_id, $ditl_m ) || ! isset( $ditl_widgets[ (int) $ditl_m[1] ]['content'] ) ) {
			continue;
		}

		$ditl_num     = (int) $ditl_m[1];
		$ditl_contenu = (string) $ditl_widgets[ $ditl_num ]['content'];

		// Widget vide (aucun texte, aucune image reelle) : retire de la zone.
		$ditl_texte = trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<!--.*?-->#s', '', $ditl_contenu ) ), ENT_QUOTES, 'UTF-8' ), " \t\n\r\0\x0B\xC2\xA0" );

		if ( '' === $ditl_texte && ! preg_match( '#<img\b[^>]*\bsrc="[^"]+"#i', $ditl_contenu ) ) {
			if ( ditl_recette_ecrire( sprintf( 'widget %s (%s) vide : deplace dans les widgets inactifs', $ditl_widget_id, $ditl_zone ) ) ) {
				$ditl_zones[ $ditl_zone ]           = array_values( array_diff( $ditl_zones[ $ditl_zone ], array( $ditl_widget_id ) ) );
				$ditl_zones['wp_inactive_widgets'] = array_merge( (array) ( $ditl_zones['wp_inactive_widgets'] ?? array() ), array( $ditl_widget_id ) );
				$ditl_z_modifies                    = true;
			}
			continue;
		}

		foreach ( $ditl_remplacements as $ditl_libelle => $ditl_regle ) {
			if ( '' === $ditl_regle[1] ) {
				continue;
			}

			$ditl_nouveau = preg_replace( $ditl_regle[0], $ditl_regle[1], $ditl_contenu, 1 );

			if ( is_string( $ditl_nouveau ) && '' !== $ditl_nouveau && $ditl_nouveau !== $ditl_contenu ) {
				ditl_recette_ecrire( sprintf( 'widget %s : %s', $ditl_widget_id, $ditl_libelle ) );
				$ditl_contenu    = $ditl_nouveau;
				$ditl_w_modifies = true;
			}
		}

		$ditl_widgets[ $ditl_num ]['content'] = $ditl_contenu;
	}

	if ( ! $ditl_dry_run && $ditl_w_modifies ) {
		update_option( 'widget_block', $ditl_widgets );
	}

	if ( ! $ditl_dry_run && $ditl_z_modifies ) {
		update_option( 'sidebars_widgets', $ditl_zones );
	}
} else {
	WP_CLI::warning( 'Options widget_block / sidebars_widgets illisibles : etape ignoree.' );
}

// Icone Twitter / X sans adresse de l'element "reseaux sociaux" du pied
// de page d'Astra : desactivee (lien vide vers la page courante).
$ditl_astra = get_option( 'astra-settings', array() );

if ( is_array( $ditl_astra ) && isset( $ditl_astra['footer-social-icons-1']['items'] ) && is_array( $ditl_astra['footer-social-icons-1']['items'] ) ) {
	$ditl_astra_modifie = false;

	foreach ( $ditl_astra['footer-social-icons-1']['items'] as $ditl_i => $ditl_item ) {
		if ( ! empty( $ditl_item['enabled'] ) && '' === trim( (string) ( $ditl_item['url'] ?? '' ) ) ) {
			ditl_recette_ecrire( sprintf( 'pied de page, icone "%s" sans adresse : desactivee', (string) ( $ditl_item['label'] ?? $ditl_item['id'] ?? $ditl_i ) ) );
			$ditl_astra['footer-social-icons-1']['items'][ $ditl_i ]['enabled'] = false;
			$ditl_astra_modifie = true;
		}
	}

	// Rangee haute du pied de page : contenu centre verticalement (voir le
	// docblock, compense le retrait des widgets vides).
	if ( 'center' !== ( $ditl_astra['hba-footer-vertical-alignment'] ?? '' ) ) {
		ditl_recette_ecrire( sprintf( 'pied de page, rangee haute : alignement vertical "%s" -> "center"', (string) ( $ditl_astra['hba-footer-vertical-alignment'] ?? '' ) ) );
		$ditl_astra['hba-footer-vertical-alignment'] = 'center';
		$ditl_astra_modifie                           = true;
	}

	if ( $ditl_astra_modifie && ! $ditl_dry_run ) {
		update_option( 'astra-settings', $ditl_astra );
	}
}

// ---------------------------------------------------------------------------
// Bilan.
// ---------------------------------------------------------------------------

WP_CLI::log( '' );
$ditl_ecritures = (int) $GLOBALS['ditl_recette_ecritures'];

if ( 0 === $ditl_ecritures ) {
	WP_CLI::success( 'Rien a faire : contenus deja a jour.' );
} elseif ( $ditl_dry_run ) {
	WP_CLI::success( sprintf( '%d ecriture(s) a faire (simulation, rien n\'a ete ecrit).', $ditl_ecritures ) );
} else {
	WP_CLI::success( sprintf( '%d ecriture(s) faite(s). Purger le cache de page.', $ditl_ecritures ) );
}
