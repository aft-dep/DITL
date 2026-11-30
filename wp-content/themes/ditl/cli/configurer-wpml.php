<?php
/**
 * Configuration reproductible de WPML (phase 2, migration Polylang -> WPML).
 *
 * Pose, sans passer par l'assistant graphique de WPML, les reglages qui
 * reproduisent le comportement de Polylang sur DiTL :
 * - 5 langues actives, dans l'ordre du selecteur actuel : fr, en, pt, es, de ;
 *   anglais = langue par defaut (a la racine, sans repertoire), les autres
 *   langues dans un repertoire (/fr/, /pt/, /es/, /de/) ;
 * - locales identiques a Polylang (fr_FR, en_GB, pt_PT, es_ES, de_DE),
 *   hreflang en code court (fr, en, pt, es, de), drapeaux "pays" de Polylang
 *   (gb pour l'anglais) ;
 * - aucune detection de la langue du navigateur, aucun cookie de langue sur
 *   le site public (filtrage AJAX par langue desactive) ;
 * - types et taxonomies traduits = ceux de Polylang (hors medias, voir plus
 *   bas), autres types non traduits ;
 * - synchronisations equivalentes a Polylang (date de publication NON
 *   synchronisee, voir plus bas) ; aucune meta _ditl_* n'est touchee ici
 *   (leur traitement releve du wpml-config.xml du theme) ;
 * - String Translation sans enregistrement automatique des chaines ;
 * - traduction manuelle dans l'editeur WordPress (pas de "tout traduire
 *   automatiquement") ;
 * - hreflang conserves dans le <head> (WPML SEO les retire a son premier
 *   passage quand le sitemap Yoast est actif) ;
 * - langue d'administration par defaut de WPML = francais. ATTENTION : WPML
 *   affiche l'admin dans la langue du PROFIL de chaque compte, sinon dans celle
 *   de la langue par defaut du site (anglais) ; ce reglage seul ne remet donc
 *   pas l'admin en francais (point a trancher, rapport du lot 1).
 *
 * CODE DU PORTUGAIS : WPML 5 refuse un code de langue "pt" (code reserve a son
 * catalogue, le portugais exige un pays). La langue est donc la langue
 * standard de WPML "pt-pt" (Portugal, locale pt_PT), dont le CODE D'URL
 * (colonne display_code) est pose a "pt" : les adresses restent /pt/...
 * Les API de WPML (wpml_active_languages, wpml_current_language, liaisons)
 * renvoient "pt-pt" : le theme doit normaliser ce code (lot 3, adaptateur
 * inc/boite/multilingue.php). Les autres codes sont identiques a Polylang.
 *
 * Ce que fait l'assistant de WPML et que ce script reproduit (memes appels
 * publics que l'assistant, classe WPML_Installation) : langue d'origine
 * (finish_step1 : tous les contenus et termes existants recoivent la langue
 * par defaut, en attendant les liaisons du lot 2), langues actives
 * (finish_step2), fin d'installation (finish_installation). Ce que fait
 * l'assistant et que ce script NE FAIT PAS, volontairement : selecteur de
 * langue ajoute en pied de page, traduction de l'adresse de connexion
 * (conflit avec WPS Hide Login), selecteur de langue de l'ecran de
 * connexion, envoi de statistiques a WPML, traduction des medias.
 * Avant les langues actives, les categories par defaut de chaque langue sont
 * declarees (termes "Non classe" existants) : sans cela WPML creerait 4
 * categories "Uncategorized" en double.
 *
 * MEDIAS : non traduits (une seule mediatheque pour toutes les langues),
 * recommandation de l'analyse de phase A (section 6.2). Polylang leur donnait
 * une langue ; aucun media n'etait relie a une traduction. Pour les rendre
 * traduisibles, passer $ditl_wpml_types['attachment'] a 1 (et installer la
 * gestion des medias de WPML) : choix a confirmer par Aurelien.
 *
 * DATE DE PUBLICATION : non synchronisee ($ditl_wpml_reglages
 * 'sync_post_date' => 0). Polylang recopiait la date de l'original a chaque
 * enregistrement d'une traduction (effet subi, pas voulu). Remettre 1 pour
 * le comportement strictement identique.
 *
 * MODELE DE PAGE (_wp_page_template) : synchronise ('sync_page_template'
 * => 1). Toutes les traductions ont deja le gabarit de leur original
 * (verifie en phase A, table 2.2) : la synchronisation ne recopie donc rien
 * de different, et une traduction creee plus tard naitra avec le bon
 * gabarit. Sous Polylang, la garde ditl_gabarits_bloquer_sync_template
 * protegeait les pages pas encore migrees (il n'y en a plus).
 *
 * Script idempotent, rejouable sans degat : un rejeu sans changement
 * n'ecrit rien (compteur d'ecritures en fin de rapport).
 *
 * ============================ RUNBOOK PREPROD / PROD ============================
 * Prerequis : sauvegarde de la base (wp db export, hors racine web) ; code
 * du theme deploye ; les 3 extensions WPML presentes (sitepress-multilingual-
 * cms, wpml-string-translation, wp-seo-multilingual), INACTIVES.
 * 1. Jamais Polylang et WPML actifs ensemble (erreur fatale) :
 *      wp plugin deactivate polylang
 *      wp plugin activate sitepress-multilingual-cms
 *      wp plugin activate wpml-string-translation
 *      wp plugin activate wp-seo-multilingual
 * 2. Simulation :   wp eval-file wp-content/themes/ditl/cli/configurer-wpml.php dry-run
 *    (sur une installation neuve, la simulation annonce l'assistant puis
 *    les reglages ; elle n'ecrit rien)
 * 3. Application :  wp eval-file wp-content/themes/ditl/cli/configurer-wpml.php
 * 4. Ouvrir une fois l'admin (WPML > Tableau de bord) : WPML et String
 *    Translation y terminent leurs mises a niveau, dont une qui, sur une
 *    installation neuve, REACTIVE l'enregistrement automatique des chaines.
 *    Le script le signale par un avertissement tant que ce n'est pas fait.
 * 5. Rejeu :        wp eval-file wp-content/themes/ditl/cli/configurer-wpml.php
 *    -> remet ces reglages (1re fois apres l'etape 4), puis "0 ecriture".
 * 6. Puis le script de migration des liaisons (lot 2, cli/migrer-wpml.php),
 *    wp rewrite flush, purge du cache (WP Fastest Cache, Varnish).
 * 7. Enregistrement du site (cle de site WPML, compte wpml.org) : dans
 *    l'admin, Extensions > Ajouter > onglet "Commercial", ou WPML >
 *    Tableau de bord ; une cle par environnement (local et preprod = sites
 *    de developpement, prod au moment de la bascule). Non scriptable ici :
 *    la cle est un secret, jamais dans le depot.
 * Retour arriere (avant le lot 2) : desactiver les 3 extensions WPML,
 * reactiver Polylang (aucun contenu n'a ete modifie, hors la table
 * wp_icl_translations et les options de WPML). Retour complet : wp db import
 * de la sauvegarde puis suppression des tables wp_icl_* (absentes de la
 * sauvegarde, donc non remplacees par l'import).
 * ===============================================================================
 *
 * Usage :
 *   wp eval-file wp-content/themes/ditl/cli/configurer-wpml.php dry-run
 *   wp eval-file wp-content/themes/ditl/cli/configurer-wpml.php
 *
 * Le mode simulation accepte "dry-run" ou "--dry-run". Pas de mode annuler
 * (voir "Retour arriere" ci-dessus).
 *
 * Compatibilite requise : PHP 7.4 et PHP 8.x (plancher de la prod : 8.3).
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

// ---------------------------------------------------------------------------
// Lecture des arguments.
// ---------------------------------------------------------------------------

$ditl_modes   = ditl_cli_lire_modes( $args );
$ditl_dry_run = $ditl_modes['dry_run'];

if ( $ditl_modes['annuler'] ) {
	WP_CLI::error( 'Ce script n\'a pas de mode annuler : retour arriere decrit dans le docblock (desactiver WPML, reactiver Polylang).' );
}

if ( $ditl_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture (base, options) ===' );
}

// ---------------------------------------------------------------------------
// Parametres (valeurs cibles). Tout ce qui depend d'un arbitrage est ici.
// ---------------------------------------------------------------------------

// Langues, dans l'ordre du selecteur. Cle = code WPML (immuable une fois les
// contenus rattaches) ; polylang = code d'origine (slugs "non-classe-<code>"
// des categories par defaut) ; url = code d'URL ; hreflang = code court de
// Polylang ; drapeau = fichier de res/flags/ de WPML (drapeaux de Polylang).
$ditl_wpml_langues = array(
	'fr'    => array(
		'polylang' => 'fr',
		'locale'   => 'fr_FR',
		'url'      => 'fr',
		'hreflang' => 'fr',
		'drapeau'  => 'fr.svg',
	),
	'en'    => array(
		'polylang' => 'en',
		'locale'   => 'en_GB',
		'url'      => 'en',
		'hreflang' => 'en',
		'drapeau'  => 'gb.svg',
	),
	'pt-pt' => array(
		'polylang' => 'pt',
		'locale'   => 'pt_PT',
		'url'      => 'pt',
		'hreflang' => 'pt',
		'drapeau'  => 'pt.svg',
	),
	'es'    => array(
		'polylang' => 'es',
		'locale'   => 'es_ES',
		'url'      => 'es',
		'hreflang' => 'es',
		'drapeau'  => 'es.svg',
	),
	'de'    => array(
		'polylang' => 'de',
		'locale'   => 'de_DE',
		'url'      => 'de',
		'hreflang' => 'de',
		'drapeau'  => 'de.svg',
	),
);

// Langue par defaut (langue source, a la racine du site).
$ditl_wpml_defaut = 'en';

// Langue d'administration par defaut de WPML (admin_default_language).
// '_default_' = langue par defaut du site (en). Voir l'avertissement du
// docblock : l'interface suit d'abord la langue du profil de chaque compte.
$ditl_wpml_langue_admin = 'fr';

// Types de contenus : 1 = traduit, n'afficher que les contenus traduits ;
// 0 = non traduit. Les types declares par le wpml-config.xml du theme
// (ditl_ressource, ditl_reglementation) sont aussi poses par WPML a la
// lecture de ce fichier : memes valeurs ici. Un type absent du site est
// ignore (extension inactive). Un type impose par un wpml-config.xml
// (attachment et wp_navigation le sont par celui de WPML) n'est change
// qu'apres deverrouillage (case "deverrouiller" de WPML > Reglages) :
// wp_navigation (1 menu de blocs inutilise par Astra) reste donc traduit,
// comme WPML l'impose ; attachment est deverrouille puis non traduit.
$ditl_wpml_types = array(
	'post'                => 1,
	'page'                => 1,
	'wp_block'            => 1,
	'attachment'          => 0,
	'ditl_ressource'      => 1,
	'ditl_reglementation' => 1,
	'igmap'               => 0,
	'wpforms'             => 0,
);

// Taxonomies traduites (memes regles que les types).
$ditl_wpml_taxonomies = array(
	'category'               => 1,
	'post_tag'               => 1,
	'ditl_metier'            => 1,
	'ditl_aptitude'          => 1,
	'ditl_environnement'     => 1,
	'ditl_type_compensation' => 1,
	'ditl_sous_type'         => 1,
	'ditl_poste'             => 1,
);

// Reglages simples de WPML (option icl_sitepress_settings).
$ditl_wpml_reglages = array(
	// Langue dans un repertoire, langue par defaut sans repertoire.
	'language_negotiation_type'   => 1,
	// Ni redirection ni suggestion selon la langue du navigateur.
	'automatic_redirect'          => 0,
	'suggest_browser_language'    => 0,
	'redirect_to_chosen_language' => 0,
	// "Filtrage de langue pour les operations AJAX" : pose un cookie de
	// langue sur le site public. Desactive (aucun cookie aujourd'hui).
	'store_frontend_cookie'       => 0,
	// Synchronisations (equivalents de l'option polylang.sync).
	'sync_page_template'          => 1,
	'sync_page_ordering'          => 1,
	'sync_page_parent'            => 1,
	'sync_post_date'              => 0,
	'sync_comment_status'         => 1,
	'sync_ping_status'            => 1,
	'sync_sticky_flag'            => 1,
	'sync_post_format'            => 1,
	'sync_post_taxonomies'        => 1,
	// Sans equivalent Polylang : ni mot de passe ni statut prive recopies,
	// suppression d'un original sans suppression de ses traductions.
	'sync_password'               => 0,
	'sync_private_flag'           => 0,
	'sync_delete'                 => 0,
	'sync_delete_tax'             => 0,
	// String Translation : pas de prechargement des fichiers .mo du theme pour
	// y chercher des chaines (valeur que WPML associe a "enregistrement
	// automatique desactive", voir st.autoregister_strings plus bas).
	'theme_localization_load_textdomain' => 0,
);

// Reglages imbriques (sous-cles fusionnees dans le tableau existant).
$ditl_wpml_reglages_imbriques = array(
	'urls'                   => array(
		'directory_for_default_language' => 0,
	),
	// hreflang dans le <head> (et pas seulement dans le sitemap).
	'seo'                    => array(
		'head_langs' => 1,
	),
	// String Translation : aucun enregistrement automatique des chaines
	// (2 = desactive), choix marque comme fait par le proprietaire du site,
	// aucun suivi des chaines sur le site public.
	'st'                     => array(
		'autoregister_strings'              => 2,
		'autoregister_strings_set_by_owner' => 1,
		'track_strings'                     => 0,
	),
	// Bouton "+" de traduction : editeur WordPress (traduction manuelle).
	'translation-management' => array(
		'post_translation_editor' => 'native',
	),
);

// ---------------------------------------------------------------------------
// Controles prealables (aucune ecriture).
// ---------------------------------------------------------------------------

if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if ( is_plugin_active( 'polylang/polylang.php' ) || defined( 'POLYLANG_VERSION' ) ) {
	WP_CLI::error( 'Polylang est actif : le desactiver avant WPML (jamais les deux ensemble). Voir le runbook du docblock.' );
}

$ditl_wpml_extensions = array(
	'sitepress-multilingual-cms/sitepress.php',
	'wpml-string-translation/plugin.php',
	'wp-seo-multilingual/plugin.php',
);
foreach ( $ditl_wpml_extensions as $ditl_extension ) {
	if ( ! is_plugin_active( $ditl_extension ) ) {
		WP_CLI::error( sprintf( 'Extension inactive : %s. Activer les 3 extensions WPML (runbook du docblock) puis relancer.', $ditl_extension ) );
	}
}

global $sitepress, $wpdb;

if ( ! defined( 'ICL_SITEPRESS_VERSION' ) || ! is_object( $sitepress ) || ! function_exists( 'wpml_get_setup_instance' ) ) {
	WP_CLI::error( 'WPML n\'est pas charge (constante ICL_SITEPRESS_VERSION ou objet $sitepress absents).' );
}

WP_CLI::log( sprintf( 'WPML %s, String Translation %s.', ICL_SITEPRESS_VERSION, defined( 'WPML_ST_VERSION' ) ? WPML_ST_VERSION : '?' ) );

// Chaque langue cible doit exister dans la table des langues de WPML.
$ditl_table_langues = $wpdb->prefix . 'icl_languages';
foreach ( array_keys( $ditl_wpml_langues ) as $ditl_code ) {
	$ditl_existe = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$ditl_table_langues} WHERE code = %s", $ditl_code ) );
	if ( ! $ditl_existe ) {
		WP_CLI::error( sprintf( 'Langue "%s" absente de la table %s : version de WPML inattendue, a verifier.', $ditl_code, $ditl_table_langues ) );
	}
}

// Categorie par defaut de chaque langue : terme "Non classe" existant,
// slug non-classe-<code Polylang>.
$ditl_categories_defaut = array();
foreach ( $ditl_wpml_langues as $ditl_code => $ditl_langue ) {
	$ditl_terme = get_term_by( 'slug', 'non-classe-' . $ditl_langue['polylang'], 'category' );
	if ( ! $ditl_terme ) {
		WP_CLI::error( sprintf( 'Categorie "non-classe-%s" introuvable : WPML creerait une categorie en double. Verifier les categories avant de relancer.', $ditl_langue['polylang'] ) );
	}
	$ditl_categories_defaut[ $ditl_code ] = (int) $ditl_terme->term_taxonomy_id;
}

// Compteur d'ecritures effectives (idempotence : rejeu = zero ecriture).
$ditl_ecritures = 0;

// ---------------------------------------------------------------------------
// Outils locaux.
// ---------------------------------------------------------------------------

if ( ! function_exists( 'ditl_wpml_valeur_texte' ) ) {
	/**
	 * Representation courte d'une valeur de reglage pour le rapport.
	 *
	 * @param mixed $valeur Valeur.
	 * @return string
	 */
	function ditl_wpml_valeur_texte( $valeur ) {
		if ( null === $valeur ) {
			return '(absent)';
		}
		if ( is_bool( $valeur ) ) {
			return $valeur ? 'true' : 'false';
		}
		if ( is_scalar( $valeur ) ) {
			return (string) $valeur;
		}

		return wp_json_encode( $valeur );
	}
}

