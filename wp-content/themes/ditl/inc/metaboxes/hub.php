<?php
/**
 * Metabox du gabarit "Hub" (page de rubrique a cartes).
 *
 * Contrat de metas (FIGE - inc/hub.php s'appuie dessus) :
 * - _ditl_hub_cartes (string) : JSON [{page_id, image_id, titre, texte}]
 *                               Cartes affichees sous le contenu de la page,
 *                               dans l'ordre :
 *                               - page_id  : page cible, dans n'importe quelle
 *                                 langue : la carte mene a sa traduction dans
 *                                 la langue de la page affichee, et n'est pas
 *                                 affichee tant que cette traduction n'existe
 *                                 pas (ou n'est pas publiee) ;
 *                               - image_id : illustration (decorative) ;
 *                               - titre    : titre de la carte (texte simple,
 *                                 facultatif : titre de la page cible sinon) ;
 *                               - texte    : courte presentation, HTML riche
 *                                 (facultatif).
 *
 * Le titre et le texte d'introduction de la page restent ceux de l'editeur de
 * WordPress (le gabarit reprend le modele de page d'Astra) : la metabox ne
 * gere que les cartes. Elle n'est visible que lorsque le modele de page
 * "Hub" est selectionne (bascule geree en JS).
 *
 * Compatibilite requise : PHP 7.4 (production actuelle) et PHP 8.x (cible).
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Valeur de _wp_page_template declenchant l'affichage de la metabox.
define( 'DITL_TPL_HUB', 'page-templates/hub.php' );

/**
 * Nettoie une carte {page_id, image_id, titre, texte}.
 *
 * @param array $carte Donnees brutes de la carte.
 * @return array Carte aux cles garanties et valeurs nettoyees.
 */
function ditl_hub_sanitize_carte( $carte ) {
	if ( ! is_array( $carte ) ) {
		$carte = array();
	}

	// Rejet des valeurs non scalaires (JSON inattendu) avant tout cast.
	foreach ( array( 'page_id', 'image_id', 'titre', 'texte' ) as $ditl_cle ) {
		if ( isset( $carte[ $ditl_cle ] ) && ! is_scalar( $carte[ $ditl_cle ] ) ) {
			$carte[ $ditl_cle ] = '';
		}
	}

	$page_id = isset( $carte['page_id'] ) ? absint( $carte['page_id'] ) : 0;

	return array(
		'page_id'  => $page_id > 0 && 'page' === get_post_type( $page_id ) ? $page_id : 0,
		'image_id' => isset( $carte['image_id'] ) ? absint( $carte['image_id'] ) : 0,
		'titre'    => isset( $carte['titre'] ) ? sanitize_text_field( (string) $carte['titre'] ) : '',
		'texte'    => isset( $carte['texte'] ) ? wp_kses_post( (string) $carte['texte'] ) : '',
	);
}

/**
 * Nettoie la liste de cartes encodee en JSON.
 *
 * Une carte sans page cible est ignoree. Garde-fou : 100 cartes maximum.
 *
 * @param mixed $value Chaine JSON a nettoyer.
 * @return string Chaine JSON nettoyee (tableau vide si invalide).
 */
function ditl_hub_sanitize_cartes_json( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '[]';
	}

	$cartes = json_decode( (string) $value, true );

	if ( ! is_array( $cartes ) ) {
		return '[]';
	}

	$cartes  = array_slice( $cartes, 0, 100 );
	$propres = array();

	foreach ( $cartes as $carte ) {
		$carte = ditl_hub_sanitize_carte( $carte );

		if ( 0 === $carte['page_id'] ) {
			continue;
		}

		$propres[] = $carte;
	}

	return (string) wp_json_encode( $propres, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
}

/**
 * Declare la meta du gabarit (protegee, avec controle d'acces).
 */
