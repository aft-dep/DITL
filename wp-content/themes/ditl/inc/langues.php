<?php
/**
 * Langues du site sous WPML (phase 2) : ce que Polylang produisait lui-meme.
 *
 * - Selecteur de langue du menu principal : meme emplacement (dernier
 *   element du menu de chaque langue) et meme rendu que l'element
 *   "#pll_switcher" de Polylang (menu deroulant, drapeau + nom natif, langue
 *   courante en tete ; sous-menu de toutes les langues, sauf dans le menu
 *   anglais qui ne repetait pas la langue courante) ; langue sans traduction
 *   = lien vers l'accueil de cette langue. Balisage et styles en ligne repris
 *   de Polylang 3.9 (classes polylang-item, lang-item-<code>, pll-*), donc
 *   rendu identique sans aucune feuille de style supplementaire.
 * - Balises og:locale:alternate de Yoast SEO (une par langue traduite).
 * - Administration en francais : WPML impose sinon la langue par defaut du
 *   site (anglais) a tout compte sans langue de profil.
 * - Nouvelle traduction d'une page a gabarit (lien "+" de WPML) : modele et
 *   champs "copy-once" de l'original recopies des la creation de la page
 *   vierge (sinon la traduction nait vide, voir plus bas).
 *
 * Sous Polylang (retour arriere) : rien n'est ajoute, l'extension produit
 * elle-meme selecteur et og:locale:alternate, l'administration suit deja
 * la langue du site.
 *
 * Drapeaux : copies des SVG de Polylang (wpsyntex/flags, domaine public
 * CC0) dans assets/images/drapeaux/, servis en data URI comme Polylang
 * (aucune requete supplementaire).
 *
 * Compatibilite requise : PHP 7.4 et PHP 8.x.
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Identifiant fictif de l'element parent du selecteur (hors de la plage des
 * publications ; entier, car WordPress en deduit les classes de l'element
 * parent). Les sous-elements prennent "<identifiant>-<code>", comme Polylang.
 */
define( 'DITL_SELECTEUR_LANGUES_ID', 2000000000 );

/**
 * Emplacement de menu qui porte le selecteur.
 */
define( 'DITL_SELECTEUR_LANGUES_EMPLACEMENT', 'primary' );

/**
 * Indique si les ajouts de ce module doivent etre produits (WPML actif).
 *
 * @return bool
 */
function ditl_langues_actif() {
	return function_exists( 'ditl_ml_extension' ) && 'wpml' === ditl_ml_extension();
}

/* -------------------------------------------------------------------------
 * wpml-config.xml du theme.
 * ---------------------------------------------------------------------- */

/**
 * Fait lire le wpml-config.xml du theme enfant par WPML.
 *
 * WPML_Config::load_theme_wpml_config() (WPML 5.4) s'arrete avant le theme
 * enfant quand l'index de configurations distant de WPML fournit celle du
 * theme parent (cas d'Astra) : sans ce filtre, aucune declaration du theme
 * (types, taxonomies, champs des fiches, des pays, des termes et des pages a
 * gabarit) n'est appliquee. Sans effet si WPML lit deja le fichier.
 *
 * @param array $sources Fichiers (chemins) et configurations deja lus.
 * @return array
 */
function ditl_langues_config_wpml_theme( $sources ) {
	$fichier = get_stylesheet_directory() . '/wpml-config.xml';

	if ( ! is_array( $sources ) || get_stylesheet_directory() === get_template_directory() || ! is_readable( $fichier ) ) {
		return $sources;
	}

	foreach ( $sources as $source ) {
		if ( is_string( $source ) && realpath( $source ) === realpath( $fichier ) ) {
			return $sources;
		}
	}

	$sources[] = $fichier;

	return $sources;
}
add_filter( 'wpml_config_sources', 'ditl_langues_config_wpml_theme' );

/* -------------------------------------------------------------------------
 * Selecteur de langue du menu principal.
 * ---------------------------------------------------------------------- */

/**
 * Langues dont le menu ne repete pas la langue courante dans le sous-menu
 * (reglage "masquer la langue courante" de l'element Polylang : menu
 * anglais seulement).
 *
 * @return string[] Codes de langue du theme.
 */