if ( ! function_exists( 'ditl_wpml_lire_option' ) ) {
	/**
	 * Lit une option de groupe WPML (WPML(groupe/cle), repli sur la ligne
	 * de groupe WPML(groupe)) SANS l'ecrire : \WPML\WP\OptionManager::get()
	 * insere la ligne d'item quand elle manque, ce qui ferait ecrire le
	 * dry-run.
	 *
	 * @param string $groupe Groupe WPML.
	 * @param string $cle    Cle dans le groupe.
	 * @return mixed Valeur, ou null si absente.
	 */
	function ditl_wpml_lire_option( $groupe, $cle ) {
		$ligne = get_option( 'WPML(' . $groupe . '/' . $cle . ')', null );
		if ( is_array( $ligne ) && array_key_exists( 'v', $ligne ) ) {
			return $ligne['v'];
		}
		$donnees = get_option( 'WPML(' . $groupe . ')', array() );

		return ( is_array( $donnees ) && isset( $donnees[ $cle ] ) ) ? $donnees[ $cle ] : null;
	}
}

if ( ! function_exists( 'ditl_wpml_egal' ) ) {
	/**
	 * Compare une valeur stockee a la valeur cible (scalaires compares en
	 * texte : WPML stocke indifferemment 1, '1' ou true).
	 *
	 * @param mixed $actuelle Valeur stockee.
	 * @param mixed $cible    Valeur cible.
	 * @return bool
	 */
	function ditl_wpml_egal( $actuelle, $cible ) {
		if ( is_array( $cible ) || is_array( $actuelle ) ) {
			return $actuelle === $cible;
		}
		if ( null === $actuelle ) {
			return false;
		}
		if ( is_bool( $actuelle ) ) {
			$actuelle = (int) $actuelle;
		}
		if ( is_bool( $cible ) ) {
			$cible = (int) $cible;
		}

		return (string) $actuelle === (string) $cible;
	}
}