function ditl_hub_register_meta() {
	register_post_meta(
		'page',
		'_ditl_hub_cartes',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => '[]',
			'sanitize_callback' => 'ditl_hub_sanitize_cartes_json',
			'auth_callback'     => 'ditl_meta_auth_callback',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'init', 'ditl_hub_register_meta' );

/**
 * Ajoute la metabox sur l'ecran d'edition des pages.
 */
function ditl_hub_add_metabox() {
	add_meta_box(
		'ditl-hub',
		__( 'Cartes de la page', 'ditl' ),
		'ditl_hub_render_metabox',
		'page',
		'normal',
		'high',
		array( '__block_editor_compatible_meta_box' => true )
	);
}
add_action( 'add_meta_boxes_page', 'ditl_hub_add_metabox' );

/**
 * Pages proposees comme cible d'une carte (toutes langues).
 *
 * @return array Liste [ID => libelle] des pages publiees, triees par titre.
 */
function ditl_hub_choix_pages() {
	// Toutes les langues : sans filtre de langue de l'extension multilingue.
	$pages = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'posts_per_page'   => 500,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => true,
			'no_found_rows'    => true,
		)
	);

	$choix = array();

	foreach ( $pages as $page ) {
		$langue = function_exists( 'ditl_ml_langue_post' ) ? ditl_ml_langue_post( $page->ID ) : '';

		/* translators: 1 : titre de la page, 2 : code de langue, 3 : ID de la page. */
		$choix[ $page->ID ] = sprintf( __( '%1$s [%2$s] (page %3$d)', 'ditl' ), '' !== $page->post_title ? $page->post_title : __( '(sans titre)', 'ditl' ), '' !== $langue ? $langue : '?', $page->ID );
	}

	return $choix;
}

/**
 * Affiche une ligne de carte (ligne existante ou modele JS).
 *
 * Reutilise le markup des lignes repetables (.ditl-section) : ajout,
 * suppression, tri, barre d'outils et editeur riche sont geres par le JS
 * commun (assets/admin/metabox-gabarits.js), le selecteur de media par la
 * mecanique .ditl-media-field partagee.
 *
 * @param string|int $index Index de la ligne (ou "%index%" pour le modele).
 * @param array      $choix Liste [ID => libelle] des pages proposees.
 * @param array      $carte Donnees de la carte (cles du contrat de meta).
 */
