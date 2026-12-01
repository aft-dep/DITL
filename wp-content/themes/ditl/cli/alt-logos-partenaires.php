<?php
/**
 * Textes alternatifs des logos des partenaires (recette de la phase 1, point 14).
 *
 * Demande du client du 01/12/2026 (carte "Phase 1 - Revoir certains points") :
 * chaque logo de partenaire porte le nom du partenaire en texte alternatif
 * (RGAA 1.2 / 1.3). Les logos sont des medias de la mediatheque, references
 * par le bloc Partenaires des accueils (_ditl_accueil_partenaires, cle
 * "logo_ids") et par les pages Partenaires (_ditl_partenaires, cle "logo_id"
 * de chaque partenaire) ; le theme affiche leur texte alternatif
 * (_wp_attachment_image_alt) via wp_get_attachment_image().
 *
 * Le nom est deduit du nom de fichier du media (un meme logo existe en
 * plusieurs copies, une par page Partenaires et une version ronde pour le
 * carrousel de l'accueil). Noms propres identiques dans les 5 langues. Un
 * media dont le fichier ne correspond a aucun partenaire connu est signale
 * et laisse tel quel.
 *
 * Idempotent : n'ecrit que si la valeur differe, rejouable sans degat.
 * BASE DE REFERENCE = PREPROD : jouer en console preprod (le client y edite
 * les contenus), simulation d'abord :
 *   wp eval-file <chemin>/wp-content/themes/ditl/cli/alt-logos-partenaires.php dry-run
 *   wp eval-file <chemin>/wp-content/themes/ditl/cli/alt-logos-partenaires.php
 * puis vider le cache de pages.
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

// Usage : wp eval-file <script> [dry-run] - voir le docblock.
$ditl_alt_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_alt_dry_run = in_array( 'dry-run', $ditl_alt_args, true );

if ( array_diff( $ditl_alt_args, array( 'dry-run' ) ) ) {
	WP_CLI::error( 'Argument inconnu : seul "dry-run" est accepte.' );
}

if ( $ditl_alt_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

// Motif du nom de fichier => texte alternatif (premier motif qui correspond).
$ditl_alt_noms = array(
	'/afid/i'           => 'AFID Diferença',
	'/^(logo-)?aft[_.-]/i' => 'AFT',
	'/cheops/i'         => 'CHEOPS',
	'/ddai/i'           => 'DDAI - Disabled Drivers Association of Ireland',
	'/iptrans/i'        => 'IPTrans',
	'/transformotion/i' => 'Transformotion',
	'/ure[-_. ]logo|logo-ure/i' => 'URE - Urban Research & Education',
	'/escola-del-treball/i' => 'Institut Escola del Treball',
);

// Medias references par les blocs Partenaires (toutes langues, tous statuts sauf corbeille).
global $wpdb;
$ditl_alt_ids   = array();
$ditl_alt_metas = $wpdb->get_results(
	"SELECT pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm
	 JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_status <> 'trash'
	 WHERE pm.meta_key IN ('_ditl_partenaires', '_ditl_accueil_partenaires')"
);

foreach ( $ditl_alt_metas as $ditl_alt_meta ) {
	$ditl_alt_data = json_decode( $ditl_alt_meta->meta_value, true );

	if ( ! is_array( $ditl_alt_data ) ) {
		continue;
	}

	if ( '_ditl_accueil_partenaires' === $ditl_alt_meta->meta_key ) {
		foreach ( (array) ( $ditl_alt_data['logo_ids'] ?? array() ) as $ditl_alt_id ) {
			$ditl_alt_ids[ absint( $ditl_alt_id ) ] = true;
		}
		continue;
	}

	foreach ( $ditl_alt_data as $ditl_alt_pays ) {
		foreach ( (array) ( $ditl_alt_pays['partenaires'] ?? array() ) as $ditl_alt_partenaire ) {
			$ditl_alt_ids[ absint( $ditl_alt_partenaire['logo_id'] ?? 0 ) ] = true;
		}
	}
}

unset( $ditl_alt_ids[0] );
ksort( $ditl_alt_ids );

$ditl_alt_ecrits   = 0;
$ditl_alt_inconnus = 0;

foreach ( array_keys( $ditl_alt_ids ) as $ditl_alt_id ) {
	if ( 'attachment' !== get_post_type( $ditl_alt_id ) ) {
		WP_CLI::warning( sprintf( 'Media %d introuvable : ignore.', $ditl_alt_id ) );
		continue;
	}

	$ditl_alt_fichier = basename( (string) get_attached_file( $ditl_alt_id ) );
	$ditl_alt_nom     = '';

	foreach ( $ditl_alt_noms as $ditl_alt_motif => $ditl_alt_candidat ) {
		if ( preg_match( $ditl_alt_motif, $ditl_alt_fichier ) ) {
			$ditl_alt_nom = $ditl_alt_candidat;
			break;
		}
	}

	if ( '' === $ditl_alt_nom ) {
		++$ditl_alt_inconnus;
		WP_CLI::warning( sprintf( 'Media %d (%s) : aucun partenaire reconnu, laisse tel quel.', $ditl_alt_id, $ditl_alt_fichier ) );
		continue;
	}

	$ditl_alt_actuel = (string) get_post_meta( $ditl_alt_id, '_wp_attachment_image_alt', true );

	if ( $ditl_alt_actuel === $ditl_alt_nom ) {
		continue;
	}

	++$ditl_alt_ecrits;
	WP_CLI::log( sprintf( '  %s Media %d (%s) : "%s" -> "%s"', $ditl_alt_dry_run ? '[simulation]' : '[ecrit]', $ditl_alt_id, $ditl_alt_fichier, $ditl_alt_actuel, $ditl_alt_nom ) );

	if ( ! $ditl_alt_dry_run ) {
		update_post_meta( $ditl_alt_id, '_wp_attachment_image_alt', $ditl_alt_nom );
	}
}

WP_CLI::success( sprintf( '%d logos, %d texte(s) alternatif(s) %s, %d non reconnu(s).', count( $ditl_alt_ids ), $ditl_alt_ecrits, $ditl_alt_dry_run ? 'a ecrire' : 'ecrit(s)', $ditl_alt_inconnus ) );