function ditl_selecteur_langues_sans_courante() {
	return (array) apply_filters( 'ditl_selecteur_langues_sans_courante', array( 'en' ) );
}

/**
 * Fichier de drapeau par code de langue du theme.
 *
 * @return string[] Tableau [code => nom du fichier SVG sans extension].
 */
function ditl_selecteur_drapeaux() {
	return array(
		'fr' => 'fr',
		'en' => 'gb',
		'pt' => 'pt',
		'es' => 'es',
		'de' => 'de',
	);
}

/**
 * Balisage du drapeau d'une langue (image SVG en data URI, encodage et
 * styles de Polylang).
 *
 * @param string $code Code de langue du theme.
 * @return string Balisage, ou chaine vide si aucun drapeau.
 */
function ditl_selecteur_drapeau( $code ) {
	static $memo = array();

	if ( isset( $memo[ $code ] ) ) {
		return $memo[ $code ];
	}

	$drapeaux = ditl_selecteur_drapeaux();
	$fichier  = isset( $drapeaux[ $code ] ) ? get_stylesheet_directory() . '/assets/images/drapeaux/' . $drapeaux[ $code ] . '.svg' : '';
	$svg      = '' !== $fichier && is_readable( $fichier ) ? (string) file_get_contents( $fichier ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- fichier local du theme.

	if ( '' === $svg ) {
		$memo[ $code ] = '';

		return '';
	}

	// Encodage de Polylang (PLL_Language::encode_svg).
	$source = str_replace(
		array( '"', '<', '>', '#', "\n", "\r", ' ' ),
		array( "'", '%3C', '%3E', '%23', '', '', '%20' ),
		$svg
	);

	$memo[ $code ] = sprintf(
		'<span class="pll-switcher-flag" style="%1$s"><img src="data:image/svg+xml,%2$s" alt="" width="18" height="12" style="display:block;object-fit:cover;object-position:center;width:100%%;height:100%%" /></span>',
		esc_attr( 'display:inline-block;flex-shrink:0;width:var(--pll-flag-width,18px);overflow:hidden;border-radius:calc(var(--pll-flag-border-radius,0)*.5*1%);aspect-ratio:3/2' ),
		$source
	);

	return $memo[ $code ];
}

/**
 * Libelle d'une langue dans le selecteur : drapeau + nom natif.
 *
 * @param array $langue Langue (voir ditl_ml_langues_selecteur()).
 * @return string Balisage.
 */
function ditl_selecteur_libelle( array $langue ) {
	$drapeau = ditl_selecteur_drapeau( $langue['code'] );
	$style   = '' === $drapeau ? '' : ' style="margin-inline-start:var(--pll-flag-label-spacing,0.3em);writing-mode:horizontal-tb"';

	return $drapeau . sprintf( '<span class="pll-switcher-label"%1$s>%2$s</span>', $style, esc_html( $langue['nom'] ) );
}

/**
 * URL d'une langue dans le selecteur. Pour une langue traduite, le filtre
 * ditl_ml_url_traduction permet de completer l'URL (parcours de la boite a
 * outils, inc/boite/front.php), comme pll_translation_url sous Polylang.
 *
 * @param array $langue Langue (voir ditl_ml_langues_selecteur()).
 * @return string URL.
 */
function ditl_selecteur_url( array $langue ) {
	$url = $langue['url'];

	if ( $langue['traduite'] ) {
		$filtree = apply_filters( 'ditl_ml_url_traduction', $url, $langue['code'] );
		$url     = is_string( $filtree ) && '' !== $filtree ? $filtree : $url;
	}

	return $url;
}

/**
 * Classes d'une langue (classes de Polylang, sans l'identifiant numerique
 * de son terme de langue, qu'aucune regle CSS n'utilise).
 *
 * @param array $langue Langue (voir ditl_ml_langues_selecteur()).
 * @return string[] Classes.
 */
function ditl_selecteur_classes( array $langue ) {
	$classes = array( 'polylang-item', 'lang-item', 'lang-item-' . sanitize_html_class( $langue['code'] ) );

	if ( $langue['courante'] ) {
		$classes[] = 'current-lang';
	}

	if ( ! $langue['traduite'] ) {
		$classes[] = 'no-translation';
	}

	return $classes;
}

/**
 * Element de menu du selecteur, construit sur le modele d'un element
 * existant du meme menu (memes proprietes que les elements de WordPress).
 *
 * @param WP_Post|object $modele  Element existant du menu.
 * @param int|string     $id      Identifiant de l'element.
 * @param int            $ordre   Ordre dans le menu (unique).
 * @param string         $titre   Libelle (HTML).
 * @param string         $url     Cible du lien.
 * @param string[]       $classes Classes.
 * @return object Element de menu.
 */
function ditl_selecteur_element( $modele, $id, $ordre, $titre, $url, array $classes ) {
	$element = clone $modele;

	$element->ID               = $id;
	$element->db_id            = $id;
	$element->menu_item_parent = 0;
	$element->object_id        = (string) $id;
	$element->object           = 'custom';
	$element->type             = 'custom';
	$element->type_label       = __( 'Custom Link' );
	$element->title            = $titre;
	$element->url              = $url;
	$element->target           = '';
	$element->attr_title       = '';
	$element->description      = '';
	$element->xfn              = '';
	$element->classes          = $classes;
	$element->menu_order       = $ordre;
	$element->post_parent      = 0;
	$element->current          = false;
	$element->ditl_selecteur   = true;

	return $element;
}

/**
 * Indique si un menu est celui de l'emplacement du selecteur (dans
 * n'importe quelle langue : WPML sert la traduction du menu affecte).
 *
 * @param WP_Term $menu Menu.
 * @return bool
 */
function ditl_selecteur_est_menu_principal( $menu ) {
	$emplacements = get_nav_menu_locations();

	if ( ! $menu instanceof WP_Term || empty( $emplacements[ DITL_SELECTEUR_LANGUES_EMPLACEMENT ] ) ) {
		return false;
	}

	$defaut = ditl_ml_code_extension( ditl_ml_langue_defaut() );
	$menu_a = (int) apply_filters( 'wpml_object_id', (int) $menu->term_id, 'nav_menu', true, $defaut );
	$menu_b = (int) apply_filters( 'wpml_object_id', (int) $emplacements[ DITL_SELECTEUR_LANGUES_EMPLACEMENT ], 'nav_menu', true, $defaut );

	return $menu_a > 0 && $menu_a === $menu_b;
}

/**
 * Ajoute le selecteur en fin de menu principal (meme etape que Polylang :
 * avant le calcul des classes "courantes" par wp_nav_menu()).
 *
 * @param array   $elements Elements du menu.
 * @param WP_Term $menu     Menu.
 * @return array Elements completes.
 */
function ditl_selecteur_ajouter( $elements, $menu ) {
	if ( ! ditl_langues_actif() || is_admin() || ! is_array( $elements ) || array() === $elements || doing_action( 'customize_register' ) ) {
		return $elements;
	}

	if ( ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) || ! ditl_selecteur_est_menu_principal( $menu ) ) {
		return $elements;
	}

	$langues  = ditl_ml_langues_selecteur();
	$courante = ditl_ml_langue_courante();

	if ( ! isset( $langues[ $courante ] ) ) {
		return $elements;
	}

	$ordre  = 0;
	$modele = null;

	foreach ( $elements as $element ) {
		if ( is_object( $element ) && isset( $element->menu_order ) && (int) $element->menu_order >= $ordre ) {
			$ordre  = (int) $element->menu_order;
			$modele = $element;
		}
	}

	if ( null === $modele ) {
		return $elements;
	}

	$id     = DITL_SELECTEUR_LANGUES_ID;
	$parent = ditl_selecteur_element(
		$modele,
		$id,
		++$ordre,
		ditl_selecteur_libelle( $langues[ $courante ] ),
		ditl_selecteur_url( $langues[ $courante ] ),
		array_merge( array( '' ), ditl_selecteur_classes( $langues[ $courante ] ), array( 'pll-parent-menu-item', 'pll-aspect-ratio-32' ) )
	);

	$elements[] = $parent;
	$premier    = true;
	$masquer    = in_array( $courante, ditl_selecteur_langues_sans_courante(), true );

	foreach ( $langues as $code => $langue ) {
		if ( $masquer && $code === $courante ) {
			continue;
		}

		$classes = ditl_selecteur_classes( $langue );

		if ( $premier ) {
			$classes[] = 'lang-item-first';
			$premier   = false;
		}

		$enfant = ditl_selecteur_element(
			$modele,
			$id . '-' . $code,
			++$ordre,
			ditl_selecteur_libelle( $langue ),
			ditl_selecteur_url( $langue ),
			$classes
		);

		$enfant->db_id            = 0;
		$enfant->menu_item_parent = $id;
		$enfant->ditl_langue      = str_replace( '_', '-', $langue['locale'] );

		$elements[] = $enfant;
	}

	return $elements;
}
add_filter( 'wp_get_nav_menu_items', 'ditl_selecteur_ajouter', 20, 2 );

