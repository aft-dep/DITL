<?php
/**
 * Migration du gabarit "Resultats" : donnees Elementor -> metas sur mesure.
 *
 * Lit le JSON _elementor_data des pages passees en argument et remplit les
 * metas du gabarit (contrat decrit dans inc/metaboxes/resultats.php) :
 * - 1er widget image                  -> _ditl_hero_image_id (ID d'attachement, jamais l'URL)
 * - heading h1                        -> _ditl_hero_title
 * - 1er text-editor avant le premier h2 -> _ditl_intro_content (vides ignores) ; un
 *                                        2e text-editor avant tout h2 ouvre une section
 *                                        SANS titre (page PT 3114 : deux blocs de texte
 *                                        separes de 20px, sans aucun h2)
 * - chaque heading h2 (defaut)        -> nouvelle section {title, content}
 * - text-editors et headings h3       -> contenu de la section courante, dans l'ordre du
 *                                        document (les h3 serialises en <h3>texte</h3>)
 * - widget divider                    -> fin de la section courante (rien n'est stocke,
 *                                        le template regenere les separateurs)
 * - widget upk-banner (1er rencontre) -> _ditl_bandeau_image_id, _ditl_bandeau_texte,
 *                                        _ditl_bandeau_bouton_texte, _ditl_bandeau_bouton_url
 *                                        (URL interne stockee RELATIVE pour survivre aux
 *                                        changements d'environnement)
 * Les spacers et les text-editors vides sont ignores. Un text-editor pose dans un
 * container Elementor de type grille (section 2 des pages ES 3137 et DE 2591 :
 * deux blocs de texte sur deux rangees egales) est enveloppe dans un
 * <div class="ditl-res-cellule"> (point d'accroche : depuis l'harmonisation du
 * 26/11/2026 sur la page anglaise, le CSS ne reproduit plus ces rangees).
 * Sinon, sur les pages traduites (langue Polylang es, pt ou de), chaque
 * text-editor d'une section est enveloppe dans un
 * <div class="ditl-res-bloc"> (l'original espacait de 20px les blocs de
 * texte consecutifs ; enveloppe sans style depuis le 26/11/2026). La langue est lue
 * dans Polylang : ne pas rejouer le script sur ces pages apres la bascule
 * vers WPML (les blocs disparaitraient). Une couleur de
 * texte reglee sur le widget (text_color, couleur hexadecimale validee) est
 * reportee sur l'enveloppe (cellule ou bloc).
 * Les pages FR 3538 et EN 3171 n'ont ni grille ni second bloc d'intro, et
 * ne recoivent pas de blocs : resultat inchange pour elles.
 * Pose aussi _wp_page_template = page-templates/resultats.php.
 *
 * L'arbre Elementor est parcouru recursivement dans l'ordre du document :
 * selon la langue, les widgets vivent dans des conteneurs imbriques
 * differemment (FR a plat, EN tres imbrique).
 *
 * Les metas Elementor (_elementor_data, _elementor_edit_mode, ...) ne sont
 * PAS modifiees : elles restent en place comme sauvegarde dormante.
 *
 * Script idempotent, rejouable sans degat (local, preprod, prod).
 *
 * Usage :
 *   wp eval-file wp-content/themes/ditl/cli/migrate-resultats.php 3538 3171 dry-run
 *   wp eval-file wp-content/themes/ditl/cli/migrate-resultats.php 3538 3171
 *   wp eval-file wp-content/themes/ditl/cli/migrate-resultats.php 3137 3114 2591 dry-run
 *
 * Le mode simulation accepte "dry-run" ou "--dry-run" en argument. Tout
 * autre argument qui n'est pas un ID est REFUSE (arret, rien n'est ecrit).
 *
 * Compatibilite requise : PHP 7.4 (production actuelle) et PHP 8.x (cible).
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	// Usage : wp eval-file <script> <id> [<id>...] [dry-run] - voir le docblock.
	// En acces web direct, reponse muette pour ne rien reveler du fichier.
	http_response_code( 404 );
	exit( 1 );
}

// Bibliotheque commune des scripts CLI du theme.
require_once __DIR__ . '/commun.php';

if ( ! function_exists( 'ditl_migration_resultats_extraire' ) ) {
	/**
	 * Parcourt recursivement l'arbre Elementor et collecte les donnees du gabarit.
	 *
	 * @param array $elements Elements Elementor (containers et widgets).
	 * @param array $data     Donnees collectees (passees par reference).
	 * @param bool  $grille   True si les elements sont les enfants directs d'un
	 *                        container Elementor de type grille.
	 */
	function ditl_migration_resultats_extraire( $elements, &$data, $grille = false ) {
		foreach ( $elements as $element ) {
			if ( isset( $element['elType'] ) && 'widget' === $element['elType'] ) {
				$type     = isset( $element['widgetType'] ) ? $element['widgetType'] : '';
				$reglages = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();

				switch ( $type ) {
					case 'image':
						// Premiere image rencontree = banniere. On garde l'ID
						// d'attachement, jamais l'URL (les URLs pointent vers la prod).
						if ( 0 === $data['hero_image_id'] && isset( $reglages['image']['id'] ) ) {
							$data['hero_image_id'] = absint( $reglages['image']['id'] );
						}
						break;

					case 'heading':
						// Les titres Elementor peuvent contenir des entites HTML
						// (&nbsp;...) : on les decode pour stocker du texte brut.
						$titre = isset( $reglages['title'] ) ? (string) $reglages['title'] : '';
						$titre = sanitize_text_field( html_entity_decode( wp_strip_all_tags( $titre ), ENT_QUOTES, 'UTF-8' ) );
						// h2 est la valeur par defaut d'Elementor quand header_size est absent.
						$niveau = isset( $reglages['header_size'] ) && '' !== $reglages['header_size'] ? $reglages['header_size'] : 'h2';

						if ( 'h1' === $niveau && '' === $data['hero_title'] ) {
							$data['hero_title'] = $titre;
						} elseif ( 'h2' === $niveau ) {
							// Chaque h2 ouvre une nouvelle section.
							$data['sections'][]      = array(
								'title'   => $titre,
								'content' => '',
							);
							$data['section_ouverte'] = true;
						} elseif ( 'h3' === $niveau && $data['section_ouverte'] && ! empty( $data['sections'] ) ) {
							// Sous-titre serialise dans le HTML de la section,
							// a sa position dans le flux.
							$derniere = count( $data['sections'] ) - 1;

							if ( '' !== $data['sections'][ $derniere ]['content'] ) {
								$data['sections'][ $derniere ]['content'] .= "\n";
							}

							$data['sections'][ $derniere ]['content'] .= '<h3>' . esc_html( $titre ) . '</h3>';
						} elseif ( 'h3' === $niveau ) {
							// h3 hors section : signale plutot que perdu en silence.
							WP_CLI::warning( sprintf( 'Heading h3 ignore (hors section) : "%s"', $titre ) );
						}
						break;

					case 'text-editor':
						// Le HTML est conserve tel quel ; wp_kses_post est applique
						// a l'enregistrement par le sanitize_callback de la meta.
						$html = isset( $reglages['editor'] ) ? trim( (string) $reglages['editor'] ) : '';

						if ( '' === $html ) {
							break;
						}

						// Couleur de texte propre au widget, reportee sur l'enveloppe.
						$couleur = isset( $reglages['text_color'] ) && is_string( $reglages['text_color'] ) ? (string) sanitize_hex_color( $reglages['text_color'] ) : '';
						$style   = '' !== $couleur ? ' style="color: ' . $couleur . ';"' : '';

						if ( $grille ) {
							// Cellule d'une grille Elementor (rangees egales).
							$html = '<div class="ditl-res-cellule"' . $style . '>' . $html . '</div>';
						} elseif ( $data['blocs_separes'] && ! empty( $data['sections'] ) ) {
							// Page traduite : bloc de texte distinct (ecart de 20px).
							$html = '<div class="ditl-res-bloc"' . $style . '>' . $html . '</div>';
						}

						if ( empty( $data['sections'] ) && empty( $data['intro_parts'] ) ) {
							// Avant le premier h2 : texte d'introduction.
							$data['intro_parts'][] = $html;
						} elseif ( empty( $data['sections'] ) ) {
							// Second bloc avant tout h2 : section sans titre.
							$data['sections'][]      = array(
								'title'   => '',
								'content' => $html,
							);
							$data['section_ouverte'] = true;
						} elseif ( $data['section_ouverte'] ) {
							$derniere = count( $data['sections'] ) - 1;

							if ( '' !== $data['sections'][ $derniere ]['content'] ) {
								$data['sections'][ $derniere ]['content'] .= "\n";
							}

							$data['sections'][ $derniere ]['content'] .= $html;
						} else {
							// Texte apres un divider sans nouveau h2 : rien ne le
							// rattache, on previent plutot que de le perdre en silence.
							WP_CLI::warning( sprintf( 'Widget text-editor ignore (hors section) : "%s..."', mb_substr( wp_strip_all_tags( $html ), 0, 60 ) ) );
						}
						break;

					case 'divider':
						// Fin de la section courante : rien n'est stocke, le
						// template regenere les separateurs entre sections.
						$data['section_ouverte'] = false;
						break;

					case 'upk-banner':
						// Bandeau de mise en avant (present sur la page EN seulement).
						if ( 0 === $data['bandeau_image_id'] && '' === $data['bandeau_texte'] ) {
							if ( isset( $reglages['image']['id'] ) ) {
								$data['bandeau_image_id'] = absint( $reglages['image']['id'] );
							}

							$data['bandeau_texte']        = isset( $reglages['description_text'] ) ? trim( (string) $reglages['description_text'] ) : '';
							$data['bandeau_bouton_texte'] = isset( $reglages['readmore_text'] ) ? sanitize_text_field( (string) $reglages['readmore_text'] ) : '';

							$bandeau_url = isset( $reglages['readmore_link']['url'] ) ? trim( (string) $reglages['readmore_link']['url'] ) : '';

							if ( '' !== $bandeau_url ) {
								$bandeau_url = ditl_cli_url_relative( $bandeau_url );
							}

							$data['bandeau_bouton_url'] = $bandeau_url;
						}
						break;
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$enfants_grille = isset( $element['elType'], $element['settings']['container_type'] )
					&& 'container' === $element['elType'] && 'grid' === $element['settings']['container_type'];

				ditl_migration_resultats_extraire( $element['elements'], $data, $enfants_grille );
			}
		}
	}
}

