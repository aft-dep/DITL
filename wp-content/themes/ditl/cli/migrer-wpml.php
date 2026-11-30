<?php
/**
 * Migration des langues et des liaisons de traduction Polylang -> WPML
 * (phase 2, lot 2).
 *
 * Prerequis : WPML configure par cli/configurer-wpml.php (lot 1), Polylang
 * DESACTIVE mais ses donnees intactes en base (taxonomies language,
 * term_language, post_translations, term_translations, option polylang).
 * Polylang etant inactif, ses fonctions n'existent plus : ses donnees sont
 * lues en SQL brut (requetes preparees).
 *
 * Ce que fait le script, par l'API publique de WPML
 * (action wpml_set_element_language_details, celle de l'outil officiel de
 * migration et de l'adaptateur du theme) :
 * 1. Contenus (pages, articles, wp_block, ditl_ressource, ditl_reglementation,
 *    brouillons et contenus prives compris) : langue Polylang de chacun et
 *    groupes de traduction selon une TABLE EXPLICITE (rapport de phase A,
 *    tables 2.2 et 2.3), qui repare les groupes casses de Polylang (pages
 *    PT/ES/DE rattachees au groupe mais absentes de sa description, livrables,
 *    /fr/resultat/ et 4 articles isoles). L'anglais est la langue source de
 *    chaque groupe qui en a une. Les fiches et pays de demo, sans traduction,
 *    recoivent seulement leur langue.
 * 2. Termes des taxonomies traduites : langue et groupes lus dans les
 *    descriptions Polylang (tous complets, verifie en phase A), avec des
 *    compteurs attendus par taxonomie (ecart = arret sans ecriture).
 * 3. Menus : langue de chaque menu, liaison des menus principaux (34 EN
 *    source, 55 fr, 62 pt, 68 es, 74 de) et des pieds de page (76 EN source,
 *    5 fr, 75 pt, copies de 75 pour es et de). Sous WPML un menu n'a qu'une
 *    langue : le menu 75 "English Footer", partage par pt, es et de sous
 *    Polylang, est garde pour pt et COPIE a l'identique (memes liens vers les
 *    pages anglaises, meme ordre) pour es et de. C'est la seule facon de
 *    garder le meme pied de page dans les 3 langues : sans copie, WPML
 *    afficherait en es et de le pied anglais 76 (8 liens au lieu de 5).
 *    Emplacements : WPML garde dans theme_mods l'emplacement du menu de la
 *    langue par defaut (primary = 34, footer_menu = 76, deja le cas) et sert
 *    a chaque langue la traduction liee de ce menu : la liaison reproduit
 *    donc exactement le tableau des emplacements de Polylang (1.4).
 *    Elements de menu : langue de leur menu. Les 6 elements "Langues"
 *    (#pll_switcher, selecteur de Polylang) sont supprimes : sans Polylang
 *    ils s'affichent comme un lien mort. Le selecteur sera rendu par WPML ou
 *    le theme au lot 3.
 *    Deux crochets de WPML sont retires le temps des ecritures de menus (voir
 *    ditl_mig_crochet_menus_wpml) : l'un viderait les copies du menu 75,
 *    l'autre reecrirait tous les emplacements du theme (cles de Polylang
 *    comprises). ATTENTION apres migration : enregistrer dans l'admin un
 *    menu dont un element pointe vers une page d'une autre langue (pieds
 *    pt/es/de vers les pages anglaises, menu es vers 3132, menu de vers
 *    4119) fait retirer cet element par WPML.
 * 4. Garde-fou des synchronisations : relier des traductions existantes fait
 *    recopier par WPML les champs "copy" et "copy-once" de l'original
 *    (constat du lot 1 : metas Astra vides supprimees, meta Yoast ajoutee ;
 *    et, par le wpml-config.xml du theme, _ditl_fabricants, _ditl_sources,
 *    _ditl_regl_drapeau_id). Le script SUSPEND cette initialisation pendant
 *    la migration (WPML_Post_Translation_Metadata_Initializer::suspend(),
 *    API de WPML), photographie postmeta, termmeta, lignes wp_posts et
 *    termes avant et apres, et affiche le diff. Toute difference non
 *    attendue est RESTAUREE (metas) puis le diff est refait : il doit etre
 *    nul. Attendus : metas et lignes des elements de menu supprimes ou crees.
 * 5. Ne touche ni a post_content, ni aux titres (sauf parametre plus bas),
 *    ni aux slugs, ni aux dates.
 *
 * Medias : non traduits (decision de la phase A, 6.2, et lot 1). Aucun
 * groupe Polylang ne contient de media (verifie le 30/11) : rien a relier.
 *
 * PARAMETRES (questions posees au client, valeur par defaut = situation
 * actuelle) : constantes DITL_WPML_* ci-dessous.
 * - DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES : 3132 "Proyecto-DiTL" (page
 *   espagnole classee pt) passe en es et rejoint le groupe Projet ; 4119
 *   "Interaktives Online-Toolkit" (page allemande classee es) passe en de et
 *   rejoint le groupe Livrable 2. Leurs adresses deviennent
 *   /es/proyecto-ditl/ et /de/produkt-2/ : 2 redirections 301 a poser au
 *   lot 3 (le script les rappelle). Par defaut (false) : langue actuelle
 *   gardee, ces 2 pages restent isolees (un groupe WPML n'a qu'une page par
 *   langue).
 * - DITL_WPML_LEGALES_VERS_PIED : les pages FR 2256 (mentions legales) et 3
 *   (confidentialite) sont reliees aux pages du pied de page anglais 4911
 *   "Legal notice" et 4913 "Privacy policy" au lieu de 2597 "Legal" et 2599
 *   "Confidential Policy" (qui deviennent isolees). Par defaut (false) :
 *   liaisons actuelles.
 * - DITL_WPML_RENOMMER_ACCUEIL_FR : titre de la page 3075 "Accueil-test"
 *   renomme en "Accueil" (titre visible dans la recherche). Par defaut
 *   (false) : titre inchange.
 *
 * MODE ANNULER : remet l'etat d'avant le script pour les langues et les
 * liaisons (lignes wp_icl_translations de tous les elements concernes,
 * photographiees dans l'option ditl_wpml_migration_avant avant la premiere
 * ecriture), recree a l'identique les elements de menu supprimes (memes ID,
 * memes metas), supprime les menus copies, remet le titre d'origine si le
 * parametre l'avait change, puis supprime l'option. Une nouvelle execution
 * repart de cet etat.
 *
 * Script idempotent : un rejeu sans changement n'ecrit rien (compteur
 * d'ecritures en fin de rapport). Controles d'entree avant toute ecriture
 * (chaque ID de la table : type, statut, slug, langue Polylang ; tout
 * contenu dote d'une langue Polylang doit etre prevu ; compteurs de termes ;
 * menus et emplacements) : un ecart = arret sans ecriture (protege la
 * preprod si l'AFT a cree ou supprime un contenu depuis la repetition
 * locale).
 *
 * ============================ RUNBOOK PREPROD / PROD ============================
 * Prerequis : sauvegarde de la base (wp db export, hors racine web, jamais
 * transferee sans le controle de confidentialite habituel) ; gel des
 * editions confirme par l'AFT ; WPML installe et configure (runbook de
 * cli/configurer-wpml.php, etapes 1 a 5 : rejeu de configurer-wpml.php = 0
 * ecriture).
 * 1. Simulation :   wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php dry-run
 *    -> controles d'entree OK, compteurs identiques a ceux de la repetition
 *    locale sur une copie fraiche de la preprod (147 operations sur la base
 *    du 26/11, a titre indicatif). Un ecart
 *    (contenu cree ou supprime par l'AFT) : NE PAS CONTINUER, mettre la
 *    table a jour en local et rejouer la repetition.
 * 2. Application :  wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php
 *    -> "Diff des metas : 0 difference hors attendus", "Etat final conforme".
 * 3. Rejeu :        wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php
 *    -> "0 ecriture".
 * 4. wp rewrite flush ; purge du cache (WP Fastest Cache : wp-content/cache/all,
 *    Varnish selon la procedure habituelle) ; wp yoast index --reindex.
 * 5. Recette : accueils /fr/ /pt/ /es/ /de/ en 200 (anciennes adresses
 *    /fr/accueil/ etc. en 301), pages des 5 langues en 200 dans leur langue,
 *    hreflang des groupes complets et reciproques, menus et pieds de page
 *    identiques (selecteur de langue : lot 3).
 * 6. Apres la recette (et le delai de securite) : supprimer l'option de
 *    sauvegarde, wp option delete ditl_wpml_migration_avant.
 * Retour arriere : wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php annuler
 * (langues et liaisons d'avant, elements "Langues" recrees, copies de menus
 * supprimees), puis retour arriere de configurer-wpml.php si besoin
 * (desactiver WPML, reactiver Polylang : ses donnees n'ont jamais ete
 * modifiees par ce script). L'annulation se fait dans une transaction
 * (ROLLBACK au premier echec) ; elle refuse de partir si une liaison creee
 * depuis la migration occupe la place d'une liaison a remettre, ou si des
 * contenus ont ete crees depuis (argument "forcer" pour passer outre ce
 * second cas seulement). Apres le degel, preferer une correction ciblee.
 * ===============================================================================
 *
 * Usage :
 *   wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php dry-run
 *   wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php
 *   wp eval-file wp-content/themes/ditl/cli/migrer-wpml.php annuler [dry-run] [forcer]
 *
 * Le mode simulation accepte "dry-run" ou "--dry-run", l'annulation
 * "annuler" ou "--annuler" (combinables). Tout autre argument arrete le
 * script sans rien faire (une faute de frappe sur "dry-run" ne lance jamais
 * la migration reelle).
 *
 * Compatibilite requise : PHP 7.4 et PHP 8.x (plancher de la prod : 8.3).
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	// Usage : wp eval-file <script> [annuler] [dry-run] - voir le docblock.
	// En acces web direct, reponse muette pour ne rien reveler du fichier.
	http_response_code( 404 );
	exit( 1 );
}

// Bibliotheque commune des scripts CLI du theme.
require_once __DIR__ . '/commun.php';

// ---------------------------------------------------------------------------
// Parametres (questions client, valeur par defaut = situation actuelle).
// ---------------------------------------------------------------------------

if ( ! defined( 'DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES' ) ) {
	define( 'DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES', false );
}
if ( ! defined( 'DITL_WPML_LEGALES_VERS_PIED' ) ) {
	define( 'DITL_WPML_LEGALES_VERS_PIED', false );
}
if ( ! defined( 'DITL_WPML_RENOMMER_ACCUEIL_FR' ) ) {
	define( 'DITL_WPML_RENOMMER_ACCUEIL_FR', false );
}

// Nouveau titre de la page d'accueil francaise (si le parametre est actif).
$ditl_mig_titre_accueil_fr = 'Accueil';

// ---------------------------------------------------------------------------
// Lecture des arguments.
// ---------------------------------------------------------------------------

// Tout argument inconnu arrete le script : une faute de frappe sur
// "dry-run" ne doit jamais declencher la migration reelle.
$ditl_forcer = false;
foreach ( (array) $args as $ditl_arg ) {
	if ( in_array( $ditl_arg, array( 'forcer', '--forcer' ), true ) ) {
		$ditl_forcer = true;
	} elseif ( ! in_array( $ditl_arg, array( 'dry-run', '--dry-run', 'annuler', '--annuler' ), true ) ) {
		WP_CLI::error( sprintf( 'Argument inconnu : %s (attendus : dry-run, annuler, forcer).', $ditl_arg ) );
	}
}

$ditl_modes   = ditl_cli_lire_modes( $args );
$ditl_dry_run = $ditl_modes['dry_run'];
$ditl_annuler = $ditl_modes['annuler'];

if ( $ditl_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

// ---------------------------------------------------------------------------
// Tables de correspondance (rapport de phase A, sections 2.2 a 2.6).
// ---------------------------------------------------------------------------

// Codes de langue Polylang -> codes WPML (portugais : pt-pt, URL /pt/).
$ditl_mig_codes = array(
	'fr' => 'fr',
	'en' => 'en',
	'pt' => 'pt-pt',
	'es' => 'es',
	'de' => 'de',
);

// Pages : un groupe par ligne de la table 2.2. Cle de langue = langue CIBLE
// du groupe (code Polylang) ; valeur = array( ID, slug, langue Polylang
// actuelle ). Les deux pages mal classees figurent a leur place cible, avec
// leur langue Polylang actuelle (voir DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES).
$ditl_mig_pages = array(
	'Accueil'                => array(
		'en' => array( 3035, 'home-eng', 'en' ),
		'fr' => array( 3075, 'accueil', 'fr' ),
		'pt' => array( 3094, 'pagina-inicial', 'pt' ),
		'es' => array( 3150, 'pagina-de-inicio', 'es' ),
		'de' => array( 3159, 'homepage-de', 'de' ),
	),
	'Projet'                 => array(
		'en' => array( 3167, 'ditl-project-3', 'en' ),
		'fr' => array( 1924, 'le-projet-ditl', 'fr' ),
		'pt' => array( 3104, 'projeto-ditl', 'pt' ),
		'es' => array( 3132, 'proyecto-ditl', 'pt' ),
		'de' => array( 2593, 'ditl-projekt', 'de' ),
	),
	'Partenaires'            => array(
		'en' => array( 3169, 'partners', 'en' ),
		'fr' => array( 2420, 'partenaires', 'fr' ),
		'pt' => array( 3109, 'parceiros', 'pt' ),
		'es' => array( 3135, 'socios', 'es' ),
		'de' => array( 2601, 'partner-2', 'de' ),
	),
	'Resultats'              => array(
		'en' => array( 3171, 'results', 'en' ),
		'fr' => array( 3538, 'resultat', 'fr' ),
		'pt' => array( 3114, 'resultados-obtidos', 'pt' ),
		'es' => array( 3137, 'resultados', 'es' ),
		'de' => array( 2591, 'befund', 'de' ),
	),
	'Actualites'             => array(
		'en' => array( 2589, 'news', 'en' ),
		'fr' => array( 1927, 'actualite', 'fr' ),
		'pt' => array( 3120, 'noticias', 'pt' ),
		'es' => array( 3139, 'noticias-sp', 'es' ),
		'de' => array( 3173, 'nachrichten', 'de' ),
	),
	'Contact'                => array(
		'en' => array( 2595, 'contact-us', 'en' ),
		'fr' => array( 16, 'contact', 'fr' ),
		'pt' => array( 3122, 'contato', 'pt' ),
		'es' => array( 3142, 'contacto', 'es' ),
		'de' => array( 3175, 'kontakt', 'de' ),
	),
	'Livrable 1'             => array(
		'en' => array( 4108, 'deliverable-1', 'en' ),
		'fr' => array( 1852, 'livrable-1', 'fr' ),
		'pt' => array( 4115, 'entregavel-1', 'pt' ),
		'es' => array( 4113, 'entregable-1', 'es' ),
		'de' => array( 4111, 'produkt-1', 'de' ),
	),
	'Livrable 2'             => array(
		'en' => array( 4117, 'deliverable-2', 'en' ),
		'fr' => array( 1854, 'livrable-2', 'fr' ),
		'pt' => array( 4123, 'entregavel-2', 'pt' ),
		'es' => array( 4121, 'entregable-2', 'es' ),
		'de' => array( 4119, 'produkt-2', 'es' ),
	),
	'E-learning (livrable 3)' => array(
		'en' => array( 4137, 'deliverable-3', 'en' ),
		'fr' => array( 1856, 'livrable-3', 'fr' ),
		'pt' => array( 4143, 'entregavel-3', 'pt' ),
		'es' => array( 4141, 'entregable-3', 'es' ),
		'de' => array( 4139, 'produkt-3', 'de' ),
	),
	'Livrable 4'             => array(
		'en' => array( 4147, 'deliverable-4', 'en' ),
		'fr' => array( 1858, 'livrable-4', 'fr' ),
		'pt' => array( 4153, 'entregavel-4', 'pt' ),
		'es' => array( 4151, 'entregable-4', 'es' ),
		'de' => array( 4149, 'produkt-4', 'de' ),
	),
	'Mentions legales'       => array(
		'en' => array( 2597, 'legal', 'en' ),
		'fr' => array( 2256, 'mentions-legales', 'fr' ),
	),
	'Confidentialite'        => array(
		'en' => array( 2599, 'confidential-policy', 'en' ),
		'fr' => array( 3, 'politique-de-confidentialite', 'fr' ),
	),
	'Accessibilite'          => array(
		'en' => array( 5875, 'accessibility', 'en' ),
		'fr' => array( 5874, 'accessibilite', 'fr' ),
	),
	'Boite a outils'         => array(
		'en' => array( 5882, 'toolbox', 'en' ),
		'fr' => array( 5881, 'boite-a-outils', 'fr' ),
	),
);

// Pages isolees (aucune traduction) : array( ID, slug, langue Polylang ).
$ditl_mig_pages_isolees = array(
	array( 6252, 'reglementation', 'fr' ),
	array( 4911, 'legal-notices', 'en' ),
	array( 4913, 'privacy-policy', 'en' ),
	array( 4915, 'cookie-settings', 'en' ),
	array( 3004, 'ditl-project-2', 'en' ),
);

// Articles : table 2.3, colonnes en, fr, pt, es, de (0 = absent). Les
// groupes 18 et 19 sont completes par les articles isoles par Polylang
// (5339, 5341, 5343, 5721 : IDs consecutifs, slugs traduits du meme titre).
$ditl_mig_articles = array(
	array( 4975, 5017, 5023, 5020, 5026 ),
	array( 5031, 5036, 5040, 5038, 5042 ),
	array( 5044, 5047, 5052, 5049, 5054 ),
	array( 5056, 5059, 5063, 5061, 5065 ),
	array( 5067, 5070, 5074, 5072, 5076 ),
	array( 5078, 5084, 5088, 5086, 5090 ),
	array( 5092, 5095, 5097, 5099, 5101 ),
	array( 5103, 5105, 5112, 5108, 5114 ),
	array( 5117, 5124, 5128, 5126, 5130 ),
	array( 5133, 5136, 5140, 5138, 5142 ),
	array( 5182, 5185, 5190, 5188, 5192 ),
	array( 5195, 5200, 5206, 5202, 5204 ),
	array( 5209, 5212, 5216, 5214, 5218 ),
	array( 5245, 5258, 5268, 5263, 5273 ),
	array( 5279, 5282, 5286, 5284, 5288 ),
	array( 5290, 5293, 5297, 5295, 5299 ),
	array( 5303, 5306, 5310, 5308, 5312 ),
	array( 5334, 5337, 5341, 5339, 5343 ),
	array( 5665, 5703, 5715, 5721, 5709 ),
	array( 5739, 5742, 5747, 5749, 5760 ),
);

// Articles isoles : array( ID, slug, langue Polylang ). 5660 = brouillon de
// test prive "X".
$ditl_mig_articles_isoles = array(
	array( 5660, 'x', 'en' ),
);

// Types dont la langue est reprise telle quelle (aucun groupe Polylang
// attendu ; un groupe trouve = arret, table a completer).
$ditl_mig_types_isoles = array( 'wp_block', 'ditl_ressource', 'ditl_reglementation' );

// Termes : groupes lus dans les descriptions Polylang. Attendus par
// taxonomie (phase A, 2.5) : array( groupes de 2 termes ou plus, termes ).
$ditl_mig_termes_attendus = array(
	'category'               => array( 1, 5 ),
	'post_tag'               => array( 0, 0 ),
	'ditl_metier'            => array( 8, 40 ),
	'ditl_aptitude'          => array( 15, 75 ),
	'ditl_environnement'     => array( 8, 40 ),
	'ditl_type_compensation' => array( 4, 20 ),
	'ditl_sous_type'         => array( 1, 5 ),
	'ditl_poste'             => array( 0, 0 ),
);

// Menus (table 1.4). Valeur = array( term_id, slug ) ; 'copie' = copie du
// menu 75 creee par le script.
$ditl_mig_menus = array(
	'Menus principaux' => array(
		'en' => array( 34, 'main-menu-english' ),
		'fr' => array( 55, 'main-menu-francai' ),
		'pt' => array( 62, 'main-menu-portugais' ),
		'es' => array( 68, 'main-menu-espagnol' ),
		'de' => array( 74, 'main-menu-allemand' ),
	),
	'Pieds de page'    => array(
		'en' => array( 76, 'main-footer' ),
		'fr' => array( 5, 'footer' ),
		'pt' => array( 75, 'english-footer' ),
		'es' => 'copie',
		'de' => 'copie',
	),
);

// Menus non affectes (residus) : array( term_id, slug, langue ).
$ditl_mig_menus_isoles = array(
	array( 35, 'footer-english', 'en' ),
	array( 51, 'main-menu-de', 'de' ),
	array( 52, 'footer-de', 'de' ),
);

// Menu copie pour es et de, et nom des copies (un nom de menu est unique).
$ditl_mig_menu_modele      = 75;
$ditl_mig_menu_copie_noms  = array(
	'es' => 'English Footer (es)',
	'de' => 'English Footer (de)',
);

// Emplacements attendus : menu de la langue par defaut (WPML sert la
// traduction liee dans les autres langues).
$ditl_mig_emplacements = array(
	'primary'     => 34,
	'footer_menu' => 76,
);

// Option de sauvegarde de l'etat d'avant (mode annuler).
$ditl_mig_option = 'ditl_wpml_migration_avant';

// ---------------------------------------------------------------------------
// Controles prealables (aucune ecriture).
// ---------------------------------------------------------------------------

if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if ( is_plugin_active( 'polylang/polylang.php' ) || defined( 'POLYLANG_VERSION' ) ) {
	WP_CLI::error( 'Polylang est actif : le desactiver avant WPML (jamais les deux ensemble).' );
}

global $sitepress, $wpdb;

if ( ! defined( 'ICL_SITEPRESS_VERSION' ) || ! is_object( $sitepress ) ) {
	WP_CLI::error( 'WPML n\'est pas charge : activer et configurer WPML (cli/configurer-wpml.php) avant ce script.' );
}
if ( ! $sitepress->get_setting( 'setup_complete' ) ) {
	WP_CLI::error( 'Installation de WPML non terminee : jouer cli/configurer-wpml.php avant ce script.' );
}
if ( 'en' !== $sitepress->get_default_language() ) {
	WP_CLI::error( sprintf( 'Langue par defaut WPML = "%s" au lieu de "en".', $sitepress->get_default_language() ) );
}
$ditl_mig_actives = array_keys( (array) $sitepress->get_active_languages() );
foreach ( $ditl_mig_codes as $ditl_code_wpml ) {
	if ( ! in_array( $ditl_code_wpml, $ditl_mig_actives, true ) ) {
		WP_CLI::error( sprintf( 'Langue WPML "%s" inactive : configuration du lot 1 a rejouer.', $ditl_code_wpml ) );
	}
}

WP_CLI::log( sprintf( 'WPML %s. Parametres : reclasser 3132/4119 = %s ; pages legales vers le pied = %s ; renommer "Accueil-test" = %s.', ICL_SITEPRESS_VERSION, DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES ? 'oui' : 'non', DITL_WPML_LEGALES_VERS_PIED ? 'oui' : 'non', DITL_WPML_RENOMMER_ACCUEIL_FR ? 'oui' : 'non' ) );

// Compteur d'ecritures effectives (idempotence : rejeu = zero ecriture).
$ditl_ecritures = 0;

// ---------------------------------------------------------------------------
// Outils locaux.
// ---------------------------------------------------------------------------

if ( ! function_exists( 'ditl_mig_ligne' ) ) {
	/**
	 * Ligne wp_icl_translations d'un element.
	 *
	 * @param string $type Type d'element WPML (post_page, tax_category...).
	 * @param int    $id   ID de l'element (term_taxonomy_id pour un terme).
	 * @return object|null
	 */
	function ditl_mig_ligne( $type, $id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( "SELECT translation_id, element_type, element_id, trid, language_code, source_language_code FROM {$wpdb->prefix}icl_translations WHERE element_type = %s AND element_id = %d", $type, $id ) );
	}
}