/**
 * Classes "courantes" du selecteur, comme sous Polylang :
 * - la langue courante n'est pas l'element "actif" du menu (classe
 *   current-menu-item retiree) ;
 * - lien vers l'accueil de la langue : classes current_page_item et
 *   menu-item-home. WordPress compare l'URL a home_url() SANS barre finale ;
 *   WPML renvoie l'accueil d'une langue AVEC barre finale (/fr/) et les
 *   classes manqueraient sur les accueils FR, PT, ES et DE (Polylang les
 *   produisait : couleur de lien actif de l'element parent).
 *
 * @param array $elements Elements du menu, classes calculees.
 * @return array
 */
function ditl_selecteur_classes_courantes( $elements ) {
	$accueil = untrailingslashit( set_url_scheme( home_url() ) );

	foreach ( (array) $elements as $element ) {
		if ( ! is_object( $element ) || empty( $element->ditl_selecteur ) || ! is_array( $element->classes ) ) {
			continue;
		}

		$element->classes = array_values( $element->classes );

		$courant = in_array( 'current-menu-item', $element->classes, true );
		$ajouts  = array();

		if ( untrailingslashit( set_url_scheme( (string) $element->url ) ) === $accueil ) {
			if ( $courant && ! in_array( 'current_page_item', $element->classes, true ) ) {
				$ajouts[] = 'current_page_item';
			}

			if ( ! in_array( 'menu-item-home', $element->classes, true ) ) {
				$ajouts[] = 'menu-item-home';
			}
		}

		if ( array() !== $ajouts ) {
			// Meme position que les classes ajoutees par WordPress.
			$position         = array_search( 'menu-item-object-custom', $element->classes, true );
			$position         = false === $position ? count( $element->classes ) : (int) $position + 1;
			$element->classes = array_merge( array_slice( $element->classes, 0, $position ), $ajouts, array_slice( $element->classes, $position ) );
		}

		if ( in_array( 'current-lang', $element->classes, true ) ) {
			$element->current = false;
			$element->classes = array_values( array_diff( $element->classes, array( 'current-menu-item' ) ) );
		}
	}

	return $elements;
}
add_filter( 'wp_nav_menu_objects', 'ditl_selecteur_classes_courantes' );

