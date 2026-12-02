<?php
/**
 * Met en place la page hub "Mesures d'adaptation et technologies de
 * compensation pour la formation et l'inclusion" sous Resultats (arborescence
 * validee par l'AFT le 02/12/2026), dans les 5 langues.
 *
 * 1. Les pages du livrable 2 (groupe de traduction de "deliverable-2",
 *    adresses conservees) passent sur le gabarit "Hub" : nouveau titre,
 *    introduction (deux premiers paragraphes de l'activite n°2 de la page
 *    Resultats, textes de l'AFT dans chaque langue) et 3 cartes :
 *    Reglementation, Parcours e-learning, Boite a outils (illustrations des
 *    vignettes "Livrables" de l'accueil). Une carte n'apparait que dans les
 *    langues ou sa page existe (voir inc/hub.php).
 * 2. Menus : sous Resultats, l'entree du livrable 2 prend le titre du hub et
 *    l'entree du livrable 3 (Parcours e-learning, desormais accessible par le
 *    hub) est retiree, dans tous les menus.
 * 3. Purge du cache de page s'il y a eu une ecriture.
 *
 * GARDE-FOU : hotes local (ditlproject.test) et preprod
 * (preprod.ditlproject.eu) seulement.
 *
 * Idempotent (rejeu = 0 ecriture). Usage :
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/configurer-hub-mesures.php dry-run
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/configurer-hub-mesures.php
 *
 * Compatibilite requise : PHP 7.4 (production actuelle) et PHP 8.x (cible).
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	http_response_code( 404 );
	exit( 1 );
}

$ditl_hm_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_hm_dry_run = in_array( 'dry-run', $ditl_hm_args, true );

if ( array_diff( $ditl_hm_args, array( 'dry-run' ) ) ) {
	WP_CLI::error( 'Argument inconnu : seul "dry-run" est accepte.' );
}

$ditl_hm_hote = (string) wp_parse_url( home_url(), PHP_URL_HOST );

if ( ! in_array( $ditl_hm_hote, array( 'ditlproject.test', 'preprod.ditlproject.eu' ), true ) ) {
	WP_CLI::error( sprintf( 'Hote "%s" non autorise (local et preprod seulement).', $ditl_hm_hote ) );
}

if ( ! defined( 'DITL_TPL_HUB' ) || ! function_exists( 'ditl_ml_traductions_post' ) ) {
	WP_CLI::error( 'Theme DiTL 0.46.0 ou plus requis (gabarit Hub).' );
}

if ( $ditl_hm_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

// Titres du hub (menu et page), par langue.
$ditl_hm_titres = array(
	'fr' => 'Mesures d’adaptation et technologies de compensation pour la formation et l’inclusion',
	'en' => 'Adaptation measures and compensation technologies for training and inclusion',
	'es' => 'Medidas de adaptación y tecnologías compensatorias para la formación y la inclusión',
	'pt' => 'Medidas de adaptação e tecnologias compensatórias para a formação e inclusão',
	'de' => 'Anpassungsmaßnahmen und Ausgleichstechnologien für Ausbildung und Inklusion',
);

// Introduction : deux premiers paragraphes de l'activite n°2 (page Resultats).
$ditl_hm_intros = array(
	'fr' => array(
		'Contrairement aux idées reçues, les métiers du transport et de la logistique sont ouverts aux personnes en situation de handicap et offrent pour ces publics des opportunités de carrière souvent méconnues. Les avancées en matière technologique permettent en particulier d’élargir le champ des possibles. Des solutions existent mais sont souvent encore mal connues des organismes de formation ou des entreprises.',
		'Dans ce contexte, cette activité a pour but d’informer et d’outiller les organismes de formation et les entreprises sur les innovations existantes et les bonnes pratiques de chaque pays pour favoriser la formation et l’emploi des personnes en situation de handicap.',
	),
	'en' => array(
		'Contrary to popular belief, Transport and Logistics professions are accessible to people with disabilities and offer career opportunities that are often overlooked. Advances in technology, in particular, have expanded these opportunities. However, existing solutions remain poorly known among training providers and employers.',
		'In this context, this work package aims to inform and equip training providers and businesses with knowledge about existing innovations and good practices in partner countries that can facilitate the training and employment of people with disabilities.',
	),
	'es' => array(
		'En contra de la creencia popular, las profesiones del transporte y la logística están abiertas a las personas con discapacidad y les ofrecen oportunidades profesionales que a menudo pasan desapercibidas. En particular, los avances tecnológicos están ampliando el campo de posibilidades. Existen soluciones, pero a menudo siguen siendo poco conocidas por los organismos de formación o las empresas.',
		'En este contexto, el objetivo de esta actividad es informar y equipar a los organismos de formación y a las empresas sobre las innovaciones y buenas prácticas existentes en cada país para promover la formación y el empleo de las personas con discapacidad.',
	),
	'pt' => array(
		'Ao contrário da crença popular, as profissões de transporte e logística estão abertas a pessoas com deficiência e oferecem-lhes oportunidades de carreira que muitas vezes passam despercebidas. Em particular, os avanços tecnológicos estão expandindo o campo de possibilidades. As soluções existem, mas muitas vezes continuam a ser pouco conhecidas pelos organismos de formação ou pelas empresas.',
		'Neste contexto, o objetivo desta atividade é informar e equipar organismos de formação e empresas sobre inovações e boas práticas em cada país para promover a formação e o emprego de pessoas com deficiência.',
	),
	'de' => array(
		'Entgegen der landläufigen Meinung stehen die Transport- und Logistikberufe Menschen mit Behinderung offen und bieten ihnen Karrierechancen, die oft unbemerkt bleiben. Insbesondere der technologische Fortschritt erweitert das Feld der Möglichkeiten. Es gibt Lösungen, aber sie sind den Ausbildungseinrichtungen oder Unternehmen oft wenig bekannt.',
		'In diesem Zusammenhang besteht das Ziel dieser Aktivität darin, Ausbildungseinrichtungen und Unternehmen über Innovationen und bewährte Verfahren in jedem Land zu informieren und auszustatten, um die Ausbildung und Beschäftigung von Menschen mit Behinderungen zu fördern.',
	),
);

// Textes des cartes, par langue (titres : ceux des pages cibles).
$ditl_hm_textes = array(
	'reglementation' => array(
		'fr' => 'Le cadre national de l’inclusion dans chacun des 5 pays partenaires : orientation, évaluation du handicap, soutien à la formation professionnelle et ressources clés.',
		'en' => 'The national inclusion framework in each of the 5 partner countries: guidance, disability assessment, vocational training support and key resources.',
		'es' => 'El marco nacional de inclusión en cada uno de los 5 países socios: orientación, evaluación de la discapacidad, apoyo a la formación profesional y recursos clave.',
		'pt' => 'O quadro nacional de inclusão em cada um dos 5 países parceiros: orientação, avaliação da deficiência, apoio à formação profissional e recursos essenciais.',
		'de' => 'Der nationale Rahmen für Inklusion in jedem der 5 Partnerländer: Orientierung, Feststellung der Behinderung, Unterstützung der beruflichen Bildung und wichtige Ressourcen.',
	),
	'elearning'      => array(
		'fr' => 'Un parcours de formation en ligne pour les professionnels de la formation en transport et logistique, afin d’améliorer la prise en charge des personnes en situation de handicap.',
		'en' => 'An online training pathway for Transport and Logistics training professionals, to strengthen their capacity to support people with disabilities.',
		'es' => 'Un curso de formación en línea para los profesionales de la formación en transporte y logística, para mejorar la atención a las personas con discapacidad.',
		'pt' => 'Um percurso de formação online para os profissionais de formação em transportes e logística, para melhorar o acompanhamento das pessoas com deficiência.',
		'de' => 'Ein Online-Lernpfad für Ausbildungsfachkräfte in Transport und Logistik, um die Begleitung von Menschen mit Behinderungen zu verbessern.',
	),
	'boite'          => array(
		'fr' => 'Quelques questions sur le métier, la tâche et la difficulté rencontrée pour découvrir des adaptations possibles à mettre en œuvre.',
		'en' => 'A few questions about the job, the task and the difficulty encountered to discover possible adaptations to put in place.',
		'es' => 'Algunas preguntas sobre el oficio, la tarea y la dificultad encontrada para descubrir posibles adaptaciones que se pueden poner en marcha.',
		'pt' => 'Algumas perguntas sobre a profissão, a tarefa e a dificuldade encontrada para descobrir adaptações possíveis a implementar.',
		'de' => 'Einige Fragen zum Beruf, zur Tätigkeit und zur aufgetretenen Schwierigkeit, um mögliche Anpassungen zu entdecken.',
	),
);

global $wpdb;

/**
 * Page publiee par son slug (toutes langues, sans filtre de langue).
 *
 * @param string $slug Slug de la page.
 * @return int ID de la page, 0 si introuvable.
 */