if ( ! function_exists( 'ditl_mig_lignes_trid' ) ) {
	/**
	 * Lignes d'un groupe de traduction WPML.
	 *
	 * @param int $trid Groupe.
	 * @return object[]
	 */
	function ditl_mig_lignes_trid( $trid ) {
		global $wpdb;

		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT translation_id, element_type, element_id, trid, language_code, source_language_code FROM {$wpdb->prefix}icl_translations WHERE trid = %d", $trid ) );
	}
}

if ( ! function_exists( 'ditl_mig_poser' ) ) {
	/**
	 * Pose la langue et le groupe d'un element par l'API publique de WPML.
	 *
	 * @param string   $type   Type d'element WPML.
	 * @param int      $id     ID de l'element.
	 * @param int|null $trid   Groupe cible (null = nouveau groupe a lui seul).
	 * @param string   $langue Code WPML.
	 * @param string   $source Code de la langue source (null = original).
	 */
	function ditl_mig_poser( $type, $id, $trid, $langue, $source ) {
		do_action(
			'wpml_set_element_language_details',
			array(
				'element_id'           => (int) $id,
				'element_type'         => $type,
				'trid'                 => $trid ? (int) $trid : null,
				'language_code'        => $langue,
				'source_language_code' => $source,
			)
		);
	}
}

if ( ! function_exists( 'ditl_mig_source' ) ) {
	/**
	 * Langue source d'un groupe : anglais si present, sinon premiere langue.
	 *
	 * @param array $membres Membres { code WPML => ID }.
	 * @return string Code WPML.
	 */
	function ditl_mig_source( $membres ) {
		if ( isset( $membres['en'] ) ) {
			return 'en';
		}
		$codes = array_keys( $membres );

		return (string) reset( $codes );
	}
}