/**
 * Attributs lang et hreflang des liens du sous-menu (locale au format
 * fr-FR, comme Polylang).
 *
 * @param array  $attributs Attributs du lien.
 * @param object $element   Element de menu.
 * @return array
 */
function ditl_selecteur_attributs_lien( $attributs, $element ) {
	if ( is_object( $element ) && ! empty( $element->ditl_langue ) ) {
		$attributs['lang']     = $element->ditl_langue; // Echappe par Walker_Nav_Menu.
		$attributs['hreflang'] = $attributs['lang'];
	}

	return $attributs;
}
add_filter( 'nav_menu_link_attributes', 'ditl_selecteur_attributs_lien', 10, 2 );

/* -------------------------------------------------------------------------
 * og:locale:alternate (Yoast SEO).
 * ---------------------------------------------------------------------- */

if ( class_exists( 'Yoast\WP\SEO\Presenters\Abstract_Indexable_Presenter' ) && ! class_exists( 'DITL_Og_Locale_Alternatif' ) ) {
	/**
	 * Balise og:locale:alternate (meme sortie que la classe PLL_WPSEO_OGP de
	 * Polylang).
	 */
	final class DITL_Og_Locale_Alternatif extends Yoast\WP\SEO\Presenters\Abstract_Indexable_Presenter {
		/**
		 * Locale annoncee.
		 *
		 * @var string
		 */
		private $locale;

		/**
		 * Constructeur.
		 *
		 * @param string $locale Locale (ex. en_GB).
		 */
		public function __construct( $locale ) {
			$this->locale = (string) $locale;
		}

		/**
		 * Balise.
		 *
		 * @return string
		 */
		public function present() {
			return sprintf( '<meta property="og:locale:alternate" content="%s" />', esc_attr( $this->get() ) );
		}

		/**
		 * Valeur brute.
		 *
		 * @return string
		 */
		public function get() {
			return $this->locale;
		}
	}
}