if ( ! function_exists( 'ditl_wpml_maj_ligne_langue' ) ) {
	/**
	 * Met a jour une colonne de la table des langues de WPML si elle differe.
	 *
	 * @param string $code    Code WPML de la langue.
	 * @param string $colonne Colonne (default_locale, display_code, tag).
	 * @param string $valeur  Valeur cible.
	 * @param bool   $dry_run True pour simuler.
	 * @return bool True si une ecriture a eu lieu (ou aurait lieu).
	 */
	function ditl_wpml_maj_ligne_langue( $code, $colonne, $valeur, $dry_run ) {
		global $wpdb;

		$table    = $wpdb->prefix . 'icl_languages';
		$actuelle = $wpdb->get_var( $wpdb->prepare( "SELECT {$colonne} FROM {$table} WHERE code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- colonne issue d'une liste fermee du script.
		if ( (string) $actuelle === (string) $valeur ) {
			return false;
		}

		WP_CLI::log( sprintf( '  %s%s.%s : %s -> %s', $dry_run ? '[dry-run] ' : '', $code, $colonne, ditl_wpml_valeur_texte( $actuelle ), $valeur ) );
		if ( ! $dry_run ) {
			$wpdb->update( $table, array( $colonne => $valeur ), array( 'code' => $code ), array( '%s' ), array( '%s' ) );
		}

		return true;
	}
}

// ---------------------------------------------------------------------------
// 1. Assistant de WPML (une seule fois : installation neuve).
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Assistant de WPML (langue d\'origine, langues actives, fin d\'installation) ---' );

$ditl_installation_faite = (bool) $sitepress->get_setting( 'setup_complete' );
$ditl_codes_cibles       = array_keys( $ditl_wpml_langues );

if ( $ditl_installation_faite ) {
	WP_CLI::log( '  Deja termine (setup_complete = 1), rien a faire.' );

	$ditl_defaut_actuel = (string) $sitepress->get_setting( 'default_language' );
	if ( $ditl_defaut_actuel !== $ditl_wpml_defaut ) {
		// Changer la langue par defaut apres coup deplace les URL : jamais
		// automatique, decision humaine dans WPML > Langues.
		WP_CLI::error( sprintf( 'Langue par defaut = "%s" au lieu de "%s" : a corriger a la main (WPML > Langues), le script ne la change pas une fois l\'installation faite.', $ditl_defaut_actuel, $ditl_wpml_defaut ) );
	}

	$ditl_actives = $wpdb->get_col( "SELECT code FROM {$ditl_table_langues} WHERE active = 1" );
	sort( $ditl_actives );
	$ditl_attendues = $ditl_codes_cibles;
	sort( $ditl_attendues );
	if ( $ditl_actives !== $ditl_attendues ) {
		WP_CLI::log( sprintf( '  %sLangues actives : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', implode( ', ', $ditl_actives ), implode( ', ', $ditl_attendues ) ) );
		if ( ! $ditl_dry_run ) {
			$sitepress->set_setting( 'default_categories', $ditl_categories_defaut, true );
			if ( ! wpml_get_setup_instance()->set_active_languages( $ditl_codes_cibles ) ) {
				WP_CLI::error( 'WPML a refuse la liste des langues actives.' );
			}
		}
		++$ditl_ecritures;
	}
} elseif ( $ditl_dry_run ) {
	WP_CLI::log( sprintf( '  [dry-run] Langue d\'origine : %s (tous les contenus et termes existants recoivent cette langue, liaisons au lot 2).', $ditl_wpml_defaut ) );
	WP_CLI::log( sprintf( '  [dry-run] Categories par defaut : %s.', wp_json_encode( $ditl_categories_defaut ) ) );
	WP_CLI::log( sprintf( '  [dry-run] Langues actives : %s.', implode( ', ', $ditl_codes_cibles ) ) );
	WP_CLI::log( '  [dry-run] Fin d\'installation (setup_complete = 1).' );
	WP_CLI::log( '  [dry-run] NB : sur une installation neuve, les sections suivantes sont simulees sur l\'etat d\'avant l\'assistant.' );
	++$ditl_ecritures;
} else {
	$ditl_installation = wpml_get_setup_instance();

	$ditl_installation->finish_step1( $ditl_wpml_defaut );
	WP_CLI::log( sprintf( '  Langue d\'origine : %s.', $ditl_wpml_defaut ) );

	// Avant les langues actives : sans categorie par defaut declaree pour
	// une langue, WPML en cree une ("Uncategorized").
	$sitepress->set_setting( 'default_categories', $ditl_categories_defaut, true );
	WP_CLI::log( sprintf( '  Categories par defaut : %s.', wp_json_encode( $ditl_categories_defaut ) ) );

	if ( ! $ditl_installation->finish_step2( $ditl_codes_cibles ) ) {
		WP_CLI::error( 'Activation des langues refusee par WPML (finish_step2).' );
	}
	WP_CLI::log( sprintf( '  Langues actives : %s.', implode( ', ', $ditl_codes_cibles ) ) );

	$ditl_installation->finish_installation();
	WP_CLI::log( '  Installation terminee (setup_complete = 1).' );

	++$ditl_ecritures;
}

// ---------------------------------------------------------------------------
// 2. Langues : locale, code d'URL, hreflang, drapeau.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Langues (locale, code d\'URL, hreflang, drapeau) ---' );

$ditl_ecritures_langues = 0;
$ditl_table_locales     = $wpdb->prefix . 'icl_locale_map';
$ditl_table_drapeaux    = $wpdb->prefix . 'icl_flags';

foreach ( $ditl_wpml_langues as $ditl_code => $ditl_langue ) {
	// Locale : colonne default_locale ET table icl_locale_map (comme
	// l'editeur de langues de WPML).
	if ( ditl_wpml_maj_ligne_langue( $ditl_code, 'default_locale', $ditl_langue['locale'], $ditl_dry_run ) ) {
		++$ditl_ecritures_langues;
	}
	$ditl_locale_map = $wpdb->get_var( $wpdb->prepare( "SELECT locale FROM {$ditl_table_locales} WHERE code = %s", $ditl_code ) );
	if ( (string) $ditl_locale_map !== $ditl_langue['locale'] ) {
		WP_CLI::log( sprintf( '  %s%s locale_map : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', $ditl_code, ditl_wpml_valeur_texte( $ditl_locale_map ), $ditl_langue['locale'] ) );
		if ( ! $ditl_dry_run ) {
			if ( null === $ditl_locale_map ) {
				$wpdb->insert( $ditl_table_locales, array( 'code' => $ditl_code, 'locale' => $ditl_langue['locale'] ), array( '%s', '%s' ) );
			} else {
				$wpdb->update( $ditl_table_locales, array( 'locale' => $ditl_langue['locale'] ), array( 'code' => $ditl_code ), array( '%s' ), array( '%s' ) );
			}
		}
		++$ditl_ecritures_langues;
	}

	if ( ditl_wpml_maj_ligne_langue( $ditl_code, 'display_code', $ditl_langue['url'], $ditl_dry_run ) ) {
		++$ditl_ecritures_langues;
	}
	if ( ditl_wpml_maj_ligne_langue( $ditl_code, 'tag', $ditl_langue['hreflang'], $ditl_dry_run ) ) {
		++$ditl_ecritures_langues;
	}

	if ( ! file_exists( WPML_PLUGIN_PATH . '/res/flags/' . $ditl_langue['drapeau'] ) ) {
		WP_CLI::warning( sprintf( 'Drapeau %s introuvable dans WPML : drapeau de %s non modifie.', $ditl_langue['drapeau'], $ditl_code ) );
		continue;
	}
	$ditl_drapeau = $wpdb->get_row( $wpdb->prepare( "SELECT flag, from_template FROM {$ditl_table_drapeaux} WHERE lang_code = %s", $ditl_code ) );
	if ( ! $ditl_drapeau || $ditl_drapeau->flag !== $ditl_langue['drapeau'] || 0 !== (int) $ditl_drapeau->from_template ) {
		WP_CLI::log( sprintf( '  %s%s drapeau : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', $ditl_code, $ditl_drapeau ? $ditl_drapeau->flag : '(absent)', $ditl_langue['drapeau'] ) );
		if ( ! $ditl_dry_run ) {
			if ( $ditl_drapeau ) {
				$wpdb->update( $ditl_table_drapeaux, array( 'flag' => $ditl_langue['drapeau'], 'from_template' => 0 ), array( 'lang_code' => $ditl_code ), array( '%s', '%d' ), array( '%s' ) );
			} else {
				$wpdb->insert( $ditl_table_drapeaux, array( 'lang_code' => $ditl_code, 'flag' => $ditl_langue['drapeau'], 'from_template' => 0 ), array( '%s', '%s', '%d' ) );
			}
		}
		++$ditl_ecritures_langues;
	}
}

if ( 0 === $ditl_ecritures_langues ) {
	WP_CLI::log( '  Deja conformes, rien a faire.' );
} else {
	$ditl_ecritures += $ditl_ecritures_langues;
	if ( ! $ditl_dry_run ) {
		// Memes invalidations que l'editeur de langues de WPML.
		do_action( 'wpml_update_active_languages' );
		if ( class_exists( 'WPML_Flags' ) && method_exists( 'WPML_Flags', 'invalidate' ) ) {
			WPML_Flags::invalidate();
		}
	}
}

// ---------------------------------------------------------------------------
// 3. Reglages simples, ordre des langues, langue de l'administration.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Reglages WPML (option icl_sitepress_settings) ---' );

$ditl_reglages_cibles                           = $ditl_wpml_reglages;
$ditl_reglages_cibles['languages_order']        = $ditl_codes_cibles;
$ditl_reglages_cibles['admin_default_language'] = $ditl_wpml_langue_admin;

$ditl_ecritures_reglages = 0;

foreach ( $ditl_reglages_cibles as $ditl_cle => $ditl_cible ) {
	$ditl_actuelle = $sitepress->get_setting( $ditl_cle );
	if ( ditl_wpml_egal( $ditl_actuelle, $ditl_cible ) ) {
		continue;
	}
	WP_CLI::log( sprintf( '  %s%s : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', $ditl_cle, ditl_wpml_valeur_texte( $ditl_actuelle ), ditl_wpml_valeur_texte( $ditl_cible ) ) );
	if ( ! $ditl_dry_run ) {
		$sitepress->set_setting( $ditl_cle, $ditl_cible );
	}
	++$ditl_ecritures_reglages;
}

foreach ( $ditl_wpml_reglages_imbriques as $ditl_cle => $ditl_sous_cles ) {
	$ditl_actuel  = $sitepress->get_setting( $ditl_cle );
	$ditl_actuel  = is_array( $ditl_actuel ) ? $ditl_actuel : array();
	$ditl_nouveau = $ditl_actuel;
	$ditl_change  = false;
	foreach ( $ditl_sous_cles as $ditl_sous_cle => $ditl_cible ) {
		$ditl_valeur = array_key_exists( $ditl_sous_cle, $ditl_actuel ) ? $ditl_actuel[ $ditl_sous_cle ] : null;
		if ( ditl_wpml_egal( $ditl_valeur, $ditl_cible ) ) {
			continue;
		}
		WP_CLI::log( sprintf( '  %s%s.%s : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', $ditl_cle, $ditl_sous_cle, ditl_wpml_valeur_texte( $ditl_valeur ), ditl_wpml_valeur_texte( $ditl_cible ) ) );
		$ditl_nouveau[ $ditl_sous_cle ] = $ditl_cible;
		$ditl_change                    = true;
	}
	if ( $ditl_change ) {
		if ( ! $ditl_dry_run ) {
			$sitepress->set_setting( $ditl_cle, $ditl_nouveau );
		}
		++$ditl_ecritures_reglages;
	}
}

if ( 0 === $ditl_ecritures_reglages ) {
	WP_CLI::log( '  Deja conformes, rien a faire.' );
} else {
	if ( ! $ditl_dry_run ) {
		$sitepress->save_settings();
	}
	$ditl_ecritures += $ditl_ecritures_reglages;
}

// ---------------------------------------------------------------------------
// 4. Mode de traduction et WPML SEO (options propres, hors icl_sitepress_settings).
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Mode de traduction et WPML SEO ---' );

$ditl_ecritures_options = 0;

// "Tout traduire automatiquement" : jamais (traduction et publication
// automatiques de tout le contenu, avec consommation de credits).
if ( class_exists( '\WPML\Setup\Option' ) && ditl_wpml_lire_option( 'setup', 'translate-everything' ) ) {
	WP_CLI::log( sprintf( '  %sTraduire tout automatiquement : oui -> non', $ditl_dry_run ? '[dry-run] ' : '' ) );
	if ( ! $ditl_dry_run ) {
		\WPML\Setup\Option::setTranslateEverything( false );
	}
	++$ditl_ecritures_options;
}

// WPML SEO : sa commande de mise a niveau "DisableHeadLangs" retire les
// hreflang du <head> au premier affichage de l'admin quand le sitemap Yoast
// est actif. Elle est marquee comme deja jouee (les hreflang restent dans le
// <head>, reglage seo.head_langs ci-dessus) ; l'avis correspondant est retire.
if ( class_exists( '\WPML\WP\OptionManager' ) ) {
	$ditl_options_seo = new \WPML\WP\OptionManager();
	foreach (
		array(
			'command_disable_head_langs_complete' => true,
			'disable_head_langs_notice_pending'   => false,
		) as $ditl_cle => $ditl_cible
	) {
		$ditl_actuelle = ditl_wpml_lire_option( 'wpml-seo', $ditl_cle );
		if ( null !== $ditl_actuelle && (bool) $ditl_actuelle === $ditl_cible ) {
			continue;
		}
		if ( null === $ditl_actuelle && false === $ditl_cible ) {
			continue;
		}
		WP_CLI::log( sprintf( '  %swpml-seo.%s : %s -> %s', $ditl_dry_run ? '[dry-run] ' : '', $ditl_cle, ditl_wpml_valeur_texte( $ditl_actuelle ), ditl_wpml_valeur_texte( $ditl_cible ) ) );
		if ( ! $ditl_dry_run ) {
			$ditl_options_seo->set( 'wpml-seo', $ditl_cle, $ditl_cible );
		}
		++$ditl_ecritures_options;
	}
} else {
	WP_CLI::warning( 'Classe \WPML\WP\OptionManager absente : verifier a la main que les hreflang restent dans le <head> (WPML > Reglages > SEO).' );
}

// Selecteur de langue : une langue sans traduction pointe vers l'accueil de
// cette langue (comportement de Polylang). Reglage partage entre l'option du
// selecteur (wpml_language_switcher, cle link_empty) et icl_sitepress_settings
// (icl_lso_link_empty) : WPML recopie le premier dans le second a chaque
// enregistrement du selecteur, les deux sont donc poses.
$ditl_selecteur = get_option( 'wpml_language_switcher' );
if ( is_array( $ditl_selecteur ) ) {
	$ditl_lien_vide = array_key_exists( 'link_empty', $ditl_selecteur ) ? $ditl_selecteur['link_empty'] : null;
	if ( ! ditl_wpml_egal( $ditl_lien_vide, 1 ) ) {
		WP_CLI::log( sprintf( '  %swpml_language_switcher.link_empty : %s -> 1', $ditl_dry_run ? '[dry-run] ' : '', ditl_wpml_valeur_texte( $ditl_lien_vide ) ) );
		if ( ! $ditl_dry_run ) {
			$ditl_selecteur['link_empty'] = 1;
			update_option( 'wpml_language_switcher', $ditl_selecteur );
		}
		++$ditl_ecritures_options;
	}
} elseif ( ! $ditl_dry_run ) {
	WP_CLI::warning( 'Option wpml_language_switcher absente (creee au premier affichage de WPML) : rejouer le script apres une visite de l\'admin.' );
}
if ( ! ditl_wpml_egal( $sitepress->get_setting( 'icl_lso_link_empty' ), 1 ) ) {
	WP_CLI::log( sprintf( '  %sicl_lso_link_empty : %s -> 1', $ditl_dry_run ? '[dry-run] ' : '', ditl_wpml_valeur_texte( $sitepress->get_setting( 'icl_lso_link_empty' ) ) ) );
	if ( ! $ditl_dry_run ) {
		$sitepress->set_setting( 'icl_lso_link_empty', 1, true );
	}
	++$ditl_ecritures_options;
}

if ( 0 === $ditl_ecritures_options ) {
	WP_CLI::log( '  Deja conformes, rien a faire.' );
}
$ditl_ecritures += $ditl_ecritures_options;

// ---------------------------------------------------------------------------
// 5. Fichiers wpml-config.xml (theme et extensions).
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Fichiers wpml-config.xml (equivalent de "wp wpml config reload") ---' );

if ( $ditl_dry_run ) {
	WP_CLI::log( '  [dry-run] Lecture non simulee (elle ecrit les reglages declares).' );
} elseif ( class_exists( 'WPML_Config' ) ) {
	$ditl_empreinte_avant = md5( maybe_serialize( get_option( 'icl_sitepress_settings' ) ) );
	// reload_now() leve le verrou statique de load_config_run() (sans lui,
	// une seconde lecture dans la meme requete ne fait rien).
	if ( method_exists( 'WPML_Config', 'reload_now' ) ) {
		WPML_Config::reload_now();
	} else {
		WPML_Config::load_config_run();
	}
	$ditl_empreinte_apres = md5( maybe_serialize( get_option( 'icl_sitepress_settings' ) ) );
	if ( $ditl_empreinte_avant !== $ditl_empreinte_apres ) {
		WP_CLI::log( '  Fichiers relus : reglages mis a jour par WPML.' );
		++$ditl_ecritures;
	} else {
		WP_CLI::log( '  Fichiers relus, aucun changement dans icl_sitepress_settings (seule option controlee).' );
	}
} else {
	WP_CLI::warning( 'Classe WPML_Config absente : lancer "wp wpml config reload".' );
}

// ---------------------------------------------------------------------------
// 6. Types de contenus et taxonomies traduits (apres les wpml-config.xml,
//    pour que les valeurs du script priment).
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Types de contenus et taxonomies ---' );

// Assistant de WPML pour ces reglages (WPML_Settings_Helper) : il recopie
// aussi la langue par defaut sur les contenus sans langue du type rendu
// traduisible (verify_post_translations / verify_taxonomy_translations).
$ditl_aide_reglages = function_exists( 'wpml_load_settings_helper' ) ? wpml_load_settings_helper() : null;
if ( ! $ditl_aide_reglages ) {
	WP_CLI::error( 'wpml_load_settings_helper() indisponible : version de WPML inattendue.' );
}

$ditl_ecritures_types = 0;

foreach (
	array(
		'type'      => array( $ditl_wpml_types, 'custom_posts_sync_option', 'custom-types_readonly_config', 'custom_posts_unlocked_option' ),
		'taxonomie' => array( $ditl_wpml_taxonomies, 'taxonomies_sync_option', 'taxonomies_readonly_config', 'taxonomies_unlocked_option' ),
	) as $ditl_nature => $ditl_def
) {
	foreach ( $ditl_def[0] as $ditl_nom => $ditl_mode ) {
		$ditl_existe = 'type' === $ditl_nature ? post_type_exists( $ditl_nom ) : taxonomy_exists( $ditl_nom );
		if ( ! $ditl_existe ) {
			continue;
		}
		$ditl_modes_actuels = (array) $sitepress->get_setting( $ditl_def[1], array() );
		$ditl_actuel        = array_key_exists( $ditl_nom, $ditl_modes_actuels ) ? (int) $ditl_modes_actuels[ $ditl_nom ] : 0;
		if ( $ditl_actuel === (int) $ditl_mode ) {
			continue;
		}

		// Type ou taxonomie impose par un wpml-config.xml dans l'autre sens :
		// deverrouillage prealable, sinon WPML reapplique sa valeur.
		$ditl_verrous     = (array) wpml_get_tm_sub_setting( $ditl_def[2], array() );
		$ditl_deverrouils = (array) $sitepress->get_setting( $ditl_def[3], array() );
		$ditl_a_deverr    = isset( $ditl_verrous[ $ditl_nom ] ) && (int) $ditl_verrous[ $ditl_nom ] !== (int) $ditl_mode && empty( $ditl_deverrouils[ $ditl_nom ] );
		if ( $ditl_a_deverr ) {
			WP_CLI::log( sprintf( '  %s%s %s : deverrouille (impose par un wpml-config.xml)', $ditl_dry_run ? '[dry-run] ' : '', $ditl_nature, $ditl_nom ) );
			if ( ! $ditl_dry_run ) {
				if ( 'type' === $ditl_nature ) {
					$ditl_aide_reglages->set_post_type_translation_unlocked_option( $ditl_nom, true );
				} else {
					$ditl_aide_reglages->set_taxonomy_translation_unlocked_option( $ditl_nom, true );
				}
			}
			++$ditl_ecritures_types;
		}

		WP_CLI::log( sprintf( '  %s%s %s : %d -> %d', $ditl_dry_run ? '[dry-run] ' : '', $ditl_nature, $ditl_nom, $ditl_actuel, $ditl_mode ) );
		if ( ! $ditl_dry_run ) {
			if ( 'type' === $ditl_nature ) {
				if ( 1 === (int) $ditl_mode ) {
					$ditl_aide_reglages->set_post_type_translatable( $ditl_nom );
				} else {
					$ditl_aide_reglages->set_post_type_not_translatable( $ditl_nom );
				}
			} elseif ( 1 === (int) $ditl_mode ) {
				$ditl_aide_reglages->set_taxonomy_translatable( $ditl_nom );
			} else {
				$ditl_aide_reglages->set_taxonomy_not_translatable( $ditl_nom );
			}
		}
		++$ditl_ecritures_types;
	}
}

if ( 0 === $ditl_ecritures_types ) {
	WP_CLI::log( '  Deja conformes, rien a faire.' );
}
$ditl_ecritures += $ditl_ecritures_types;

// ---------------------------------------------------------------------------
// 7. Caches et etat final (lecture seule).
// ---------------------------------------------------------------------------

if ( ! $ditl_dry_run && $ditl_ecritures > 0 ) {
	if ( function_exists( 'icl_cache_clear' ) ) {
		icl_cache_clear();
	}
	if ( class_exists( '\WPML\Language\ActiveLanguagesReadModel' ) && method_exists( '\WPML\Language\ActiveLanguagesReadModel', 'invalidate' ) ) {
		\WPML\Language\ActiveLanguagesReadModel::invalidate();
	}
	wp_cache_flush();
	flush_rewrite_rules( false );
}

// Mise a niveau de String Translation pas encore jouee (elle l'est au
// premier affichage de l'admin) : sur une installation neuve, elle remettra
// l'enregistrement automatique des chaines. Rejouer le script apres.
$ditl_reglages_st = $sitepress->get_setting( 'st' );
if ( ! is_array( $ditl_reglages_st ) || empty( $ditl_reglages_st['WPML\ST\Upgrade\Command\UpgradeAutoregisteringStrings_has_run'] ) ) {
	WP_CLI::warning( 'Mises a niveau de String Translation pas encore jouees : ouvrir une fois l\'admin (WPML > Tableau de bord) puis rejouer ce script (runbook, etapes 4 et 5).' );
}

WP_CLI::log( '--- Etat (lecture) ---' );

$ditl_lignes = $wpdb->get_results(
	"SELECT l.code, l.active, l.default_locale, l.display_code, l.tag, m.locale AS locale_map, f.flag
	FROM {$ditl_table_langues} l
	LEFT JOIN {$ditl_table_locales} m ON m.code = l.code
	LEFT JOIN {$ditl_table_drapeaux} f ON f.lang_code = l.code
	WHERE l.active = 1"
);
foreach ( (array) $ditl_lignes as $ditl_ligne ) {
	WP_CLI::log(
		sprintf(
			'  %-6s url=%-3s locale=%s (map %s) hreflang=%s drapeau=%s',
			$ditl_ligne->code,
			$ditl_ligne->display_code,
			$ditl_ligne->default_locale,
			$ditl_ligne->locale_map,
			$ditl_ligne->tag,
			$ditl_ligne->flag
		)
	);
}
WP_CLI::log(
	sprintf(
		'  defaut=%s, ordre=%s, admin=%s, installation=%s',
		ditl_wpml_valeur_texte( $sitepress->get_setting( 'default_language' ) ),
		ditl_wpml_valeur_texte( $sitepress->get_setting( 'languages_order' ) ),
		ditl_wpml_valeur_texte( $sitepress->get_setting( 'admin_default_language' ) ),
		ditl_wpml_valeur_texte( $sitepress->get_setting( 'setup_complete' ) )
	)
);

WP_CLI::log( '' );
if ( $ditl_dry_run ) {
	WP_CLI::log( sprintf( 'Simulation terminee : %d ecriture(s) prevue(s).', $ditl_ecritures ) );
} else {
	WP_CLI::success( sprintf( 'Configuration WPML terminee : %d ecriture(s).', $ditl_ecritures ) );
}
