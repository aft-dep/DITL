<?php
/**
 * Ecran "Boite a outils > Reglages" : adresse du tableau de tous les
 * fabricants / fournisseurs, une par langue.
 *
 * Demande de l'AFT du 27/11/2026, reglage accepte le 01/12/2026 (carte Phase 4) :
 * la fiche affiche sous sa liste de fabricants / fournisseurs un lien "Voir
 * tous les fournisseurs / fabricants" vers une page (creee par l'AFT) qui
 * recense les fournisseurs europeens. Meme lien pour toutes les fiches d'une
 * langue : un reglage par langue plutot qu'une colonne dans le fichier
 * d'import (environ 300 lignes). Langue sans adresse = pas de lien.
 *
 * Option ditl_boite_lien_fournisseurs : tableau [code de langue => URL],
 * lue par ditl_boite_lien_fournisseurs() (commun.php).
 *
 * Enregistrement : capacite manage_options (comme l'ecran d'import), nonce,
 * adresses http(s) seulement.
 *
 * Compatibilite requise : PHP 7.4 et PHP 8.x.
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ajoute l'ecran au menu de la boite a outils.
 */
function ditl_boite_reglages_menu() {
	add_submenu_page(
		'edit.php?post_type=' . DITL_RESSOURCE_POST_TYPE,
		__( 'Réglages de la boîte à outils', 'ditl' ),
		__( 'Réglages', 'ditl' ),
		'manage_options',
		'ditl-boite-reglages',
		'ditl_boite_reglages_page'
	);
}
add_action( 'admin_menu', 'ditl_boite_reglages_menu', 20 );

/**
 * Enregistre les adresses envoyees par le formulaire.
 */
function ditl_boite_reglages_enregistrer() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Action non autorisée.', 'ditl' ), 403 );
	}

	check_admin_referer( 'ditl_boite_reglages' );

	$envoyees = isset( $_POST['ditl_lien_fournisseurs'] ) && is_array( $_POST['ditl_lien_fournisseurs'] ) ? wp_unslash( $_POST['ditl_lien_fournisseurs'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nettoye ci-dessous, langue par langue.
	$liens    = array();

	foreach ( ditl_ml_langues() as $langue ) {
		$url = isset( $envoyees[ $langue ] ) && is_string( $envoyees[ $langue ] ) ? esc_url_raw( trim( $envoyees[ $langue ] ), array( 'http', 'https' ) ) : '';

		if ( '' !== $url ) {
			$liens[ $langue ] = $url;
		}
	}

	update_option( 'ditl_boite_lien_fournisseurs', $liens, false );

	wp_safe_redirect( add_query_arg( array( 'post_type' => DITL_RESSOURCE_POST_TYPE, 'page' => 'ditl-boite-reglages', 'enregistre' => '1' ), admin_url( 'edit.php' ) ) );
	exit;
}
add_action( 'admin_post_ditl_boite_reglages', 'ditl_boite_reglages_enregistrer' );

/**
 * Affiche l'ecran.
 */
function ditl_boite_reglages_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$liens = get_option( 'ditl_boite_lien_fournisseurs', array() );
	$liens = is_array( $liens ) ? $liens : array();
	$noms  = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Réglages de la boîte à outils', 'ditl' ); ?></h1>

		<?php if ( isset( $_GET['enregistre'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- simple message d'etat. ?>
		<div class="notice notice-success"><p><?php esc_html_e( 'Réglages enregistrés.', 'ditl' ); ?></p></div>
		<?php } ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ditl_boite_reglages">
			<?php wp_nonce_field( 'ditl_boite_reglages' ); ?>

			<h2><?php esc_html_e( 'Tableau de tous les fabricants / fournisseurs', 'ditl' ); ?></h2>
			<p><?php esc_html_e( 'Adresse de la page du tableau dans chaque langue. Le lien « Voir tous les fournisseurs / fabricants » s\'affiche alors sous la liste des fabricants / fournisseurs de chaque fiche de cette langue. Laisser vide pour ne pas afficher de lien.', 'ditl' ); ?></p>

			<table class="form-table" role="presentation">
				<tbody>
					<?php foreach ( ditl_ml_langues() as $langue ) { ?>
						<?php
						$nom = $langue;

						foreach ( (array) $noms as $code => $infos ) {
							if ( ditl_ml_code_theme( $code ) === $langue && ! empty( $infos['native_name'] ) ) {
								$nom = $infos['native_name'];
							}
						}
						?>
					<tr>
						<th scope="row"><label for="ditl-lien-fournisseurs-<?php echo esc_attr( $langue ); ?>"><?php echo esc_html( $nom ); ?></label></th>
						<td><input type="url" class="large-text" id="ditl-lien-fournisseurs-<?php echo esc_attr( $langue ); ?>" name="ditl_lien_fournisseurs[<?php echo esc_attr( $langue ); ?>]" value="<?php echo esc_attr( isset( $liens[ $langue ] ) ? $liens[ $langue ] : '' ); ?>" placeholder="https://"></td>
					</tr>
					<?php } ?>
				</tbody>
			</table>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