/**
 * Ajoute apres og:locale une balise og:locale:alternate par autre langue
 * traduite (regle de Polylang : langues dont la page a une traduction,
 * locale unique).
 *
 * @param array $presentateurs Presentateurs de Yoast.
 * @return array
 */
function ditl_langues_og_locale_alternate( $presentateurs ) {
	if ( ! ditl_langues_actif() || ! is_array( $presentateurs ) || ! class_exists( 'DITL_Og_Locale_Alternatif' ) ) {
		return $presentateurs;
	}

	$locales = array();

	foreach ( ditl_ml_langues_selecteur() as $langue ) {
		if ( ! $langue['courante'] && $langue['traduite'] && '' !== $langue['locale'] ) {
			$locales[] = $langue['locale'];
		}
	}

	$locales = array_unique( $locales );
	$liste   = array();

	foreach ( $presentateurs as $presentateur ) {
		$liste[] = $presentateur;

		if ( $presentateur instanceof Yoast\WP\SEO\Presenters\Open_Graph\Locale_Presenter ) {
			foreach ( $locales as $locale ) {
				$liste[] = new DITL_Og_Locale_Alternatif( $locale );
			}
		}
	}

	return $liste;
}
add_filter( 'wpseo_frontend_presenters', 'ditl_langues_og_locale_alternate' );

/* -------------------------------------------------------------------------
 * Administration en francais.
 * ---------------------------------------------------------------------- */

/**
 * Locale de l'administration : celle du site (Reglages > General, fr_FR)
 * au lieu de la langue par defaut de WPML. Un compte qui a choisi une
 * langue dans son profil la garde (WordPress lit la langue du profil avant
 * get_locale()). Requetes AJAX : seulement celles parties de
 * l'administration (celles du site public gardent la langue de la page).
 *
 * @param string $locale Locale calculee (WPML : priorite 10).
 * @return string
 */
function ditl_langues_locale_admin( $locale ) {
	if ( ! ditl_langues_actif() || ! is_admin() ) {
		return $locale;
	}

	if ( wp_doing_ajax() && 0 !== strpos( (string) wp_get_raw_referer(), admin_url() ) ) {
		return $locale;
	}

	$site = (string) get_option( 'WPLANG' );

	return '' !== $site ? $site : $locale;
}

/*
 * Le theme est charge APRES les traductions du coeur (wp-settings.php :
 * load_default_textdomain() puis functions.php) et apres celles que les
 * extensions ont deja chargees : la locale de l'administration est donc
 * relevee avant le filtre, puis les traductions deja chargees sont
 * rechargees dans la bonne locale (meme sequence que WP_Locale_Switcher,
 * sans basculer la langue des contenus de WPML).
 */
$GLOBALS['ditl_langues_locale_chargee'] = ( is_admin() && ditl_langues_actif() ) ? determine_locale() : '';
add_filter( 'locale', 'ditl_langues_locale_admin', 20 );

/**
 * Recharge les traductions deja chargees si la locale de l'administration
 * a change avec le filtre ci-dessus.
 */
