<?php
/**
 * Gabarit "Hub" : rendu des cartes sous le contenu de la page.
 *
 * Page de rubrique (ex. "Mesures d'adaptation et technologies de
 * compensation..." sous Resultats) qui presente ses sous-rubriques par des
 * cartes : illustration, titre en lien, courte presentation. Les cartes sont
 * lues dans la meta _ditl_hub_cartes (contrat : inc/metaboxes/hub.php).
 *
 * Chaque carte designe une page dans n'importe quelle langue : elle mene a
 * la traduction de cette page dans la langue de la page affichee, et reste
 * cachee tant que cette traduction n'existe pas ou n'est pas publiee (elle
 * apparait d'elle-meme une fois la traduction creee).
 *
 * Accessibilite : liste de cartes (ul/li), titre H2 porteur du lien (nom
 * accessible = titre de la carte), zone cliquable etendue a toute la carte
 * par un pseudo-element (un seul lien par carte, pas de doublon pour le
 * clavier ni le lecteur d'ecran), illustration decorative (alt vide).
 *
 * Compatibilite requise : PHP 7.4 (production actuelle) et PHP 8.x (cible).
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cartes de la page pretes a etre affichees.
 *
 * @param int $post_id ID de la page hub.
 * @return array Liste de { url, titre, texte, image_id }.
 */
function ditl_hub_cartes_page( $post_id ) {
	$langue = function_exists( 'ditl_ml_langue_post' ) ? ditl_ml_langue_post( $post_id ) : '';
	$cartes = array();

	foreach ( ditl_get_meta_json( $post_id, '_ditl_hub_cartes' ) as $carte ) {
		if ( ! is_array( $carte ) ) {
			continue;
		}

		$source = isset( $carte['page_id'] ) ? absint( $carte['page_id'] ) : 0;

		if ( 0 === $source ) {
			continue;
		}

		// Traduction de la page cible dans la langue de la page hub.
		$cible = $source;

		if ( '' !== $langue && function_exists( 'ditl_ml_traductions_post' ) ) {
			$traductions = ditl_ml_traductions_post( $source );
			$cible       = isset( $traductions[ $langue ] ) ? absint( $traductions[ $langue ] ) : 0;
		}

		if ( 0 === $cible || 'page' !== get_post_type( $cible ) || 'publish' !== get_post_status( $cible ) || $cible === (int) $post_id ) {
			continue;
		}

		$titre = isset( $carte['titre'] ) ? trim( (string) $carte['titre'] ) : '';

		$cartes[] = array(
			'url'      => (string) get_permalink( $cible ),
			'titre'    => '' !== $titre ? $titre : get_the_title( $cible ),
			'texte'    => isset( $carte['texte'] ) ? (string) $carte['texte'] : '',
			'image_id' => isset( $carte['image_id'] ) ? absint( $carte['image_id'] ) : 0,
		);
	}

	return $cartes;
}

/**
 * Affiche les cartes sous le contenu de la page (gabarit "Hub").
 *
 * Accroche sur astra_entry_content_after : le gabarit reprend le modele de
 * page d'Astra (titre et contenu inchanges) et les cartes s'ajoutent a la
 * fin de .entry-content.
 */
function ditl_hub_afficher_cartes() {
	if ( ! is_page_template( DITL_TPL_HUB ) || ! in_the_loop() || post_password_required() ) {
		return;
	}

	$ditl_cartes = ditl_hub_cartes_page( get_the_ID() );

	if ( array() === $ditl_cartes ) {
		return;
	}
	?>
	<ul class="ditl-hub" role="list">
		<?php foreach ( $ditl_cartes as $ditl_carte ) { ?>
		<li class="ditl-hub__carte">
			<?php if ( $ditl_carte['image_id'] ) { ?>
			<div class="ditl-hub__image">
				<?php
				// Illustration decorative : le titre porte l'information.
				echo wp_get_attachment_image(
					$ditl_carte['image_id'],
					'medium',
					false,
					array(
						'alt'   => '',
						'class' => 'ditl-hub__img',
					)
				);
				?>
			</div>
			<?php } ?>
			<h2 class="ditl-hub__titre"><a class="ditl-hub__lien" href="<?php echo esc_url( $ditl_carte['url'] ); ?>"><?php echo esc_html( $ditl_carte['titre'] ); ?></a></h2>
			<?php if ( '' !== trim( wp_strip_all_tags( $ditl_carte['texte'] ) ) ) { ?>
			<div class="ditl-hub__texte"><?php echo wp_kses_post( ditl_format_rich_text( $ditl_carte['texte'] ) ); ?></div>
			<?php } ?>
		</li>
		<?php } ?>
	</ul>
	<?php
}
add_action( 'astra_entry_content_after', 'ditl_hub_afficher_cartes' );

/**
 * Charge la feuille du gabarit "Hub".
 */
function ditl_hub_enqueue_assets() {
	if ( ! is_page_template( DITL_TPL_HUB ) ) {
		return;
	}

	wp_enqueue_style(
		'ditl-gabarit-hub',
		get_stylesheet_directory_uri() . '/assets/css/gabarit-hub.css',
		array( 'ditl-style' ),
		DITL_THEME_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'ditl_hub_enqueue_assets' );