if ( ! function_exists( 'ditl_mig_ecarts_groupe' ) ) {
	/**
	 * Liste les membres d'un groupe cible qui ne sont pas conformes dans
	 * wp_icl_translations (langue, groupe, langue source, membres etrangers).
	 *
	 * @param array $groupe { type, membres { code => ID } }.
	 * @return string[] Descriptions des ecarts (vide = conforme).
	 */
	function ditl_mig_ecarts_groupe( $groupe ) {
		$ecarts  = array();
		$type    = $groupe['type'];
		$membres = $groupe['membres'];
		$src     = ditl_mig_source( $membres );
		$ligne_s = ditl_mig_ligne( $type, $membres[ $src ] );

		if ( ! $ligne_s ) {
			return array( sprintf( '%d sans ligne WPML', $membres[ $src ] ) );
		}
		if ( $ligne_s->language_code !== $src || null !== $ligne_s->source_language_code ) {
			$ecarts[] = sprintf( '%d (source) : %s/%s -> %s/original', $membres[ $src ], $ligne_s->language_code, null === $ligne_s->source_language_code ? 'original' : $ligne_s->source_language_code, $src );
		}

		$attendus = array();
		foreach ( $membres as $code => $id ) {
			$attendus[ $type . ':' . $id ] = $code;
		}
		foreach ( ditl_mig_lignes_trid( $ligne_s->trid ) as $ligne ) {
			if ( ! isset( $attendus[ $ligne->element_type . ':' . $ligne->element_id ] ) ) {
				$ecarts[] = sprintf( 'element etranger dans le groupe : %s %s (%s)', $ligne->element_type, null === $ligne->element_id ? '(vide)' : $ligne->element_id, $ligne->language_code );
			}
		}

		foreach ( $membres as $code => $id ) {
			if ( $code === $src ) {
				continue;
			}
			$ligne = ditl_mig_ligne( $type, $id );
			if ( ! $ligne ) {
				$ecarts[] = sprintf( '%d sans ligne WPML', $id );
				continue;
			}
			if ( (int) $ligne->trid !== (int) $ligne_s->trid || $ligne->language_code !== $code || $ligne->source_language_code !== $src ) {
				$ecarts[] = sprintf( '%d : %s -> %s (source %s)', $id, $ligne->language_code . ( (int) $ligne->trid === (int) $ligne_s->trid ? '' : ', autre groupe' ), $code, $src );
			}
		}

		return $ecarts;
	}
}

if ( ! function_exists( 'ditl_mig_appliquer_groupe' ) ) {
	/**
	 * Rend un groupe conforme (langues, groupe unique, langue source).
	 *
	 * 1. Detache (nouveau groupe a lui seul) tout membre dont le groupe
	 *    actuel contient un element etranger au groupe cible.
	 * 2. Source : langue et statut d'original.
	 * 3. Autres membres : groupe de la source, langue, langue source. Un
	 *    element qui occupe deja la langue cible dans le groupe est detache
	 *    avant (sinon WPML supprimerait sa ligne, "orphan").
	 *
	 * @param array $groupe { type, membres { code => ID } }.
	 * @return int Nombre d'appels d'ecriture.
	 */
	function ditl_mig_appliquer_groupe( $groupe ) {
		$ecritures = 0;
		$type      = $groupe['type'];
		$membres   = $groupe['membres'];
		$src       = ditl_mig_source( $membres );
		$attendus  = array();
		foreach ( $membres as $id ) {
			$attendus[ (int) $id ] = true;
		}

		// 1. Detachement des membres pris dans un groupe etranger.
		foreach ( $membres as $code => $id ) {
			$ligne = ditl_mig_ligne( $type, $id );
			if ( ! $ligne ) {
				ditl_mig_poser( $type, $id, null, $code, null );
				++$ecritures;
				continue;
			}
			foreach ( ditl_mig_lignes_trid( $ligne->trid ) as $autre ) {
				if ( $autre->element_type !== $type || ! isset( $attendus[ (int) $autre->element_id ] ) ) {
					ditl_mig_poser( $type, $id, null, $ligne->language_code, null );
					++$ecritures;
					break;
				}
			}
		}

		// 2. Source.
		$ligne_s = ditl_mig_ligne( $type, $membres[ $src ] );
		if ( null !== $ligne_s->source_language_code ) {
			ditl_mig_poser( $type, $membres[ $src ], null, $src, null );
			++$ecritures;
		} elseif ( $ligne_s->language_code !== $src ) {
			ditl_mig_poser( $type, $membres[ $src ], $ligne_s->trid, $src, null );
			++$ecritures;
		}
		$ligne_s = ditl_mig_ligne( $type, $membres[ $src ] );
		if ( ! $ligne_s ) {
			WP_CLI::error( sprintf( 'Ligne WPML absente pour %s %d (source) : arret.', $type, $membres[ $src ] ) );
		}
		$trid = (int) $ligne_s->trid;

		// 3. Traductions.
		foreach ( $membres as $code => $id ) {
			if ( $code === $src ) {
				continue;
			}
			$ligne = ditl_mig_ligne( $type, $id );
			if ( ! $ligne ) {
				WP_CLI::error( sprintf( 'Ligne WPML absente pour %s %d : arret.', $type, $id ) );
			}
			if ( (int) $ligne->trid === $trid && $ligne->language_code === $code && $ligne->source_language_code === $src ) {
				continue;
			}
			foreach ( ditl_mig_lignes_trid( $trid ) as $occupant ) {
				if ( $occupant->language_code === $code && (int) $occupant->element_id !== (int) $id ) {
					ditl_mig_poser( $occupant->element_type, $occupant->element_id, null, $occupant->language_code, null );
					++$ecritures;
				}
			}
			ditl_mig_poser( $type, $id, $trid, $code, $src );
			++$ecritures;
		}

		return $ecritures;
	}
}

if ( ! function_exists( 'ditl_mig_vider_caches' ) ) {
	/**
	 * Vide les caches de WPML et de WordPress apres ecriture.
	 */
	function ditl_mig_vider_caches() {
		if ( function_exists( 'icl_cache_clear' ) ) {
			icl_cache_clear();
		}
		if ( class_exists( 'WPML_Set_Language' ) && method_exists( 'WPML_Set_Language', 'flush_element_language_details_cache' ) ) {
			WPML_Set_Language::flush_element_language_details_cache();
		}
		wp_cache_flush();
	}
}

