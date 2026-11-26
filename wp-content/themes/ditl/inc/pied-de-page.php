<?php
/**
 * Pied de page : liens internes des widgets traduits a l'affichage.
 *
 * Les widgets du pied de page sont communs aux 5 langues. Un lien interne
 * qui y est saisi (par exemple l'avertissement de la Commission europeenne,
 * relie a la page Contact depuis la recette du 26/11/2026) pointe vers la
 * page de la langue saisie ; ce filtre le remplace, a l'affichage, par la
 * traduction de cette page dans la langue courante quand elle existe.
 * Passe par l'adaptateur multilingue du theme (inc/boite/multilingue.php) :
 * fonctionne avec Polylang comme avec WPML.
 *
 * Les liens externes, les ancres et les liens sans traduction sont laisses
 * tels quels.
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remplace les liens internes d'un widget bloc par leur traduction.
 *
 * @param string $contenu HTML du widget.
 * @return string HTML avec les liens internes traduits.
 */
function ditl_pied_traduire_liens_internes( $contenu ) {
	if ( is_admin() || ! is_string( $contenu ) || false === stripos( $contenu, 'href=' ) ) {
		return $contenu;
	}

	if ( ! function_exists( 'ditl_ml_langue_courante' ) || ! function_exists( 'ditl_ml_traductions_post' ) ) {
		return $contenu;
	}

	$langue = ditl_ml_langue_courante();

	if ( '' === $langue ) {
		return $contenu;
	}

	// Racine du site sans prefixe de langue (home_url() est filtre par
	// l'extension multilingue sur les pages traduites).
	$racine = untrailingslashit( (string) get_option( 'home' ) );

	return (string) preg_replace_callback(
		'#(<a\b[^>]*?\bhref=")([^"]+)(")#i',
		static function ( $m ) use ( $langue, $racine ) {
			$url = html_entity_decode( $m[2], ENT_QUOTES, 'UTF-8' );

			if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
				$absolue = $racine . $url;
			} elseif ( 0 === strpos( $url, $racine . '/' ) ) {
				$absolue = $url;
			} else {
				return $m[0];
			}

			// Recherche par chemin d'abord : url_to_postid() passe par une
			// requete que l'extension multilingue filtre sur la langue
			// courante (la page d'une autre langue n'y serait pas trouvee).
			$chemin  = trim( (string) wp_parse_url( $absolue, PHP_URL_PATH ), '/' );
			$page    = '' !== $chemin ? get_page_by_path( $chemin ) : null;
			$post_id = $page ? (int) $page->ID : url_to_postid( $absolue );

			if ( ! $post_id ) {
				return $m[0];
			}

			$traductions = ditl_ml_traductions_post( $post_id );

			if ( empty( $traductions[ $langue ] ) || (int) $traductions[ $langue ] === (int) $post_id ) {
				return $m[0];
			}

			$cible = get_permalink( (int) $traductions[ $langue ] );

			if ( ! $cible || 'publish' !== get_post_status( (int) $traductions[ $langue ] ) ) {
				return $m[0];
			}

			return $m[1] . esc_url( wp_make_link_relative( $cible ) ) . $m[3];
		},
		$contenu
	);
}
add_filter( 'widget_block_content', 'ditl_pied_traduire_liens_internes', 20 );