function ditl_hm_page( $slug ) {
	global $wpdb;

	return (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_name = %s ORDER BY ID LIMIT 1", $slug ) );
}

$ditl_hm_l2    = ditl_hm_page( 'deliverable-2' );
$ditl_hm_l3    = ditl_hm_page( 'deliverable-3' );
$ditl_hm_regl  = ditl_hm_page( 'reglementation' );
$ditl_hm_boite = ditl_hm_page( 'toolbox' );

foreach ( array( 'deliverable-2' => $ditl_hm_l2, 'deliverable-3' => $ditl_hm_l3, 'reglementation' => $ditl_hm_regl, 'toolbox' => $ditl_hm_boite ) as $ditl_hm_slug => $ditl_hm_id ) {
	if ( 0 === $ditl_hm_id ) {
		WP_CLI::error( sprintf( 'Page "%s" introuvable.', $ditl_hm_slug ) );
	}
}

// Illustrations : celles des vignettes "Livrables" de l'accueil anglais
// (ordre : livrable 1, boite a outils, e-learning, sensibilisation).
$ditl_hm_accueil   = (int) get_option( 'page_on_front' );
$ditl_hm_vignettes = $ditl_hm_accueil ? ditl_get_meta_json( $ditl_hm_accueil, '_ditl_accueil_livrables' ) : array();
$ditl_hm_items     = isset( $ditl_hm_vignettes['items'] ) && is_array( $ditl_hm_vignettes['items'] ) ? array_values( $ditl_hm_vignettes['items'] ) : array();
$ditl_hm_image     = function ( $rang ) use ( $ditl_hm_items ) {
	$id = isset( $ditl_hm_items[ $rang ]['image_id'] ) ? absint( $ditl_hm_items[ $rang ]['image_id'] ) : 0;

	return $id && 'attachment' === get_post_type( $id ) ? $id : 0;
};

$ditl_hm_cartes_modele = array(
	array(
		'cle'      => 'reglementation',
		'page_id'  => $ditl_hm_regl,
		'image_id' => $ditl_hm_image( 0 ),
	),
	array(
		'cle'      => 'elearning',
		'page_id'  => $ditl_hm_l3,
		'image_id' => $ditl_hm_image( 2 ),
	),
	array(
		'cle'      => 'boite',
		'page_id'  => $ditl_hm_boite,
		'image_id' => $ditl_hm_image( 1 ),
	),
);

foreach ( $ditl_hm_cartes_modele as $ditl_hm_carte ) {
	if ( 0 === $ditl_hm_carte['image_id'] ) {
		WP_CLI::warning( sprintf( 'Illustration introuvable pour la carte "%s" (vignettes de l\'accueil) : carte sans image.', $ditl_hm_carte['cle'] ) );
	}
}

$ditl_hm_ecritures = 0;
$ditl_hm_pages_l2  = ditl_ml_traductions_post( $ditl_hm_l2 );
$ditl_hm_pages_l3  = ditl_ml_traductions_post( $ditl_hm_l3 );

// 1. Pages du livrable 2 -> hub.
foreach ( $ditl_hm_pages_l2 as $ditl_hm_lang => $ditl_hm_page_id ) {
	if ( ! isset( $ditl_hm_titres[ $ditl_hm_lang ] ) ) {
		WP_CLI::warning( sprintf( 'Page %d : langue "%s" non prevue, ignoree.', $ditl_hm_page_id, $ditl_hm_lang ) );
		continue;
	}

	$ditl_hm_post    = get_post( $ditl_hm_page_id );
	$ditl_hm_contenu = '<p>' . implode( "</p>\n<p>", $ditl_hm_intros[ $ditl_hm_lang ] ) . '</p>';
	$ditl_hm_cartes  = array();

	foreach ( $ditl_hm_cartes_modele as $ditl_hm_carte ) {
		$ditl_hm_cartes[] = array(
			'page_id'  => $ditl_hm_carte['page_id'],
			'image_id' => $ditl_hm_carte['image_id'],
			'titre'    => '',
			'texte'    => $ditl_hm_textes[ $ditl_hm_carte['cle'] ][ $ditl_hm_lang ],
		);
	}

	$ditl_hm_json    = (string) wp_json_encode( $ditl_hm_cartes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	$ditl_hm_changes = array();

	if ( DITL_TPL_HUB !== get_page_template_slug( $ditl_hm_page_id ) ) {
		$ditl_hm_changes[] = 'gabarit';
	}
	if ( $ditl_hm_post->post_title !== $ditl_hm_titres[ $ditl_hm_lang ] ) {
		$ditl_hm_changes[] = 'titre';
	}
	if ( $ditl_hm_post->post_content !== $ditl_hm_contenu ) {
		$ditl_hm_changes[] = 'introduction';
	}
	if ( (string) get_post_meta( $ditl_hm_page_id, '_ditl_hub_cartes', true ) !== $ditl_hm_json ) {
		$ditl_hm_changes[] = 'cartes';
	}

	WP_CLI::log( sprintf( '[%s] page %d (/%s/) : %s', $ditl_hm_lang, $ditl_hm_page_id, $ditl_hm_post->post_name, array() === $ditl_hm_changes ? 'inchangee' : implode( ', ', $ditl_hm_changes ) ) );

	if ( array() === $ditl_hm_changes || $ditl_hm_dry_run ) {
		$ditl_hm_ecritures += count( $ditl_hm_changes );
		continue;
	}

	if ( in_array( 'titre', $ditl_hm_changes, true ) || in_array( 'introduction', $ditl_hm_changes, true ) ) {
		$ditl_hm_maj = wp_update_post(
			wp_slash(
				array(
					'ID'           => $ditl_hm_page_id,
					'post_title'   => $ditl_hm_titres[ $ditl_hm_lang ],
					'post_content' => $ditl_hm_contenu,
				)
			),
			true
		);

		if ( is_wp_error( $ditl_hm_maj ) ) {
			WP_CLI::error( sprintf( 'Page %d : %s', $ditl_hm_page_id, $ditl_hm_maj->get_error_message() ) );
		}
	}

	update_post_meta( $ditl_hm_page_id, '_wp_page_template', DITL_TPL_HUB );
	update_post_meta( $ditl_hm_page_id, '_ditl_hub_cartes', wp_slash( $ditl_hm_json ) );
	$ditl_hm_ecritures += count( $ditl_hm_changes );
}

// 2. Menus : entree du livrable 2 renommee, entree du livrable 3 retiree.
$ditl_hm_items_menu = $wpdb->get_results(
	"SELECT p.ID, p.post_title, oid.meta_value AS objet
	FROM {$wpdb->posts} p
	JOIN {$wpdb->postmeta} ot ON ot.post_id = p.ID AND ot.meta_key = '_menu_item_object' AND ot.meta_value = 'page'
	JOIN {$wpdb->postmeta} oid ON oid.post_id = p.ID AND oid.meta_key = '_menu_item_object_id'
	WHERE p.post_type = 'nav_menu_item' AND p.post_status = 'publish'"
);

$ditl_hm_l2_langue = array_flip( array_map( 'intval', $ditl_hm_pages_l2 ) );
$ditl_hm_l3_ids    = array_map( 'intval', $ditl_hm_pages_l3 );

foreach ( $ditl_hm_items_menu as $ditl_hm_item ) {
	$ditl_hm_objet = (int) $ditl_hm_item->objet;
	// Nom du menu lu en base (les termes sont filtres par la langue courante sous WPML).
	$ditl_hm_menu = (string) $wpdb->get_var( $wpdb->prepare( "SELECT t.name FROM {$wpdb->term_relationships} r JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = r.term_taxonomy_id AND tt.taxonomy = 'nav_menu' JOIN {$wpdb->terms} t ON t.term_id = tt.term_id WHERE r.object_id = %d LIMIT 1", (int) $ditl_hm_item->ID ) );

	if ( isset( $ditl_hm_l2_langue[ $ditl_hm_objet ] ) ) {
		$ditl_hm_titre = $ditl_hm_titres[ $ditl_hm_l2_langue[ $ditl_hm_objet ] ] ?? '';

		if ( '' === $ditl_hm_titre || $ditl_hm_item->post_title === $ditl_hm_titre ) {
			continue;
		}

		WP_CLI::log( sprintf( 'Menu "%s" : entree %d renommee (%s).', $ditl_hm_menu, $ditl_hm_item->ID, $ditl_hm_titre ) );
		++$ditl_hm_ecritures;

		if ( ! $ditl_hm_dry_run ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'         => (int) $ditl_hm_item->ID,
						'post_title' => $ditl_hm_titre,
					)
				)
			);
		}
	} elseif ( in_array( $ditl_hm_objet, $ditl_hm_l3_ids, true ) ) {
		WP_CLI::log( sprintf( 'Menu "%s" : entree %d (%s, page %d) retiree.', $ditl_hm_menu, $ditl_hm_item->ID, '' !== $ditl_hm_item->post_title ? $ditl_hm_item->post_title : get_the_title( $ditl_hm_objet ), $ditl_hm_objet ) );
		++$ditl_hm_ecritures;

		if ( ! $ditl_hm_dry_run ) {
			wp_delete_post( (int) $ditl_hm_item->ID, true );
		}
	}
}

// 3. Cache de page.
if ( ! $ditl_hm_dry_run && $ditl_hm_ecritures > 0 && is_dir( WP_CONTENT_DIR . '/cache/all' ) && function_exists( 'wpfc_clear_all_cache' ) ) {
	wpfc_clear_all_cache( true );
}

WP_CLI::success( sprintf( '%d ecriture(s) %s.', $ditl_hm_ecritures, $ditl_hm_dry_run ? 'prevue(s)' : 'faite(s)' ) );