if ( ! function_exists( 'ditl_mig_photo' ) ) {
	/**
	 * Photographie des donnees que la migration ne doit pas modifier :
	 * postmeta et lignes wp_posts des types concernes, termmeta, termes
	 * (nom, slug, description, parent ; hors compteur).
	 *
	 * @param string[] $types Types de contenus.
	 * @return array
	 */
	function ditl_mig_photo( $types ) {
		global $wpdb;

		$places = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$photo  = array(
			'postmeta' => array(),
			'termmeta' => array(),
			'posts'    => array(),
			'termes'   => array(),
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $places = marqueurs %s generes, valeurs preparees.
		$lignes = $wpdb->get_results( $wpdb->prepare( "SELECT m.meta_id, m.post_id, m.meta_key, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE p.post_type IN ( {$places} )", $types ), ARRAY_A );
		foreach ( (array) $lignes as $ligne ) {
			$photo['postmeta'][ (int) $ligne['meta_id'] ] = $ligne;
		}
		$lignes = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE post_type IN ( {$places} )", $types ), ARRAY_A );
		// phpcs:enable
		foreach ( (array) $lignes as $ligne ) {
			$photo['posts'][ (int) $ligne['ID'] ] = md5( serialize( $ligne ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- empreinte locale.
		}
		$lignes = $wpdb->get_results( "SELECT meta_id, term_id, meta_key, meta_value FROM {$wpdb->termmeta}", ARRAY_A );
		foreach ( (array) $lignes as $ligne ) {
			$photo['termmeta'][ (int) $ligne['meta_id'] ] = $ligne;
		}
		$lignes = $wpdb->get_results( "SELECT tt.term_taxonomy_id, tt.taxonomy, tt.description, tt.parent, t.name, t.slug, t.term_group FROM {$wpdb->term_taxonomy} tt JOIN {$wpdb->terms} t ON t.term_id = tt.term_id", ARRAY_A );
		foreach ( (array) $lignes as $ligne ) {
			$photo['termes'][ (int) $ligne['term_taxonomy_id'] ] = md5( serialize( $ligne ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- empreinte locale.
		}

		return $photo;
	}
}

if ( ! function_exists( 'ditl_mig_diff' ) ) {
	/**
	 * Compare deux photographies, hors elements attendus.
	 *
	 * @param array $avant           Photo d'avant.
	 * @param array $apres           Photo d'apres.
	 * @param int[] $posts_attendus  IDs de contenus crees/supprimes/modifies a dessein.
	 * @param int[] $termes_attendus term_taxonomy_id crees/supprimes a dessein.
	 * @return array { postmeta { ajout, suppr, modif }, termmeta {...}, posts [], termes [], attendus }
	 */
	function ditl_mig_diff( $avant, $apres, $posts_attendus, $termes_attendus ) {
		$attendus_p = array_flip( array_map( 'intval', $posts_attendus ) );
		$attendus_t = array_flip( array_map( 'intval', $termes_attendus ) );
		$diff       = array(
			'postmeta' => array( 'ajout' => array(), 'suppr' => array(), 'modif' => array() ),
			'termmeta' => array( 'ajout' => array(), 'suppr' => array(), 'modif' => array() ),
			'posts'    => array(),
			'termes'   => array(),
			'attendus' => 0,
		);

		foreach ( array( 'postmeta' => 'post_id', 'termmeta' => 'term_id' ) as $table => $cle ) {
			foreach ( $avant[ $table ] as $meta_id => $ligne ) {
				if ( 'postmeta' === $table && isset( $attendus_p[ (int) $ligne[ $cle ] ] ) ) {
					if ( ! isset( $apres[ $table ][ $meta_id ] ) || $apres[ $table ][ $meta_id ] !== $ligne ) {
						++$diff['attendus'];
					}
					continue;
				}
				if ( ! isset( $apres[ $table ][ $meta_id ] ) ) {
					$diff[ $table ]['suppr'][ $meta_id ] = $ligne;
				} elseif ( $apres[ $table ][ $meta_id ] !== $ligne ) {
					$diff[ $table ]['modif'][ $meta_id ] = $ligne;
				}
			}
			foreach ( $apres[ $table ] as $meta_id => $ligne ) {
				if ( isset( $avant[ $table ][ $meta_id ] ) ) {
					continue;
				}
				if ( 'postmeta' === $table && isset( $attendus_p[ (int) $ligne[ $cle ] ] ) ) {
					++$diff['attendus'];
					continue;
				}
				$diff[ $table ]['ajout'][ $meta_id ] = $ligne;
			}
		}

		foreach ( array( 'posts' => $attendus_p, 'termes' => $attendus_t ) as $table => $attendus ) {
			$ids = array_unique( array_merge( array_keys( $avant[ $table ] ), array_keys( $apres[ $table ] ) ) );
			foreach ( $ids as $id ) {
				$a = isset( $avant[ $table ][ $id ] ) ? $avant[ $table ][ $id ] : null;
				$b = isset( $apres[ $table ][ $id ] ) ? $apres[ $table ][ $id ] : null;
				if ( $a === $b ) {
					continue;
				}
				if ( isset( $attendus[ (int) $id ] ) ) {
					++$diff['attendus'];
					continue;
				}
				$diff[ $table ][] = (int) $id;
			}
		}

		return $diff;
	}
}

if ( ! function_exists( 'ditl_mig_total_diff' ) ) {
	/**
	 * Nombre de differences non attendues d'un diff.
	 *
	 * @param array $diff Resultat de ditl_mig_diff().
	 * @return int
	 */
	function ditl_mig_total_diff( $diff ) {
		$total = count( $diff['posts'] ) + count( $diff['termes'] );
		foreach ( array( 'postmeta', 'termmeta' ) as $table ) {
			foreach ( $diff[ $table ] as $lignes ) {
				$total += count( $lignes );
			}
		}

		return $total;
	}
}

if ( ! function_exists( 'ditl_mig_rapport_diff' ) ) {
	/**
	 * Affiche un diff (compteurs, puis detail des metas concernees).
	 *
	 * @param array  $diff    Resultat de ditl_mig_diff().
	 * @param string $libelle Libelle de la mesure.
	 */
	function ditl_mig_rapport_diff( $diff, $libelle ) {
		WP_CLI::log(
			sprintf(
				'  %s : postmeta +%d -%d ~%d ; termmeta +%d -%d ~%d ; lignes wp_posts %d ; termes %d ; differences attendues (elements de menu supprimes/crees, titre parametre) %d.',
				$libelle,
				count( $diff['postmeta']['ajout'] ),
				count( $diff['postmeta']['suppr'] ),
				count( $diff['postmeta']['modif'] ),
				count( $diff['termmeta']['ajout'] ),
				count( $diff['termmeta']['suppr'] ),
				count( $diff['termmeta']['modif'] ),
				count( $diff['posts'] ),
				count( $diff['termes'] ),
				$diff['attendus']
			)
		);
		foreach ( array( 'postmeta' => 'post_id', 'termmeta' => 'term_id' ) as $table => $cle ) {
			foreach ( array( 'ajout' => '+', 'suppr' => '-', 'modif' => '~' ) as $nature => $signe ) {
				foreach ( $diff[ $table ][ $nature ] as $meta_id => $ligne ) {
					WP_CLI::log( sprintf( '    %s %s %d %s (meta_id %d)', $signe, $table, $ligne[ $cle ], $ligne['meta_key'], $meta_id ) );
				}
			}
		}
		foreach ( array( 'posts', 'termes' ) as $table ) {
			if ( $diff[ $table ] ) {
				WP_CLI::log( sprintf( '    %s modifies : %s', $table, implode( ', ', $diff[ $table ] ) ) );
			}
		}
	}
}

if ( ! function_exists( 'ditl_mig_restaurer_metas' ) ) {
	/**
	 * Restaure les metas d'un diff a leur valeur d'avant (memes meta_id).
	 *
	 * @param array $diff Resultat de ditl_mig_diff().
	 * @return int Nombre d'ecritures.
	 */
	function ditl_mig_restaurer_metas( $diff ) {
		global $wpdb;

		$ecritures = 0;
		$tables    = array(
			'postmeta' => array( $wpdb->postmeta, 'post_id', 'post' ),
			'termmeta' => array( $wpdb->termmeta, 'term_id', 'term' ),
		);
		foreach ( $tables as $nom => $def ) {
			foreach ( $diff[ $nom ]['ajout'] as $meta_id => $ligne ) {
				$wpdb->delete( $def[0], array( 'meta_id' => $meta_id ), array( '%d' ) );
				wp_cache_delete( $ligne[ $def[1] ], $def[2] . '_meta' );
				++$ecritures;
			}
			foreach ( array_merge( $diff[ $nom ]['suppr'], $diff[ $nom ]['modif'] ) as $ligne ) {
				$wpdb->replace( $def[0], $ligne, array( '%d', '%d', '%s', '%s' ) );
				wp_cache_delete( $ligne[ $def[1] ], $def[2] . '_meta' );
				++$ecritures;
			}
		}

		return $ecritures;
	}
}

if ( ! function_exists( 'ditl_mig_menu_tt' ) ) {
	/**
	 * term_taxonomy_id d'un menu (nav_menu) a partir de son term_id.
	 *
	 * @param int $term_id term_id du menu.
	 * @return int 0 si absent.
	 */
	function ditl_mig_menu_tt( $term_id ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = 'nav_menu'", $term_id ) );
	}
}

if ( ! function_exists( 'ditl_mig_elements_menu' ) ) {
	/**
	 * IDs des elements d'un menu (tous statuts), tries par ordre.
	 *
	 * @param int $tt_id term_taxonomy_id du menu.
	 * @return int[]
	 */
	function ditl_mig_elements_menu( $tt_id ) {
		global $wpdb;

		return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID WHERE tr.term_taxonomy_id = %d AND p.post_type = 'nav_menu_item' ORDER BY p.menu_order, p.ID", $tt_id ) ) );
	}
}

if ( ! function_exists( 'ditl_mig_menu_par_nom' ) ) {
	/**
	 * term_id d'un menu par son nom exact (SQL brut : les filtres de WPML
	 * sur get_terms ne s'appliquent pas).
	 *
	 * @param string $nom Nom du menu.
	 * @return int 0 si absent.
	 */
	function ditl_mig_menu_par_nom( $nom ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT t.term_id FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'nav_menu' AND t.name = %s", $nom ) );
	}
}

if ( ! function_exists( 'ditl_mig_crochet_menus_wpml' ) ) {
	/**
	 * Retire ou remet un crochet de la gestion des menus de WPML
	 * (WPML_Nav_Menu_Actions) :
	 * - wp_update_nav_menu_item : RETIRE d'un menu tout element qui pointe
	 *   vers un contenu d'une autre langue que le menu ; il viderait les
	 *   copies es/de du menu 75, dont les liens pointent volontairement vers
	 *   les pages anglaises (iso Polylang) ;
	 * - pre_update_option_theme_mods_<theme> : a chaque enregistrement des
	 *   reglages du theme (wp_delete_nav_menu en fait un), remplace TOUS les
	 *   menus des emplacements par leur equivalent anglais, cles de Polylang
	 *   (primary___fr...) comprises ; il empecherait la remise a l'identique.
	 *
	 * @param bool   $retirer True pour retirer, false pour remettre.
	 * @param array  $retenus Crochets retires (rendu par l'appel de retrait).
	 * @param string $crochet Nom du crochet.
	 * @return array Crochets retires.
	 */
	function ditl_mig_crochet_menus_wpml( $retirer, $retenus = array(), $crochet = 'wp_update_nav_menu_item' ) {
		global $wp_filter;

		if ( ! $retirer ) {
			foreach ( $retenus as $rappel ) {
				add_filter( $rappel[2], $rappel[0], $rappel[1], $rappel[3] );
			}

			return array();
		}

		$retires = array();
		if ( isset( $wp_filter[ $crochet ] ) ) {
			foreach ( $wp_filter[ $crochet ]->callbacks as $priorite => $rappels ) {
				foreach ( $rappels as $rappel ) {
					if ( is_array( $rappel['function'] ) && is_object( $rappel['function'][0] ) && $rappel['function'][0] instanceof WPML_Nav_Menu_Actions ) {
						$retires[] = array( $rappel['function'], $priorite, $crochet, (int) $rappel['accepted_args'] );
					}
				}
			}
		}
		foreach ( $retires as $rappel ) {
			remove_filter( $crochet, $rappel[0], $rappel[1] );
		}

		return $retires;
	}
}

// ---------------------------------------------------------------------------
// Perimetre : types et taxonomies traduits, types d'elements WPML.
// ---------------------------------------------------------------------------

$ditl_mig_types_contenus = array( 'page', 'post', 'wp_block', 'ditl_ressource', 'ditl_reglementation' );
$ditl_mig_types_photo    = array_merge( $ditl_mig_types_contenus, array( 'nav_menu_item' ) );
$ditl_mig_types_elements = array( 'post_nav_menu_item', 'tax_nav_menu' );
foreach ( $ditl_mig_types_contenus as $ditl_type ) {
	$ditl_mig_types_elements[] = 'post_' . $ditl_type;
}
foreach ( array_keys( $ditl_mig_termes_attendus ) as $ditl_tax ) {
	$ditl_mig_types_elements[] = 'tax_' . $ditl_tax;
}

// ===========================================================================
// MODE ANNULER.
// ===========================================================================

if ( $ditl_annuler ) {
	WP_CLI::log( '--- Annulation : retour aux langues et liaisons d\'avant la migration ---' );

	$ditl_avant = get_option( $ditl_mig_option );
	if ( ! is_array( $ditl_avant ) || empty( $ditl_avant['icl'] ) ) {
		WP_CLI::log( '  Aucune sauvegarde (option ' . $ditl_mig_option . ' absente) : rien a annuler.' );
		WP_CLI::success( '0 ecriture.' );
		return;
	}

	WP_CLI::log( sprintf( '  Sauvegarde du %s : %d lignes wp_icl_translations.', $ditl_avant['date'], count( $ditl_avant['icl'] ) ) );

	// Controle prealable 1 : collisions sur la cle unique (trid, langue).
	// Une ligne creee depuis la migration (traduction ajoutee par l'AFT) peut
	// occuper la place d'une ligne a remettre : l'annulation echouerait.
	$ditl_sauves = array();
	foreach ( $ditl_avant['icl'] as $ditl_sauve ) {
		$ditl_sauves[ $ditl_sauve[1] . ':' . $ditl_sauve[2] ] = true;
	}
	$ditl_collisions = array();
	foreach ( $ditl_avant['icl'] as $ditl_sauve ) {
		$ditl_occupants = $wpdb->get_results( $wpdb->prepare( "SELECT element_type, element_id FROM {$wpdb->prefix}icl_translations WHERE trid = %d AND language_code = %s", $ditl_sauve[3], $ditl_sauve[4] ) );
		foreach ( (array) $ditl_occupants as $ditl_occ ) {
			$ditl_cle = $ditl_occ->element_type . ':' . (int) $ditl_occ->element_id;
			if ( ! isset( $ditl_sauves[ $ditl_cle ] ) ) {
				$ditl_collisions[] = sprintf( '%s (groupe %d, %s)', $ditl_cle, $ditl_sauve[3], $ditl_sauve[4] );
			}
		}
	}
	if ( $ditl_collisions ) {
		WP_CLI::error( sprintf( 'Annulation impossible sans perte : %d element(s) cree(s) depuis la migration occupent la place de liaisons a remettre : %s. Traiter ces elements a la main (ou restaurer la sauvegarde de base) avant d\'annuler.', count( $ditl_collisions ), implode( ', ', array_slice( array_unique( $ditl_collisions ), 0, 20 ) ) ) );
	}

	// Controle prealable 2 : contenus crees depuis la migration (ils perdent
	// leur langue WPML a l'annulation). Refus sauf argument "forcer".
	$ditl_depuis = gmdate( 'Y-m-d H:i:s', strtotime( $ditl_avant['date'] ) );
	$ditl_places = implode( ', ', array_fill( 0, count( $ditl_mig_types_contenus ), '%s' ) );
	$ditl_nouveaux = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ( {$ditl_places} ) AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' ) AND post_date_gmt > %s", array_merge( $ditl_mig_types_contenus, array( $ditl_depuis ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- marqueurs generes.
	if ( $ditl_nouveaux > 0 ) {
		if ( ! $ditl_forcer ) {
			WP_CLI::error( sprintf( '%d contenu(s) cree(s) depuis la migration (%s UTC) : l\'annulation leur retirerait leur langue. Relancer avec "forcer" en connaissance de cause, ou restaurer la sauvegarde de base.', $ditl_nouveaux, $ditl_depuis ) );
		}
		WP_CLI::warning( sprintf( '%d contenu(s) cree(s) depuis la migration : annulation forcee.', $ditl_nouveaux ) );
	}

	$ditl_photo_avant = $ditl_dry_run ? null : ditl_mig_photo( $ditl_mig_types_photo );
	$ditl_attendus_p  = array();
	$ditl_attendus_t  = array();

	// La suppression d'un menu enregistre les emplacements du theme : sans
	// ce retrait, WPML y remplacerait tous les menus par leur equivalent
	// anglais (voir ditl_mig_crochet_menus_wpml).
	$ditl_option_mods  = 'theme_mods_' . get_option( 'stylesheet' );
	$ditl_retires_mods = $ditl_dry_run ? array() : ditl_mig_crochet_menus_wpml( true, array(), 'pre_update_option_' . $ditl_option_mods );

	// Etapes 1 a 3 dans une transaction : un echec remet la base en l'etat
	// (jamais de liaisons laissees en groupe negatif).
	$ditl_verifier = static function ( $resultat ) use ( $wpdb, $ditl_retires_mods ) {
		if ( false === $resultat || is_wp_error( $resultat ) ) {
			$ditl_erreur = is_wp_error( $resultat ) ? $resultat->get_error_message() : $wpdb->last_error;
			$wpdb->query( 'ROLLBACK' );
			ditl_mig_crochet_menus_wpml( false, $ditl_retires_mods );
			WP_CLI::error( 'Annulation interrompue, aucune modification gardee (ROLLBACK) : ' . $ditl_erreur );
		}
		return $resultat;
	};
	if ( ! $ditl_dry_run ) {
		$wpdb->query( 'START TRANSACTION' );
	}

	// 1. Menus copies : supprimes avec leurs elements (WPML retire leurs lignes).
	foreach ( (array) $ditl_avant['menus_crees'] as $ditl_code => $ditl_menu_id ) {
		if ( ! ditl_mig_menu_tt( $ditl_menu_id ) ) {
			continue;
		}
		$ditl_tt = ditl_mig_menu_tt( $ditl_menu_id );
		foreach ( ditl_mig_elements_menu( $ditl_tt ) as $ditl_el ) {
			$ditl_attendus_p[] = $ditl_el;
		}
		$ditl_attendus_t[] = $ditl_tt;
		WP_CLI::log( sprintf( '  %sMenu copie %d (%s) : supprime.', $ditl_dry_run ? '[dry-run] ' : '', $ditl_menu_id, $ditl_code ) );
		if ( ! $ditl_dry_run ) {
			$ditl_verifier( wp_delete_nav_menu( $ditl_menu_id ) );
		}
		++$ditl_ecritures;
	}

	// 2. Elements de menu supprimes : recrees a l'identique (memes ID).
	foreach ( (array) $ditl_avant['elements_supprimes'] as $ditl_sauve ) {
		$ditl_id = (int) $ditl_sauve['post']['ID'];
		if ( get_post( $ditl_id ) ) {
			continue;
		}
		$ditl_attendus_p[] = $ditl_id;
		WP_CLI::log( sprintf( '  %sElement de menu %d (%s) : recree.', $ditl_dry_run ? '[dry-run] ' : '', $ditl_id, $ditl_sauve['post']['post_title'] ) );
		if ( ! $ditl_dry_run ) {
			$ditl_verifier( $wpdb->insert( $wpdb->posts, $ditl_sauve['post'] ) );
			foreach ( $ditl_sauve['metas'] as $ditl_meta ) {
				$ditl_verifier( $wpdb->insert( $wpdb->postmeta, $ditl_meta, array( '%d', '%d', '%s', '%s' ) ) );
			}
			foreach ( $ditl_sauve['termes'] as $ditl_tt ) {
				$ditl_verifier(
					$wpdb->insert(
						$wpdb->term_relationships,
						array(
							'object_id'        => $ditl_id,
							'term_taxonomy_id' => (int) $ditl_tt,
							'term_order'       => 0,
						),
						array( '%d', '%d', '%d' )
					)
				);
				wp_update_term_count_now( array( (int) $ditl_tt ), 'nav_menu' );
			}
			clean_post_cache( $ditl_id );
		}
		++$ditl_ecritures;
	}

	// 3. Lignes wp_icl_translations : remises a l'identique. En deux temps
	// (groupes negatifs puis positifs) pour ne jamais heurter la cle unique
	// (trid, language_code) pendant la remise.
	$ditl_a_remettre = array();
	foreach ( $ditl_avant['icl'] as $ditl_sauve ) {
		list( $ditl_tid, $ditl_type, $ditl_id, $ditl_trid, $ditl_lang, $ditl_src ) = $ditl_sauve;
		$ditl_ligne = ditl_mig_ligne( $ditl_type, $ditl_id );
		if ( $ditl_ligne && (int) $ditl_ligne->trid === (int) $ditl_trid && $ditl_ligne->language_code === $ditl_lang && $ditl_ligne->source_language_code === $ditl_src ) {
			$ditl_id_pris = (int) $ditl_ligne->translation_id === (int) $ditl_tid || $wpdb->get_var( $wpdb->prepare( "SELECT translation_id FROM {$wpdb->prefix}icl_translations WHERE translation_id = %d", $ditl_tid ) );
			if ( $ditl_id_pris ) {
				continue;
			}
		}
		$ditl_a_remettre[] = array( $ditl_sauve, $ditl_ligne );
	}
	WP_CLI::log( sprintf( '  %sLignes wp_icl_translations a remettre : %d.', $ditl_dry_run ? '[dry-run] ' : '', count( $ditl_a_remettre ) ) );
	if ( $ditl_dry_run ) {
		$ditl_ecritures += count( $ditl_a_remettre );
	} elseif ( $ditl_a_remettre ) {
		$ditl_table     = $wpdb->prefix . 'icl_translations';
		$ditl_negatives = array();
		foreach ( $ditl_a_remettre as $ditl_paire ) {
			list( $ditl_tid, $ditl_type, $ditl_id, $ditl_trid, $ditl_lang, $ditl_src ) = $ditl_paire[0];
			if ( $ditl_paire[1] ) {
				// Identifiant de ligne d'origine repris s'il est libre (ligne
				// recreee par WPML lors d'un detachement).
				$ditl_tid_cible = (int) $ditl_paire[1]->translation_id;
				if ( $ditl_tid_cible !== (int) $ditl_tid && ! $wpdb->get_var( $wpdb->prepare( "SELECT translation_id FROM {$ditl_table} WHERE translation_id = %d", $ditl_tid ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table.
					$ditl_tid_cible = (int) $ditl_tid;
				}
				$ditl_verifier( $wpdb->query( $wpdb->prepare( "UPDATE {$ditl_table} SET translation_id = %d, trid = %d, language_code = %s, source_language_code = NULLIF( %s, '' ) WHERE translation_id = %d", $ditl_tid_cible, -1 * (int) $ditl_trid, $ditl_lang, (string) $ditl_src, $ditl_paire[1]->translation_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table.
				$ditl_negatives[] = $ditl_tid_cible;
			} else {
				$ditl_tid_libre = ! $wpdb->get_var( $wpdb->prepare( "SELECT translation_id FROM {$ditl_table} WHERE translation_id = %d", $ditl_tid ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table.
				if ( $ditl_tid_libre ) {
					$ditl_verifier( $wpdb->query( $wpdb->prepare( "INSERT INTO {$ditl_table} (translation_id, element_type, element_id, trid, language_code, source_language_code) VALUES (%d, %s, %d, %d, %s, NULLIF( %s, '' ))", $ditl_tid, $ditl_type, $ditl_id, -1 * (int) $ditl_trid, $ditl_lang, (string) $ditl_src ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table.
					$ditl_negatives[] = (int) $ditl_tid;
				} else {
					$ditl_verifier( $wpdb->query( $wpdb->prepare( "INSERT INTO {$ditl_table} (element_type, element_id, trid, language_code, source_language_code) VALUES (%s, %d, %d, %s, NULLIF( %s, '' ))", $ditl_type, $ditl_id, -1 * (int) $ditl_trid, $ditl_lang, (string) $ditl_src ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table.
					$ditl_negatives[] = (int) $wpdb->insert_id;
				}
			}
			++$ditl_ecritures;
		}
		// Remise en positif limitee aux lignes passees en negatif ci-dessus.
		$ditl_places = implode( ', ', array_fill( 0, count( $ditl_negatives ), '%d' ) );
		$ditl_verifier( $wpdb->query( $wpdb->prepare( "UPDATE {$ditl_table} SET trid = -1 * trid WHERE trid < 0 AND translation_id IN ( {$ditl_places} )", $ditl_negatives ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- nom de table, marqueurs generes.
	}
	if ( ! $ditl_dry_run ) {
		$wpdb->query( 'COMMIT' );
	}

	// 4. Titre de l'accueil francais (si le parametre l'avait change).
	if ( ! empty( $ditl_avant['titre_accueil'] ) ) {
		$ditl_titre = (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_title FROM {$wpdb->posts} WHERE ID = %d", 3075 ) );
		if ( $ditl_titre !== $ditl_avant['titre_accueil'] ) {
			$ditl_attendus_p[] = 3075;
			WP_CLI::log( sprintf( '  %sTitre de 3075 : "%s" -> "%s".', $ditl_dry_run ? '[dry-run] ' : '', $ditl_titre, $ditl_avant['titre_accueil'] ) );
			if ( ! $ditl_dry_run ) {
				$wpdb->update( $wpdb->posts, array( 'post_title' => $ditl_avant['titre_accueil'] ), array( 'ID' => 3075 ), array( '%s' ), array( '%d' ) );
				clean_post_cache( 3075 );
			}
			++$ditl_ecritures;
		}
	}

	// 5. Emplacements des menus (valeur brute d'avant, cles de Polylang
	// comprises).
	if ( isset( $ditl_avant['emplacements'] ) && ! $ditl_dry_run ) {
		$ditl_mods = get_option( $ditl_option_mods );
		$ditl_mods = is_array( $ditl_mods ) ? $ditl_mods : array();
		if ( ! isset( $ditl_mods['nav_menu_locations'] ) || $ditl_mods['nav_menu_locations'] !== $ditl_avant['emplacements'] ) {
			$ditl_mods['nav_menu_locations'] = $ditl_avant['emplacements'];
			update_option( $ditl_option_mods, $ditl_mods );
			WP_CLI::log( '  Emplacements des menus : remis a l\'identique.' );
			++$ditl_ecritures;
		}
	} elseif ( isset( $ditl_avant['emplacements'] ) ) {
		WP_CLI::log( '  [dry-run] Emplacements des menus : remis a l\'identique si la suppression des copies les a modifies.' );
	}
	ditl_mig_crochet_menus_wpml( false, $ditl_retires_mods );

	if ( $ditl_dry_run ) {
		WP_CLI::log( sprintf( 'Simulation terminee : %d ecriture(s) prevue(s), plus la suppression de l\'option %s.', $ditl_ecritures, $ditl_mig_option ) );
		return;
	}

	delete_option( $ditl_mig_option );
	++$ditl_ecritures;
	ditl_mig_vider_caches();
	flush_rewrite_rules( false );

	// Controle : toutes les lignes sauvegardees sont revenues a l'identique.
	$ditl_restes = 0;
	foreach ( $ditl_avant['icl'] as $ditl_sauve ) {
		list( $ditl_tid, $ditl_type, $ditl_id, $ditl_trid, $ditl_lang, $ditl_src ) = $ditl_sauve;
		$ditl_ligne = ditl_mig_ligne( $ditl_type, $ditl_id );
		if ( ! $ditl_ligne || (int) $ditl_ligne->trid !== (int) $ditl_trid || $ditl_ligne->language_code !== $ditl_lang || $ditl_ligne->source_language_code !== $ditl_src ) {
			++$ditl_restes;
			WP_CLI::warning( sprintf( 'Ligne non remise : %s %d.', $ditl_type, $ditl_id ) );
		}
	}
	WP_CLI::log( sprintf( '  Controle : %d ligne(s) sauvegardee(s), %d ecart(s).', count( $ditl_avant['icl'] ), $ditl_restes ) );

	$ditl_diff = ditl_mig_diff( $ditl_photo_avant, ditl_mig_photo( $ditl_mig_types_photo ), $ditl_attendus_p, $ditl_attendus_t );
	ditl_mig_rapport_diff( $ditl_diff, 'Diff des donnees pendant l\'annulation' );

	if ( ditl_mig_total_diff( $ditl_diff ) > 0 ) {
		WP_CLI::error( sprintf( 'Annulation terminee mais %d difference(s) de donnees inattendue(s) (detail ci-dessus) : verifier avant de continuer.', ditl_mig_total_diff( $ditl_diff ) ) );
	}
	if ( $ditl_restes > 0 ) {
		WP_CLI::error( sprintf( 'Annulation incomplete : %d ligne(s) non remise(s).', $ditl_restes ) );
	}
	WP_CLI::success( sprintf( 'Annulation terminee : %d ecriture(s).', $ditl_ecritures ) );
	return;
}

// ===========================================================================
// MIGRATION.
// ===========================================================================

// ---------------------------------------------------------------------------
// 1. Lecture des donnees Polylang (SQL brut, Polylang inactif).
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Donnees Polylang ---' );

// Langue Polylang de chaque contenu (taxonomie "language", slug = code).
$ditl_pll_posts = array();
$ditl_lignes    = $wpdb->get_results(
	"SELECT tr.object_id, t.slug FROM {$wpdb->term_relationships} tr
	JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'language'
	JOIN {$wpdb->terms} t ON t.term_id = tt.term_id"
);
foreach ( (array) $ditl_lignes as $ditl_ligne ) {
	$ditl_pll_posts[ (int) $ditl_ligne->object_id ] = $ditl_ligne->slug;
}

// Langue Polylang de chaque terme (taxonomie "term_language", slug pll_<code>).
$ditl_pll_termes = array();
$ditl_lignes     = $wpdb->get_results(
	"SELECT tr.object_id, t.slug FROM {$wpdb->term_relationships} tr
	JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'term_language'
	JOIN {$wpdb->terms} t ON t.term_id = tt.term_id"
);
foreach ( (array) $ditl_lignes as $ditl_ligne ) {
	$ditl_pll_termes[ (int) $ditl_ligne->object_id ] = preg_replace( '/^pll_/', '', $ditl_ligne->slug );
}

// Groupes Polylang (descriptions serialisees : seule source lue par Polylang).
$ditl_pll_groupes = array(
	'post_translations' => array(),
	'term_translations' => array(),
);
foreach ( array_keys( $ditl_pll_groupes ) as $ditl_tax_groupe ) {
	$ditl_lignes = $wpdb->get_col( $wpdb->prepare( "SELECT description FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $ditl_tax_groupe ) );
	foreach ( (array) $ditl_lignes as $ditl_desc ) {
		$ditl_groupe = is_serialized( $ditl_desc ) ? unserialize( $ditl_desc, array( 'allowed_classes' => false ) ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- aucun objet autorise.
		if ( is_array( $ditl_groupe ) && $ditl_groupe ) {
			$ditl_pll_groupes[ $ditl_tax_groupe ][] = array_map( 'intval', $ditl_groupe );
		}
	}
}

WP_CLI::log( sprintf( '  %d contenus dotes d\'une langue, %d termes dotes d\'une langue, %d groupes de contenus, %d groupes de termes (descriptions).', count( $ditl_pll_posts ), count( $ditl_pll_termes ), count( $ditl_pll_groupes['post_translations'] ), count( $ditl_pll_groupes['term_translations'] ) ) );

if ( ! $ditl_pll_posts ) {
	WP_CLI::error( 'Aucune langue Polylang en base : donnees Polylang absentes, migration impossible.' );
}

// ---------------------------------------------------------------------------
// 2. Controle de la table explicite (pages, articles) : aucune ecriture.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Controle de la table de correspondance ---' );

$ditl_erreurs = array();
$ditl_vus     = array();

// Entrees a controler : array( ID, slug|null, langue Polylang, type ).
$ditl_entrees = array();
foreach ( $ditl_mig_pages as $ditl_groupe ) {
	foreach ( $ditl_groupe as $ditl_entree ) {
		$ditl_entrees[] = array( $ditl_entree[0], $ditl_entree[1], $ditl_entree[2], 'page' );
	}
}
foreach ( $ditl_mig_pages_isolees as $ditl_entree ) {
	$ditl_entrees[] = array( $ditl_entree[0], $ditl_entree[1], $ditl_entree[2], 'page' );
}
$ditl_langues_colonnes = array( 'en', 'fr', 'pt', 'es', 'de' );
foreach ( $ditl_mig_articles as $ditl_ligne ) {
	foreach ( $ditl_ligne as $ditl_i => $ditl_id ) {
		if ( $ditl_id ) {
			$ditl_entrees[] = array( $ditl_id, null, $ditl_langues_colonnes[ $ditl_i ], 'post' );
		}
	}
}
foreach ( $ditl_mig_articles_isoles as $ditl_entree ) {
	$ditl_entrees[] = array( $ditl_entree[0], $ditl_entree[1], $ditl_entree[2], 'post' );
}

foreach ( $ditl_entrees as $ditl_entree ) {
	list( $ditl_id, $ditl_slug, $ditl_lang, $ditl_type ) = $ditl_entree;
	if ( isset( $ditl_vus[ $ditl_id ] ) ) {
		$ditl_erreurs[] = sprintf( '%d present deux fois dans la table', $ditl_id );
	}
	$ditl_vus[ $ditl_id ] = true;
	$ditl_post            = $wpdb->get_row( $wpdb->prepare( "SELECT post_type, post_status, post_name FROM {$wpdb->posts} WHERE ID = %d", $ditl_id ) );
	if ( ! $ditl_post ) {
		$ditl_erreurs[] = sprintf( '%d introuvable', $ditl_id );
		continue;
	}
	if ( $ditl_post->post_type !== $ditl_type ) {
		$ditl_erreurs[] = sprintf( '%d : type %s au lieu de %s', $ditl_id, $ditl_post->post_type, $ditl_type );
	}
	if ( in_array( $ditl_post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
		$ditl_erreurs[] = sprintf( '%d : statut %s', $ditl_id, $ditl_post->post_status );
	}
	if ( null !== $ditl_slug && $ditl_post->post_name !== $ditl_slug ) {
		$ditl_erreurs[] = sprintf( '%d : slug %s au lieu de %s', $ditl_id, $ditl_post->post_name, $ditl_slug );
	}
	$ditl_pll = isset( $ditl_pll_posts[ $ditl_id ] ) ? $ditl_pll_posts[ $ditl_id ] : '(aucune)';
	if ( $ditl_pll !== $ditl_lang ) {
		$ditl_erreurs[] = sprintf( '%d : langue Polylang %s au lieu de %s', $ditl_id, $ditl_pll, $ditl_lang );
	}
}

// Chaque groupe Polylang de pages/articles doit tenir dans un seul groupe de
// la table (la table complete les groupes, elle ne les defait pas).
$ditl_groupe_de = array();
foreach ( $ditl_mig_pages as $ditl_nom => $ditl_groupe ) {
	foreach ( $ditl_groupe as $ditl_entree ) {
		$ditl_groupe_de[ $ditl_entree[0] ] = 'page:' . $ditl_nom;
	}
}
foreach ( $ditl_mig_articles as $ditl_i => $ditl_ligne ) {
	foreach ( $ditl_ligne as $ditl_id ) {
		if ( $ditl_id ) {
			$ditl_groupe_de[ $ditl_id ] = 'post:' . $ditl_i;
		}
	}
}
foreach ( $ditl_pll_groupes['post_translations'] as $ditl_groupe ) {
	$ditl_cles = array();
	foreach ( $ditl_groupe as $ditl_id ) {
		$ditl_cles[ isset( $ditl_groupe_de[ $ditl_id ] ) ? $ditl_groupe_de[ $ditl_id ] : 'hors table:' . $ditl_id ] = true;
	}
	if ( count( $ditl_cles ) > 1 ) {
		$ditl_erreurs[] = sprintf( 'groupe Polylang %s reparti sur plusieurs groupes de la table (ou hors table)', wp_json_encode( $ditl_groupe ) );
	}
}

// Tout contenu traduit dote d'une langue Polylang doit etre prevu (table pour
// les pages et articles ; reprise de la langue pour les autres types).
$ditl_isoles_dynamiques = array();
$ditl_ignores           = 0;
foreach ( $ditl_pll_posts as $ditl_id => $ditl_lang ) {
	$ditl_post = get_post( $ditl_id );
	if ( ! $ditl_post || ! in_array( $ditl_post->post_type, $ditl_mig_types_contenus, true ) ) {
		continue;
	}
	if ( in_array( $ditl_post->post_status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
		++$ditl_ignores;
		continue;
	}
	if ( in_array( $ditl_post->post_type, array( 'page', 'post' ), true ) ) {
		if ( ! isset( $ditl_vus[ $ditl_id ] ) ) {
			$ditl_erreurs[] = sprintf( '%s %d (%s, %s) absent de la table : table a completer', $ditl_post->post_type, $ditl_id, $ditl_lang, $ditl_post->post_name );
		}
		continue;
	}
	if ( ! isset( $ditl_mig_codes[ $ditl_lang ] ) ) {
		$ditl_erreurs[] = sprintf( '%d : langue Polylang inconnue %s', $ditl_id, $ditl_lang );
		continue;
	}
	$ditl_isoles_dynamiques[] = array( $ditl_post->post_type, $ditl_id, $ditl_lang );
}
foreach ( $ditl_pll_groupes['post_translations'] as $ditl_groupe ) {
	foreach ( $ditl_groupe as $ditl_id ) {
		$ditl_type = get_post_type( $ditl_id );
		if ( in_array( $ditl_type, $ditl_mig_types_isoles, true ) ) {
			$ditl_erreurs[] = sprintf( '%s %d appartient a un groupe Polylang : table a completer', $ditl_type, $ditl_id );
		}
	}
}
if ( $ditl_ignores ) {
	WP_CLI::log( sprintf( '  %d contenu(s) a la corbeille ou brouillon automatique ignore(s).', $ditl_ignores ) );
}

// Contenu d'un type traduit SANS langue Polylang : il resterait en anglais
// sans que personne ne le voie. Arret.
$ditl_places = implode( ', ', array_fill( 0, count( $ditl_mig_types_contenus ), '%s' ) );
$ditl_tous   = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_type FROM {$wpdb->posts} WHERE post_type IN ( {$ditl_places} ) AND post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )", $ditl_mig_types_contenus ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- marqueurs generes.
foreach ( (array) $ditl_tous as $ditl_ligne ) {
	if ( ! isset( $ditl_pll_posts[ (int) $ditl_ligne->ID ] ) ) {
		$ditl_erreurs[] = sprintf( '%s %d sans langue Polylang', $ditl_ligne->post_type, (int) $ditl_ligne->ID );
	}
}

// ---------------------------------------------------------------------------
// 3. Termes : groupes lus dans les descriptions Polylang, compteurs attendus.
// ---------------------------------------------------------------------------

$ditl_groupes_termes = array();
foreach ( $ditl_mig_termes_attendus as $ditl_tax => $ditl_attendu ) {
	$ditl_termes = $wpdb->get_results( $wpdb->prepare( "SELECT term_id, term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", $ditl_tax ) );
	$ditl_tt_de  = array();
	foreach ( (array) $ditl_termes as $ditl_terme ) {
		if ( isset( $ditl_pll_termes[ (int) $ditl_terme->term_id ] ) ) {
			$ditl_tt_de[ (int) $ditl_terme->term_id ] = (int) $ditl_terme->term_taxonomy_id;
		}
	}
	$ditl_places = array();
	$ditl_multi  = 0;
	foreach ( $ditl_pll_groupes['term_translations'] as $ditl_groupe ) {
		$ditl_membres = array();
		foreach ( $ditl_groupe as $ditl_lang => $ditl_term_id ) {
			if ( isset( $ditl_tt_de[ $ditl_term_id ] ) && $ditl_pll_termes[ $ditl_term_id ] === $ditl_lang && isset( $ditl_mig_codes[ $ditl_lang ] ) ) {
				$ditl_membres[ $ditl_mig_codes[ $ditl_lang ] ] = $ditl_tt_de[ $ditl_term_id ];
			}
		}
		if ( ! $ditl_membres ) {
			continue;
		}
		foreach ( $ditl_membres as $ditl_tt ) {
			if ( isset( $ditl_places[ $ditl_tt ] ) ) {
				$ditl_erreurs[] = sprintf( 'terme %s %d present dans deux groupes Polylang', $ditl_tax, $ditl_tt );
			}
			$ditl_places[ $ditl_tt ] = true;
		}
		if ( count( $ditl_membres ) > 1 ) {
			++$ditl_multi;
		}
		$ditl_groupes_termes[] = array(
			'libelle' => $ditl_tax,
			'type'    => 'tax_' . $ditl_tax,
			'membres' => $ditl_membres,
		);
	}
	foreach ( $ditl_tt_de as $ditl_term_id => $ditl_tt ) {
		if ( ! isset( $ditl_places[ $ditl_tt ] ) ) {
			$ditl_lang = $ditl_pll_termes[ $ditl_term_id ];
			if ( ! isset( $ditl_mig_codes[ $ditl_lang ] ) ) {
				$ditl_erreurs[] = sprintf( 'terme %s %d : langue Polylang inconnue %s', $ditl_tax, $ditl_term_id, $ditl_lang );
				continue;
			}
			$ditl_groupes_termes[] = array(
				'libelle' => $ditl_tax,
				'type'    => 'tax_' . $ditl_tax,
				'membres' => array( $ditl_mig_codes[ $ditl_lang ] => $ditl_tt ),
			);
		}
	}
	if ( count( $ditl_tt_de ) !== $ditl_attendu[1] || $ditl_multi !== $ditl_attendu[0] ) {
		$ditl_erreurs[] = sprintf( 'taxonomie %s : %d groupe(s), %d terme(s) au lieu de %d et %d attendus (rapport 2.5) : a examiner', $ditl_tax, $ditl_multi, count( $ditl_tt_de ), $ditl_attendu[0], $ditl_attendu[1] );
	}
}

// ---------------------------------------------------------------------------
// 4. Menus : existence, emplacements Polylang, elements "Langues".
// ---------------------------------------------------------------------------

$ditl_pll_options = get_option( 'polylang' );
$ditl_pll_menus   = is_array( $ditl_pll_options ) && isset( $ditl_pll_options['nav_menus'][ get_option( 'stylesheet' ) ] ) ? $ditl_pll_options['nav_menus'][ get_option( 'stylesheet' ) ] : null;
if ( ! is_array( $ditl_pll_menus ) ) {
	$ditl_erreurs[] = 'emplacements de menus Polylang introuvables (option polylang.nav_menus)';
}

$ditl_emplacement_de = array(
	'Menus principaux' => 'primary',
	'Pieds de page'    => 'footer_menu',
);
foreach ( $ditl_mig_menus as $ditl_nom => $ditl_groupe ) {
	foreach ( $ditl_groupe as $ditl_lang => $ditl_menu ) {
		$ditl_attendu_pll = 'copie' === $ditl_menu ? $ditl_mig_menu_modele : $ditl_menu[0];
		if ( is_array( $ditl_pll_menus ) && ( ! isset( $ditl_pll_menus[ $ditl_emplacement_de[ $ditl_nom ] ][ $ditl_lang ] ) || (int) $ditl_pll_menus[ $ditl_emplacement_de[ $ditl_nom ] ][ $ditl_lang ] !== (int) $ditl_attendu_pll ) ) {
			$ditl_erreurs[] = sprintf( 'emplacement Polylang %s/%s different de la table (%d attendu)', $ditl_emplacement_de[ $ditl_nom ], $ditl_lang, $ditl_attendu_pll );
		}
		if ( 'copie' === $ditl_menu ) {
			continue;
		}
		$ditl_slug = $wpdb->get_var( $wpdb->prepare( "SELECT t.slug FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = 'nav_menu' WHERE t.term_id = %d", $ditl_menu[0] ) );
		if ( $ditl_slug !== $ditl_menu[1] ) {
			$ditl_erreurs[] = sprintf( 'menu %d : slug %s au lieu de %s', $ditl_menu[0], (string) $ditl_slug, $ditl_menu[1] );
		}
	}
}
foreach ( $ditl_mig_menus_isoles as $ditl_menu ) {
	$ditl_slug = $wpdb->get_var( $wpdb->prepare( "SELECT t.slug FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy = 'nav_menu' WHERE t.term_id = %d", $ditl_menu[0] ) );
	if ( $ditl_slug !== $ditl_menu[1] ) {
		$ditl_erreurs[] = sprintf( 'menu %d : slug %s au lieu de %s', $ditl_menu[0], (string) $ditl_slug, $ditl_menu[1] );
	}
}

// Tout menu doit etre prevu (sauf les copies creees par ce script).
$ditl_avant_option = get_option( $ditl_mig_option );
if ( is_array( $ditl_avant_option ) && ! empty( $ditl_avant_option['date'] ) ) {
	WP_CLI::warning( sprintf( 'Sauvegarde d\'une migration precedente deja presente (%s) : c\'est elle qui servira a "annuler". Si la base a ete restauree depuis, supprimer l\'option %s avant de migrer.', $ditl_avant_option['date'], $ditl_mig_option ) );
}
$ditl_copies       = array();
foreach ( $ditl_mig_menu_copie_noms as $ditl_lang => $ditl_nom_copie ) {
	$ditl_copies[ $ditl_lang ] = ditl_mig_menu_par_nom( $ditl_nom_copie );
}
$ditl_menus_prevus = array_filter( array_values( $ditl_copies ) );
foreach ( $ditl_mig_menus as $ditl_groupe ) {
	foreach ( $ditl_groupe as $ditl_menu ) {
		if ( 'copie' !== $ditl_menu ) {
			$ditl_menus_prevus[] = $ditl_menu[0];
		}
	}
}
foreach ( $ditl_mig_menus_isoles as $ditl_menu ) {
	$ditl_menus_prevus[] = $ditl_menu[0];
}
foreach ( (array) $wpdb->get_col( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = 'nav_menu'" ) as $ditl_menu_id ) {
	if ( ! in_array( (int) $ditl_menu_id, array_map( 'intval', $ditl_menus_prevus ), true ) ) {
		$ditl_erreurs[] = sprintf( 'menu %d absent de la table : table a completer', $ditl_menu_id );
	}
}

// Elements "Langues" de Polylang a supprimer.
$ditl_selecteurs = array_map( 'intval', (array) $wpdb->get_col( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_menu_item_url' AND m.meta_value = '#pll_switcher' WHERE p.post_type = 'nav_menu_item' ORDER BY p.ID" ) );

if ( $ditl_erreurs ) {
	foreach ( $ditl_erreurs as $ditl_erreur ) {
		WP_CLI::warning( $ditl_erreur );
	}
	WP_CLI::error( sprintf( '%d ecart(s) avec la table de correspondance : ARRET SANS ECRITURE. Mettre la table a jour apres examen.', count( $ditl_erreurs ) ) );
}
WP_CLI::log( sprintf( '  Table conforme : %d pages et articles controles (ID, type, statut, slug des pages, langue Polylang), %d groupes Polylang inclus dans la table, %d autres contenus repris avec leur langue, %d groupes de termes.', count( $ditl_entrees ), count( $ditl_pll_groupes['post_translations'] ), count( $ditl_isoles_dynamiques ), count( $ditl_groupes_termes ) ) );

// ---------------------------------------------------------------------------
// 5. Modele cible (groupes WPML), parametres appliques.
// ---------------------------------------------------------------------------

$ditl_groupes = array();
$ditl_notes   = array();

$ditl_pages_cibles = $ditl_mig_pages;
$ditl_isolees      = $ditl_mig_pages_isolees;
if ( DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES ) {
	$ditl_notes[] = '3132 passe en es (/pt/proyecto-ditl/ -> /es/proyecto-ditl/) et 4119 en de (/es/produkt-2/ -> /de/produkt-2/) : 2 redirections 301 a poser (lot 3).';
} else {
	// Langue actuelle gardee : chacune reste isolee (sa langue est deja
	// occupee dans le groupe par la vraie page de cette langue).
	$ditl_isolees[] = $ditl_pages_cibles['Projet']['es'];
	unset( $ditl_pages_cibles['Projet']['es'] );
	$ditl_isolees[] = $ditl_pages_cibles['Livrable 2']['de'];
	unset( $ditl_pages_cibles['Livrable 2']['de'] );
}
if ( DITL_WPML_LEGALES_VERS_PIED ) {
	$ditl_isolees[] = $ditl_pages_cibles['Mentions legales']['en'];
	$ditl_isolees[] = $ditl_pages_cibles['Confidentialite']['en'];
	$ditl_pages_cibles['Mentions legales']['en'] = array( 4911, 'legal-notices', 'en' );
	$ditl_pages_cibles['Confidentialite']['en']  = array( 4913, 'privacy-policy', 'en' );
	foreach ( $ditl_isolees as $ditl_i => $ditl_entree ) {
		if ( in_array( (int) $ditl_entree[0], array( 4911, 4913 ), true ) ) {
			unset( $ditl_isolees[ $ditl_i ] );
		}
	}
	$ditl_notes[] = 'pages legales FR reliees a 4911 / 4913 ; 2597 et 2599 isolees.';
}

foreach ( $ditl_pages_cibles as $ditl_nom => $ditl_groupe ) {
	$ditl_membres = array();
	foreach ( array( 'en', 'fr', 'pt', 'es', 'de' ) as $ditl_lang ) {
		if ( isset( $ditl_groupe[ $ditl_lang ] ) ) {
			$ditl_membres[ $ditl_mig_codes[ $ditl_lang ] ] = $ditl_groupe[ $ditl_lang ][0];
		}
	}
	$ditl_groupes[] = array(
		'libelle' => 'page ' . $ditl_nom,
		'type'    => 'post_page',
		'membres' => $ditl_membres,
	);
}
foreach ( $ditl_isolees as $ditl_entree ) {
	// Langue cible = langue Polylang actuelle (pages isolees).
	$ditl_groupes[] = array(
		'libelle' => 'page isolee ' . $ditl_entree[1],
		'type'    => 'post_page',
		'membres' => array( $ditl_mig_codes[ $ditl_entree[2] ] => $ditl_entree[0] ),
	);
}
foreach ( $ditl_mig_articles as $ditl_ligne ) {
	$ditl_membres = array();
	foreach ( $ditl_ligne as $ditl_i => $ditl_id ) {
		if ( $ditl_id ) {
			$ditl_membres[ $ditl_mig_codes[ $ditl_langues_colonnes[ $ditl_i ] ] ] = $ditl_id;
		}
	}
	$ditl_groupes[] = array(
		'libelle' => 'article ' . $ditl_ligne[0],
		'type'    => 'post_post',
		'membres' => $ditl_membres,
	);
}
foreach ( $ditl_mig_articles_isoles as $ditl_entree ) {
	$ditl_groupes[] = array(
		'libelle' => 'article isole ' . $ditl_entree[0],
		'type'    => 'post_post',
		'membres' => array( $ditl_mig_codes[ $ditl_entree[2] ] => $ditl_entree[0] ),
	);
}
foreach ( $ditl_isoles_dynamiques as $ditl_entree ) {
	$ditl_groupes[] = array(
		'libelle' => $ditl_entree[0] . ' ' . $ditl_entree[1],
		'type'    => 'post_' . $ditl_entree[0],
		'membres' => array( $ditl_mig_codes[ $ditl_entree[2] ] => $ditl_entree[1] ),
	);
}
$ditl_groupes = array_merge( $ditl_groupes, $ditl_groupes_termes );

// Le titre de l'accueil francais (parametre).
$ditl_titre_actuel = (string) $wpdb->get_var( $wpdb->prepare( "SELECT post_title FROM {$wpdb->posts} WHERE ID = %d", 3075 ) );
$ditl_renommer     = DITL_WPML_RENOMMER_ACCUEIL_FR && $ditl_titre_actuel !== $ditl_mig_titre_accueil_fr;

// ---------------------------------------------------------------------------
// 6. Plan (lecture seule) : ecarts des contenus, termes et menus.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Plan ---' );

// Menus : groupes cibles (copies remplacees par leur ID si elles existent).
$ditl_groupes_menus = array();
$ditl_copies_a_creer = array();
foreach ( $ditl_mig_menus as $ditl_nom => $ditl_groupe ) {
	$ditl_membres = array();
	foreach ( $ditl_groupe as $ditl_lang => $ditl_menu ) {
		if ( 'copie' === $ditl_menu ) {
			if ( $ditl_copies[ $ditl_lang ] ) {
				$ditl_membres[ $ditl_mig_codes[ $ditl_lang ] ] = ditl_mig_menu_tt( $ditl_copies[ $ditl_lang ] );
			} else {
				$ditl_copies_a_creer[] = $ditl_lang;
			}
			continue;
		}
		$ditl_membres[ $ditl_mig_codes[ $ditl_lang ] ] = ditl_mig_menu_tt( $ditl_menu[0] );
	}
	$ditl_groupes_menus[] = array(
		'libelle'      => 'menus ' . $ditl_nom,
		'type'         => 'tax_nav_menu',
		'membres'      => $ditl_membres,
	);
}
foreach ( $ditl_mig_menus_isoles as $ditl_menu ) {
	$ditl_groupes_menus[] = array(
		'libelle'      => 'menu isole ' . $ditl_menu[1],
		'type'         => 'tax_nav_menu',
		'membres'      => array( $ditl_mig_codes[ $ditl_menu[2] ] => ditl_mig_menu_tt( $ditl_menu[0] ) ),
	);
}

// Elements de menu : langue de leur menu (hors elements "Langues" supprimes).
// Recalcule apres la creation des copies (voir ditl_mig_groupes_elements).
if ( ! function_exists( 'ditl_mig_groupes_elements' ) ) {
	/**
	 * Groupes cibles des elements de menu : un groupe par element, langue =
	 * langue cible de son menu.
	 *
	 * @param array $groupes_menus Groupes cibles des menus.
	 * @param int[] $exclus        Elements a ignorer (supprimes).
	 * @return array
	 */
	function ditl_mig_groupes_elements( $groupes_menus, $exclus ) {
		$groupes = array();
		foreach ( $groupes_menus as $groupe ) {
			foreach ( $groupe['membres'] as $code => $tt_id ) {
				foreach ( ditl_mig_elements_menu( $tt_id ) as $element ) {
					if ( in_array( $element, $exclus, true ) ) {
						continue;
					}
					$groupes[] = array(
						'libelle' => 'element de menu ' . $element,
						'type'    => 'post_nav_menu_item',
						'membres' => array( $code => $element ),
					);
				}
			}
		}

		return $groupes;
	}
}

$ditl_groupes_elements = ditl_mig_groupes_elements( $ditl_groupes_menus, $ditl_selecteurs );

// Emplacements (theme_mods, valeur brute).
$ditl_mods        = get_option( 'theme_mods_' . get_option( 'stylesheet' ) );
$ditl_lieux       = is_array( $ditl_mods ) && isset( $ditl_mods['nav_menu_locations'] ) ? (array) $ditl_mods['nav_menu_locations'] : array();
$ditl_lieux_ecart = array();
foreach ( $ditl_mig_emplacements as $ditl_lieu => $ditl_menu_id ) {
	if ( ! isset( $ditl_lieux[ $ditl_lieu ] ) || (int) $ditl_lieux[ $ditl_lieu ] !== (int) $ditl_menu_id ) {
		$ditl_lieux_ecart[ $ditl_lieu ] = $ditl_menu_id;
	}
}

$ditl_plan_groupes = 0;
$ditl_plan_elems   = 0;
foreach ( array_merge( $ditl_groupes, $ditl_groupes_menus, $ditl_groupes_elements ) as $ditl_groupe ) {
	$ditl_ecarts = ditl_mig_ecarts_groupe( $ditl_groupe );
	if ( ! $ditl_ecarts ) {
		continue;
	}
	++$ditl_plan_groupes;
	$ditl_plan_elems += count( $ditl_ecarts );
	if ( 'post_nav_menu_item' !== $ditl_groupe['type'] ) {
		WP_CLI::log( sprintf( '  %s : %s', $ditl_groupe['libelle'], implode( ' ; ', $ditl_ecarts ) ) );
	}
}
$ditl_elements_a_poser = 0;
foreach ( $ditl_groupes_elements as $ditl_groupe ) {
	if ( ditl_mig_ecarts_groupe( $ditl_groupe ) ) {
		++$ditl_elements_a_poser;
	}
}
if ( $ditl_elements_a_poser ) {
	WP_CLI::log( sprintf( '  elements de menu : %d a passer dans la langue de leur menu.', $ditl_elements_a_poser ) );
}
foreach ( $ditl_copies_a_creer as $ditl_lang ) {
	WP_CLI::log( sprintf( '  menu "%s" : copie du menu %d (%d elements) a creer, langue %s, relie au pied de page 76.', $ditl_mig_menu_copie_noms[ $ditl_lang ], $ditl_mig_menu_modele, count( ditl_mig_elements_menu( ditl_mig_menu_tt( $ditl_mig_menu_modele ) ) ), $ditl_mig_codes[ $ditl_lang ] ) );
}
foreach ( $ditl_selecteurs as $ditl_id ) {
	WP_CLI::log( sprintf( '  element de menu %d (#pll_switcher) : a supprimer.', $ditl_id ) );
}
foreach ( $ditl_lieux_ecart as $ditl_lieu => $ditl_menu_id ) {
	WP_CLI::log( sprintf( '  emplacement %s : -> menu %d.', $ditl_lieu, $ditl_menu_id ) );
}
if ( $ditl_renommer ) {
	WP_CLI::log( sprintf( '  titre de 3075 : "%s" -> "%s".', $ditl_titre_actuel, $ditl_mig_titre_accueil_fr ) );
}
foreach ( $ditl_notes as $ditl_note ) {
	WP_CLI::log( '  NOTE : ' . $ditl_note );
}

$ditl_a_faire = $ditl_plan_groupes + count( $ditl_copies_a_creer ) + count( $ditl_selecteurs ) + count( $ditl_lieux_ecart ) + ( $ditl_renommer ? 1 : 0 );
WP_CLI::log( sprintf( '  Bilan : %d groupe(s) a mettre en conformite (%d ecart(s) d\'elements), %d copie(s) de menu, %d element(s) "Langues" a supprimer, %d emplacement(s), titre %s.', $ditl_plan_groupes, $ditl_plan_elems, count( $ditl_copies_a_creer ), count( $ditl_selecteurs ), count( $ditl_lieux_ecart ), $ditl_renommer ? 'a renommer' : 'inchange' ) );

if ( $ditl_dry_run ) {
	WP_CLI::log( '' );
	WP_CLI::log( sprintf( 'Simulation terminee : %d operation(s) prevue(s) (un groupe compte pour une). Diff des metas mesure seulement a l\'execution.', $ditl_a_faire ) );
	return;
}

if ( 0 === $ditl_a_faire ) {
	WP_CLI::log( '  Deja conforme, rien a faire.' );
	WP_CLI::success( 'Migration WPML : 0 ecriture.' );
	return;
}

// ---------------------------------------------------------------------------
// 7. Execution.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Execution ---' );

$ditl_photo_avant = ditl_mig_photo( $ditl_mig_types_photo );

// Sauvegarde de l'etat d'avant (une seule fois : un rejeu partiel ne
// l'ecrase pas). Contient les lignes wp_icl_translations de tous les
// elements du perimetre.
$ditl_sauvegarde = is_array( $ditl_avant_option ) ? $ditl_avant_option : null;
if ( null === $ditl_sauvegarde ) {
	$ditl_places = implode( ', ', array_fill( 0, count( $ditl_mig_types_elements ), '%s' ) );
	$ditl_lignes = $wpdb->get_results( $wpdb->prepare( "SELECT translation_id, element_type, element_id, trid, language_code, source_language_code FROM {$wpdb->prefix}icl_translations WHERE element_type IN ( {$ditl_places} ) AND element_id IS NOT NULL", $ditl_mig_types_elements ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- marqueurs generes.
	$ditl_icl    = array();
	foreach ( (array) $ditl_lignes as $ditl_ligne ) {
		$ditl_icl[] = array( (int) $ditl_ligne->translation_id, $ditl_ligne->element_type, (int) $ditl_ligne->element_id, (int) $ditl_ligne->trid, $ditl_ligne->language_code, $ditl_ligne->source_language_code );
	}
	$ditl_sauvegarde = array(
		'date'               => gmdate( 'c' ),
		'icl'                => $ditl_icl,
		'elements_supprimes' => array(),
		'menus_crees'        => array(),
		'titre_accueil'      => null,
		'emplacements'       => $ditl_lieux,
	);
	update_option( $ditl_mig_option, $ditl_sauvegarde, false );
	++$ditl_ecritures;
	WP_CLI::log( sprintf( '  Etat d\'avant sauvegarde (option %s) : %d lignes wp_icl_translations.', $ditl_mig_option, count( $ditl_icl ) ) );
}

// Garde-fou des synchronisations : pas de recopie des champs copy /
// copy-once depuis l'original pendant les liaisons.
$ditl_suspendu = false;
if ( class_exists( 'WPML_Post_Translation_Metadata_Initializer' ) && method_exists( 'WPML_Post_Translation_Metadata_Initializer', 'suspend' ) ) {
	WPML_Post_Translation_Metadata_Initializer::suspend();
	$ditl_suspendu = true;
	WP_CLI::log( '  Recopie des champs personnalises par WPML suspendue pendant la migration.' );
} else {
	WP_CLI::warning( 'Suspension de la recopie des champs indisponible (version de WPML) : le diff et la restauration des metas font foi.' );
}

$ditl_attendus_p = array();
$ditl_attendus_t = array();

// 7.1 Elements "Langues" : sauvegardes puis supprimes.
foreach ( $ditl_selecteurs as $ditl_id ) {
	$ditl_post  = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $ditl_id ), ARRAY_A );
	$ditl_metas = $wpdb->get_results( $wpdb->prepare( "SELECT meta_id, post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $ditl_id ), ARRAY_A );
	$ditl_tts   = $wpdb->get_col( $wpdb->prepare( "SELECT tr.term_taxonomy_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'nav_menu' WHERE tr.object_id = %d", $ditl_id ) );
	$ditl_sauvegarde['elements_supprimes'][] = array(
		'post'   => $ditl_post,
		'metas'  => $ditl_metas,
		'termes' => array_map( 'intval', (array) $ditl_tts ),
	);
	update_option( $ditl_mig_option, $ditl_sauvegarde, false );
	wp_delete_post( $ditl_id, true );
	$ditl_attendus_p[] = $ditl_id;
	++$ditl_ecritures;
	WP_CLI::log( sprintf( '  Element de menu %d (#pll_switcher, menu %s) : supprime (sauvegarde pour annuler).', $ditl_id, implode( ',', (array) $ditl_tts ) ) );
}

// 7.2 Copies du menu 75 pour es et de.
if ( $ditl_copies_a_creer ) {
	$ditl_modele_tt = ditl_mig_menu_tt( $ditl_mig_menu_modele );
	$ditl_retires   = ditl_mig_crochet_menus_wpml( true );
	foreach ( $ditl_copies_a_creer as $ditl_lang ) {
		$ditl_menu_id = wp_update_nav_menu_object( 0, array( 'menu-name' => $ditl_mig_menu_copie_noms[ $ditl_lang ] ) );
		if ( is_wp_error( $ditl_menu_id ) || ! $ditl_menu_id ) {
			ditl_mig_crochet_menus_wpml( false, $ditl_retires );
			WP_CLI::error( sprintf( 'Creation du menu %s impossible : %s', $ditl_mig_menu_copie_noms[ $ditl_lang ], is_wp_error( $ditl_menu_id ) ? $ditl_menu_id->get_error_message() : '?' ) );
		}
		$ditl_sauvegarde['menus_crees'][ $ditl_lang ] = (int) $ditl_menu_id;
		update_option( $ditl_mig_option, $ditl_sauvegarde, false );
		$ditl_attendus_t[] = ditl_mig_menu_tt( $ditl_menu_id );
		++$ditl_ecritures;

		foreach ( ditl_mig_elements_menu( $ditl_modele_tt ) as $ditl_el ) {
			$ditl_source = get_post( $ditl_el );
			$ditl_m      = get_post_meta( $ditl_el );
			$ditl_val    = function ( $cle ) use ( $ditl_m ) {
				return isset( $ditl_m[ $cle ][0] ) ? maybe_unserialize( $ditl_m[ $cle ][0] ) : '';
			};
			if ( (int) $ditl_val( '_menu_item_menu_item_parent' ) ) {
				ditl_mig_crochet_menus_wpml( false, $ditl_retires );
				WP_CLI::error( sprintf( 'L\'element %d du menu modele a un parent : copie a plat impossible, adapter le script.', $ditl_el ) );
			}
			$ditl_classes = $ditl_val( '_menu_item_classes' );
			$ditl_nouvel  = wp_update_nav_menu_item(
				$ditl_menu_id,
				0,
				array(
					'menu-item-object-id'   => (int) $ditl_val( '_menu_item_object_id' ),
					'menu-item-object'      => (string) $ditl_val( '_menu_item_object' ),
					'menu-item-parent-id'   => 0,
					'menu-item-position'    => (int) $ditl_source->menu_order,
					'menu-item-type'        => (string) $ditl_val( '_menu_item_type' ),
					'menu-item-title'       => $ditl_source->post_title,
					'menu-item-url'         => (string) $ditl_val( '_menu_item_url' ),
					'menu-item-description' => $ditl_source->post_content,
					'menu-item-attr-title'  => $ditl_source->post_excerpt,
					'menu-item-target'      => (string) $ditl_val( '_menu_item_target' ),
					'menu-item-classes'     => is_array( $ditl_classes ) ? implode( ' ', $ditl_classes ) : (string) $ditl_classes,
					'menu-item-xfn'         => (string) $ditl_val( '_menu_item_xfn' ),
					'menu-item-status'      => $ditl_source->post_status,
				)
			);
			if ( is_wp_error( $ditl_nouvel ) ) {
				ditl_mig_crochet_menus_wpml( false, $ditl_retires );
				WP_CLI::error( sprintf( 'Copie de l\'element %d impossible : %s', $ditl_el, $ditl_nouvel->get_error_message() ) );
			}
			$ditl_attendus_p[] = (int) $ditl_nouvel;
			++$ditl_ecritures;
		}
		$ditl_copies[ $ditl_lang ] = (int) $ditl_menu_id;
		WP_CLI::log( sprintf( '  Menu "%s" (%d) : cree, %d elements copies du menu %d.', $ditl_mig_menu_copie_noms[ $ditl_lang ], $ditl_menu_id, count( ditl_mig_elements_menu( ditl_mig_menu_tt( $ditl_menu_id ) ) ), $ditl_mig_menu_modele ) );
	}
	ditl_mig_crochet_menus_wpml( false, $ditl_retires );

	// Les copies rejoignent le groupe des pieds de page.
	foreach ( $ditl_groupes_menus as $ditl_i => $ditl_groupe ) {
		if ( 'menus Pieds de page' !== $ditl_groupe['libelle'] ) {
			continue;
		}
		foreach ( $ditl_copies as $ditl_lang => $ditl_menu_id ) {
			$ditl_groupes_menus[ $ditl_i ]['membres'][ $ditl_mig_codes[ $ditl_lang ] ] = ditl_mig_menu_tt( $ditl_menu_id );
		}
	}
	$ditl_groupes_elements = ditl_mig_groupes_elements( $ditl_groupes_menus, $ditl_selecteurs );
}

// 7.3 Langues et liaisons (jusqu'a 3 passes, la deuxieme ne sert qu'aux
// cas de deplacement entre groupes).
$ditl_tous = array_merge( $ditl_groupes, $ditl_groupes_menus, $ditl_groupes_elements );
for ( $ditl_passe = 1; $ditl_passe <= 3; $ditl_passe++ ) {
	$ditl_ecritures_passe = 0;
	foreach ( $ditl_tous as $ditl_groupe ) {
		if ( ditl_mig_ecarts_groupe( $ditl_groupe ) ) {
			$ditl_ecritures_passe += ditl_mig_appliquer_groupe( $ditl_groupe );
		}
	}
	$ditl_ecritures += $ditl_ecritures_passe;
	WP_CLI::log( sprintf( '  Passe %d : %d appel(s) a wpml_set_element_language_details.', $ditl_passe, $ditl_ecritures_passe ) );
	if ( 0 === $ditl_ecritures_passe ) {
		break;
	}
	ditl_mig_vider_caches();
}

// 7.4 Emplacements (valeur brute : seules les cles en ecart changent, le
// filtre de WPML qui convertirait tous les menus est retire le temps de
// l'ecriture).
if ( $ditl_lieux_ecart ) {
	$ditl_option_mods  = 'theme_mods_' . get_option( 'stylesheet' );
	$ditl_mods         = get_option( $ditl_option_mods );
	$ditl_mods         = is_array( $ditl_mods ) ? $ditl_mods : array();
	$ditl_retires_mods = ditl_mig_crochet_menus_wpml( true, array(), 'pre_update_option_' . $ditl_option_mods );
	foreach ( $ditl_lieux_ecart as $ditl_lieu => $ditl_menu_id ) {
		$ditl_mods['nav_menu_locations'][ $ditl_lieu ] = (int) $ditl_menu_id;
	}
	update_option( $ditl_option_mods, $ditl_mods );
	ditl_mig_crochet_menus_wpml( false, $ditl_retires_mods );
	++$ditl_ecritures;
	WP_CLI::log( '  Emplacements de menus mis a jour.' );
}

// 7.5 Titre de l'accueil francais (parametre).
if ( $ditl_renommer ) {
	$ditl_sauvegarde['titre_accueil'] = $ditl_titre_actuel;
	update_option( $ditl_mig_option, $ditl_sauvegarde, false );
	$wpdb->update( $wpdb->posts, array( 'post_title' => $ditl_mig_titre_accueil_fr ), array( 'ID' => 3075 ), array( '%s' ), array( '%d' ) );
	clean_post_cache( 3075 );
	$ditl_attendus_p[] = 3075;
	++$ditl_ecritures;
	WP_CLI::log( sprintf( '  Titre de 3075 : "%s" -> "%s".', $ditl_titre_actuel, $ditl_mig_titre_accueil_fr ) );
}

if ( $ditl_suspendu ) {
	WPML_Post_Translation_Metadata_Initializer::resume();
}
ditl_mig_vider_caches();
flush_rewrite_rules( false );

// ---------------------------------------------------------------------------
// 8. Controles : diff des donnees, etat final.
// ---------------------------------------------------------------------------

WP_CLI::log( '--- Controles ---' );

$ditl_diff = ditl_mig_diff( $ditl_photo_avant, ditl_mig_photo( $ditl_mig_types_photo ), $ditl_attendus_p, $ditl_attendus_t );
ditl_mig_rapport_diff( $ditl_diff, 'Diff des donnees' );
if ( ditl_mig_total_diff( $ditl_diff ) > 0 ) {
	if ( $ditl_diff['posts'] || $ditl_diff['termes'] ) {
		WP_CLI::warning( 'Lignes wp_posts ou termes modifiees : non restaurees automatiquement, a examiner (sauvegarde de la base).' );
	}
	$ditl_restaures = ditl_mig_restaurer_metas( $ditl_diff );
	$ditl_ecritures += $ditl_restaures;
	WP_CLI::log( sprintf( '  %d meta(s) restauree(s) a leur valeur d\'avant.', $ditl_restaures ) );
	$ditl_diff = ditl_mig_diff( $ditl_photo_avant, ditl_mig_photo( $ditl_mig_types_photo ), $ditl_attendus_p, $ditl_attendus_t );
	ditl_mig_rapport_diff( $ditl_diff, 'Diff apres restauration' );
}

$ditl_restes = 0;
foreach ( array_merge( $ditl_groupes, $ditl_groupes_menus, $ditl_groupes_elements ) as $ditl_groupe ) {
	$ditl_ecarts = ditl_mig_ecarts_groupe( $ditl_groupe );
	if ( $ditl_ecarts ) {
		++$ditl_restes;
		WP_CLI::warning( sprintf( '%s : %s', $ditl_groupe['libelle'], implode( ' ; ', $ditl_ecarts ) ) );
	}
}
WP_CLI::log( sprintf( '  Etat final : %d groupe(s) controle(s), %d non conforme(s).', count( $ditl_groupes ) + count( $ditl_groupes_menus ) + count( $ditl_groupes_elements ), $ditl_restes ) );
foreach ( $ditl_notes as $ditl_note ) {
	WP_CLI::log( '  NOTE : ' . $ditl_note );
}

if ( $ditl_restes > 0 || ditl_mig_total_diff( $ditl_diff ) > 0 ) {
	WP_CLI::error( sprintf( 'Migration incomplete (%d groupe(s) non conforme(s), %d difference(s) de donnees) apres %d ecriture(s) : examiner, retour possible par le mode annuler.', $ditl_restes, ditl_mig_total_diff( $ditl_diff ), $ditl_ecritures ) );
}
WP_CLI::success( sprintf( 'Migration WPML terminee : %d ecriture(s). Etat final conforme, diff des donnees nul hors attendus.', $ditl_ecritures ) );