// ---------------------------------------------------------------------------
// Lecture des arguments : IDs de pages + mode simulation eventuel.
// ---------------------------------------------------------------------------

$ditl_modes    = ditl_cli_lire_ids_et_dry_run( $args, 'de page', true );
$ditl_dry_run  = $ditl_modes['dry_run'];
$ditl_page_ids = $ditl_modes['ids'];

// ---------------------------------------------------------------------------
// Traitement page par page.
// ---------------------------------------------------------------------------

foreach ( $ditl_page_ids as $ditl_page_id ) {
	$ditl_elements = ditl_cli_charger_arbre_elementor( $ditl_page_id, 'page' );

	if ( null === $ditl_elements ) {
		continue;
	}

	// Langue Polylang de la page : seules les traductions ES/PT/DE recoivent
	// des blocs separes (FR, EN et page sans langue : comportement d'origine).
	$ditl_langue = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $ditl_page_id ) : '';

	if ( '' === $ditl_langue ) {
		WP_CLI::warning( sprintf( 'Page %d : langue Polylang introuvable (extension absente ou page sans langue), blocs de texte non separes.', $ditl_page_id ) );
	}

	$ditl_data = array(
		'hero_image_id'        => 0,
		'hero_title'           => '',
		'intro_parts'          => array(),
		'sections'             => array(),
		'section_ouverte'      => false,
		// Pages traduites (ni FR ni EN) : blocs de texte separes.
		'blocs_separes'        => in_array( $ditl_langue, array( 'es', 'pt', 'de' ), true ),
		'bandeau_image_id'     => 0,
		'bandeau_texte'        => '',
		'bandeau_bouton_texte' => '',
		'bandeau_bouton_url'   => '',
	);

	ditl_migration_resultats_extraire( $ditl_elements, $ditl_data );

	$ditl_intro_content = implode( "\n", $ditl_data['intro_parts'] );
	$ditl_sections_json = (string) wp_json_encode( $ditl_data['sections'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

	// Recapitulatif lisible des valeurs extraites.
	WP_CLI::log( sprintf( '  _ditl_hero_image_id        : %d', $ditl_data['hero_image_id'] ) );
	WP_CLI::log( sprintf( '  _ditl_hero_title           : %s', $ditl_data['hero_title'] ) );
	WP_CLI::log( sprintf( '  _ditl_intro_content        : %d caracteres', strlen( $ditl_intro_content ) ) );
	WP_CLI::log( sprintf( '  _ditl_sections             : %d section(s)', count( $ditl_data['sections'] ) ) );

	foreach ( $ditl_data['sections'] as $ditl_i => $ditl_section ) {
		WP_CLI::log( sprintf(
			'    %d. "%s" (%d caracteres de contenu)',
			$ditl_i + 1,
			$ditl_section['title'],
			strlen( $ditl_section['content'] )
		) );
	}

	WP_CLI::log( sprintf( '  _ditl_bandeau_image_id     : %d', $ditl_data['bandeau_image_id'] ) );
	WP_CLI::log( sprintf( '  _ditl_bandeau_texte        : %d caracteres', strlen( $ditl_data['bandeau_texte'] ) ) );
	WP_CLI::log( sprintf( '  _ditl_bandeau_bouton_texte : %s', $ditl_data['bandeau_bouton_texte'] ) );
	WP_CLI::log( sprintf( '  _ditl_bandeau_bouton_url   : %s', $ditl_data['bandeau_bouton_url'] ) );
	WP_CLI::log( sprintf( '  _wp_page_template          : %s', 'page-templates/resultats.php' ) );

	if ( $ditl_dry_run ) {
		WP_CLI::log( '  [dry-run] Rien n\'a ete ecrit pour cette page.' );
		continue;
	}

	// Ecriture des metas. update_post_meta est idempotent ; wp_slash compense
	// le wp_unslash applique en interne (le JSON contient des antislashs).
	// Les sanitize_callback declares via register_post_meta s'appliquent ici aussi.
	update_post_meta( $ditl_page_id, '_ditl_hero_image_id', $ditl_data['hero_image_id'] );
	update_post_meta( $ditl_page_id, '_ditl_hero_title', wp_slash( $ditl_data['hero_title'] ) );
	update_post_meta( $ditl_page_id, '_ditl_intro_content', wp_slash( $ditl_intro_content ) );
	update_post_meta( $ditl_page_id, '_ditl_sections', wp_slash( $ditl_sections_json ) );
	update_post_meta( $ditl_page_id, '_ditl_bandeau_image_id', $ditl_data['bandeau_image_id'] );
	update_post_meta( $ditl_page_id, '_ditl_bandeau_texte', wp_slash( $ditl_data['bandeau_texte'] ) );
	update_post_meta( $ditl_page_id, '_ditl_bandeau_bouton_texte', wp_slash( $ditl_data['bandeau_bouton_texte'] ) );
	update_post_meta( $ditl_page_id, '_ditl_bandeau_bouton_url', wp_slash( $ditl_data['bandeau_bouton_url'] ) );
	update_post_meta( $ditl_page_id, '_wp_page_template', 'page-templates/resultats.php' );

	WP_CLI::success( sprintf( 'Page %d migree.', $ditl_page_id ) );
}

WP_CLI::log( '' );
WP_CLI::log( $ditl_dry_run ? 'Simulation terminee.' : 'Migration terminee.' );