function ditl_hub_render_carte_row( $index, $choix, $carte = array() ) {
	$page_id  = isset( $carte['page_id'] ) ? absint( $carte['page_id'] ) : 0;
	$image_id = isset( $carte['image_id'] ) ? absint( $carte['image_id'] ) : 0;
	$titre    = isset( $carte['titre'] ) ? (string) $carte['titre'] : '';
	$texte    = isset( $carte['texte'] ) ? (string) $carte['texte'] : '';
	?>
	<div class="ditl-section">
		<label>
			<span class="ditl-field-label"><?php esc_html_e( 'Page vers laquelle la carte mene', 'ditl' ); ?></span>
			<select class="widefat" name="ditl_hub_page_id[]">
				<option value=""><?php esc_html_e( '- Choisir une page -', 'ditl' ); ?></option>
				<?php foreach ( $choix as $ditl_id => $ditl_libelle ) : ?>
					<option value="<?php echo esc_attr( (string) $ditl_id ); ?>"<?php selected( $page_id, (int) $ditl_id ); ?>><?php echo esc_html( $ditl_libelle ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<span class="ditl-field-label"><?php esc_html_e( 'Illustration', 'ditl' ); ?></span>
		<?php ditl_metabox_render_media_field( 'ditl_hub_image_id[]', $image_id ); ?>

		<label>
			<span class="ditl-field-label"><?php esc_html_e( 'Titre de la carte (facultatif)', 'ditl' ); ?></span>
			<input type="text" class="widefat" name="ditl_hub_titre[]" value="<?php echo esc_attr( $titre ); ?>" />
		</label>
		<p class="description"><?php esc_html_e( 'Laisser vide pour reprendre le titre de la page.', 'ditl' ); ?></p>

		<span class="ditl-field-label"><?php esc_html_e( 'Texte de la carte (facultatif)', 'ditl' ); ?></span>
		<textarea class="ditl-section-editor" data-ditl-editeur="simple" id="<?php echo esc_attr( 'ditl-hub-texte-' . $index ); ?>" name="ditl_hub_texte[]" rows="4"><?php echo esc_textarea( $texte ); ?></textarea>
	</div>
	<?php
}

/**
 * Affiche les champs de la metabox.
 *
 * @param WP_Post $post Page en cours d'edition.
 */
function ditl_hub_render_metabox( $post ) {
	wp_nonce_field( 'ditl_hub_save_' . $post->ID, 'ditl_hub_nonce' );

	$cartes = ditl_get_meta_json( $post->ID, '_ditl_hub_cartes' );
	$choix  = ditl_hub_choix_pages();
	?>
	<div class="ditl-metabox">
		<p class="description">
			<?php esc_html_e( 'Les cartes s\'affichent sous le texte de la page, dans l\'ordre de la liste. Une carte mene a la page choisie dans la langue de cette page, et ne s\'affiche pas tant que la page choisie n\'existe pas dans cette langue. Le titre et le texte de la page se modifient dans l\'editeur habituel.', 'ditl' ); ?>
		</p>

		<div class="ditl-field">
			<div class="ditl-sections-field" data-row-label="<?php echo esc_attr( /* translators: %d : numero d'ordre de la carte. */ __( 'Carte %d', 'ditl' ) ); ?>">
				<div class="ditl-sections">
					<?php foreach ( $cartes as $index => $carte ) : ?>
						<?php ditl_hub_render_carte_row( $index, $choix, is_array( $carte ) ? $carte : array() ); ?>
					<?php endforeach; ?>
				</div>
				<button type="button" class="button button-secondary ditl-section-add"><?php esc_html_e( 'Ajouter une carte', 'ditl' ); ?></button>
				<script type="text/html" class="ditl-section-template">
					<?php ditl_hub_render_carte_row( '%index%', $choix ); ?>
				</script>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Lit les cartes postees par la metabox.
 *
 * Le nonce est verifie en amont (ditl_metabox_peut_enregistrer).
 *
 * @return array Cartes nettoyees (lignes sans page cible ignorees).
 */
function ditl_hub_lire_cartes_post() {
	// Tableaux paralleles, l'ordre du DOM fait foi.
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verifie par l'appelant.
	$pages  = isset( $_POST['ditl_hub_page_id'] ) ? array_values( (array) wp_unslash( $_POST['ditl_hub_page_id'] ) ) : array();
	$images = isset( $_POST['ditl_hub_image_id'] ) ? array_values( (array) wp_unslash( $_POST['ditl_hub_image_id'] ) ) : array();
	$titres = isset( $_POST['ditl_hub_titre'] ) ? array_values( (array) wp_unslash( $_POST['ditl_hub_titre'] ) ) : array();
	$textes = isset( $_POST['ditl_hub_texte'] ) ? array_values( (array) wp_unslash( $_POST['ditl_hub_texte'] ) ) : array();
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	// Garde-fou contre un POST anormalement gonfle.
	$total  = min( max( count( $pages ), count( $images ), count( $titres ), count( $textes ) ), 100 );
	$cartes = array();

	for ( $i = 0; $i < $total; $i++ ) {
		$carte = ditl_hub_sanitize_carte(
			array(
				'page_id'  => isset( $pages[ $i ] ) && is_scalar( $pages[ $i ] ) ? $pages[ $i ] : 0,
				'image_id' => isset( $images[ $i ] ) && is_scalar( $images[ $i ] ) ? $images[ $i ] : 0,
				'titre'    => isset( $titres[ $i ] ) && is_string( $titres[ $i ] ) ? $titres[ $i ] : '',
				'texte'    => isset( $textes[ $i ] ) && is_string( $textes[ $i ] ) ? $textes[ $i ] : '',
			)
		);

		// Une ligne sans page choisie est ignoree.
		if ( 0 === $carte['page_id'] ) {
			continue;
		}

		$cartes[] = $carte;
	}

	return $cartes;
}

/**
 * Enregistre les champs de la metabox.
 *
 * @param int $post_id ID de la page enregistree.
 */
function ditl_hub_save_metabox( $post_id ) {
	if ( ! ditl_metabox_peut_enregistrer( $post_id, 'ditl_hub_nonce', 'ditl_hub_save_' . $post_id ) ) {
		return;
	}

	// La metabox est rendue (masquee) sur toutes les pages : on n'ecrit la
	// meta que si le gabarit est reellement selectionne, sans l'effacer
	// quand la page passe temporairement sur un autre modele.
	if ( DITL_TPL_HUB !== get_page_template_slug( $post_id ) ) {
		return;
	}

	$cartes = ditl_hub_lire_cartes_post();
	update_post_meta( $post_id, '_ditl_hub_cartes', wp_slash( (string) wp_json_encode( $cartes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
}
add_action( 'save_post_page', 'ditl_hub_save_metabox' );