function ditl_langues_recharger_traductions_admin() {
	global $l10n, $wp_locale, $wp_locale_switcher;

	$chargee = isset( $GLOBALS['ditl_langues_locale_chargee'] ) ? (string) $GLOBALS['ditl_langues_locale_chargee'] : '';

	if ( '' === $chargee || ! is_admin() || ! ditl_langues_actif() ) {
		return;
	}

	$voulue = determine_locale();

	if ( $voulue === $chargee ) {
		return;
	}

	$domaines = $l10n ? array_keys( $l10n ) : array();

	load_default_textdomain( $voulue );

	foreach ( $domaines as $domaine ) {
		if ( 'default' === $domaine ) {
			continue;
		}

		unload_textdomain( $domaine, true );
		get_translations_for_domain( $domaine );
	}

	$wp_locale = new WP_Locale(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- meme sequence que WP_Locale_Switcher.

	if ( class_exists( 'WP_Translation_Controller' ) ) {
		WP_Translation_Controller::get_instance()->set_locale( $voulue );
	}

	// Locale d'origine du selecteur de locales du coeur = la bonne.
	$wp_locale_switcher = new WP_Locale_Switcher(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$wp_locale_switcher->init();

	$GLOBALS['ditl_langues_locale_chargee'] = $voulue;

	/** This action is documented in wp-includes/class-wp-locale-switcher.php */
	do_action( 'change_locale', $voulue );
}
add_action( 'after_setup_theme', 'ditl_langues_recharger_traductions_admin', 0 );

/* -------------------------------------------------------------------------
 * Nouvelle traduction d'une page a gabarit (lien "+" de WPML).
 * ---------------------------------------------------------------------- */

/**
 * Pre-remplit une traduction creee par le "+" de WPML depuis son original.
 *
 * Le "+" ouvre post-new.php?post_type=page&trid=..&lang=..&source_lang=.. :
 * la page vierge n'a ni modele ni champs DiTL. Sans ce pre-remplissage,
 * l'editeur de blocs s'ouvre, et a l'enregistrement nos metaboxes
 * (save_post_page) ecrivent des champs VIDES apres la recopie "copy-once" de
 * WPML (wpml_after_save_post) : la traduction nait vide et la recopie est
 * marquee faite. On recopie donc des la creation de la page vierge, sur
 * cette page seulement : le modele de l'original (ecran classique et
 * metaboxes du gabarit) et les champs declares "copy-once" dans
 * wpml-config.xml qu'elle n'a pas encore. Les metaboxes s'affichent alors
 * remplies avec le contenu de l'original, a traduire.
 *
 * @param int     $post_id ID de la page vierge (auto-draft).
 * @param WP_Post $post    Page vierge.
 */
function ditl_langues_preremplir_traduction( $post_id, $post ) {
	if ( ! ditl_langues_actif() || ! is_admin() || 'post-new.php' !== ( isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '' ) ) {
		return;
	}

	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type || 'auto-draft' !== $post->post_status ) {
		return;
	}

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- lecture des parametres du lien "+" de WPML, aucune action sur un contenu existant.
	$trid   = isset( $_GET['trid'] ) ? absint( $_GET['trid'] ) : 0;
	$source = isset( $_GET['source_lang'] ) ? sanitize_key( wp_unslash( $_GET['source_lang'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	if ( $trid <= 0 || '' === $source ) {
		return;
	}

	$membres = apply_filters( 'wpml_get_element_translations', null, $trid, 'post_page' );

	if ( ! is_array( $membres ) || ! isset( $membres[ $source ] ) || empty( $membres[ $source ]->element_id ) ) {
		return;
	}

	$original_id = (int) $membres[ $source ]->element_id;
	$original    = get_post( $original_id );

	if ( ! $original instanceof WP_Post || 'page' !== $original->post_type || ! current_user_can( 'edit_post', $original_id ) ) {
		return;
	}

	// Gabarits DiTL : ceux sans contenu (tout vient des champs), l'E-learning
	// (modele seul : ses modules sont propres a chaque langue) et le Hub
	// (cartes recopiees une fois, voir wpml-config.xml).
	$modele   = get_page_template_slug( $original );
	$sans_contenu = function_exists( 'ditl_gabarits_sans_contenu' ) ? ditl_gabarits_sans_contenu() : array();
	$gabarits     = $sans_contenu;
	if ( defined( 'DITL_TPL_ELEARNING' ) ) {
		$gabarits[] = DITL_TPL_ELEARNING;
	}
	if ( defined( 'DITL_TPL_HUB' ) ) {
		$gabarits[] = DITL_TPL_HUB;
	}

	if ( '' === $modele || ! in_array( $modele, $gabarits, true ) ) {
		return;
	}

	update_post_meta( $post_id, '_wp_page_template', $modele );

	global $sitepress;

	$copie_unique = ( $sitepress && method_exists( $sitepress, 'get_custom_fields_translation_settings' ) && defined( 'WPML_COPY_ONCE_CUSTOM_FIELD' ) )
		? (array) $sitepress->get_custom_fields_translation_settings( WPML_COPY_ONCE_CUSTOM_FIELD )
		: array();

	foreach ( $copie_unique as $cle ) {
		$cle = (string) $cle;

		if ( 0 !== strpos( $cle, '_ditl_' ) || metadata_exists( 'post', $post_id, $cle ) || ! metadata_exists( 'post', $original_id, $cle ) ) {
			continue;
		}

		foreach ( (array) get_post_meta( $original_id, $cle ) as $valeur ) {
			add_post_meta( $post_id, $cle, wp_slash( $valeur ) );
		}
	}

	// Gabarit sans contenu : pas de zone de contenu (comme a l'edition).
	if ( in_array( $modele, $sans_contenu, true ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
}
add_action( 'wp_insert_post', 'ditl_langues_preremplir_traduction', 10, 2 );

/* -------------------------------------------------------------------------
 * Redirections des deux pages reclassees dans leur langue a la bascule.
 * ---------------------------------------------------------------------- */

/**
 * Redirige en 301 les anciennes adresses des pages reclassees par
 * cli/migrer-wpml.php (parametre DITL_WPML_RECLASSER_PAGES_MAL_CLASSEES,
 * accord du client du 01/12/2026) : la page Projet espagnole 3132 etait
 * rangee en portugais (/pt/proyecto-ditl/) et la page Livrable 2 allemande
 * 4119 en espagnol (/es/produkt-2/). Iso-SEO : l'ancienne adresse indexee
 * mene a la nouvelle.
 *
 * Seulement si la page a bien change d'adresse (sans effet avant la bascule
 * ou sous Polylang). Pas de condition de 404 : WPML traduit la page demandee
 * dans la langue de l'adresse (/pt/proyecto-ditl/ servirait la page Projet
 * portugaise, /es/produkt-2/ le Livrable 2 espagnol) et redirect_canonical()
 * redirigerait vers celles-ci. Accroche a "wp" (avant template_redirect,
 * ou WPML et WordPress redirigent deja) : une redirection d'extension sur
 * "wp" (priorite 99) devancait aussi le theme. Chaine de requete conservee.
 */
function ditl_langues_redirection_pages_reclassees() {
	if ( ! ditl_langues_actif() ) {
		return;
	}

	$anciennes = array(
		'/pt/proyecto-ditl/' => 3132,
		'/es/produkt-2/'     => 4119,
	);

	$chemin = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compare a une liste fermee.
	$chemin = trailingslashit( strtolower( $chemin ) );

	if ( ! isset( $anciennes[ $chemin ] ) || 'publish' !== get_post_status( $anciennes[ $chemin ] ) ) {
		return;
	}

	// WPML ajuste les ID a la langue courante (celle de l'ancienne adresse) :
	// l'adresse de la page est calculee dans sa propre langue.
	$langue  = apply_filters( 'wpml_element_language_code', null, array( 'element_id' => $anciennes[ $chemin ], 'element_type' => 'page' ) );
	$langue0 = apply_filters( 'wpml_current_language', null );
	do_action( 'wpml_switch_language', $langue );
	$cible = get_permalink( $anciennes[ $chemin ] );
	do_action( 'wpml_switch_language', $langue0 );

	if ( ! $cible || trailingslashit( (string) wp_parse_url( $cible, PHP_URL_PATH ) ) === $chemin ) {
		return;
	}

	$requete = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- recopiee telle quelle sur la meme origine.

	wp_safe_redirect( '' !== $requete ? $cible . '?' . $requete : $cible, 301 );
	exit;
}
add_action( 'wp', 'ditl_langues_redirection_pages_reclassees', 1 );
