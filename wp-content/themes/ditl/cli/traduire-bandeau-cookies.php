<?php
/**
 * Traductions du bandeau de consentement Complianz (WPML String Translation).
 *
 * Le bandeau affiche (banniere 1 de Complianz) est saisi en francais et
 * s'affichait en francais dans les 5 langues. Apres la bascule WPML et le
 * re-enregistrement de la banniere, ses 18 textes sont des chaines du
 * domaine "complianz" (noms sans suffixe ; les chaines suffixees 2 et 3
 * appartiennent a deux bannieres inutilisees, laissees telles quelles). Ce
 * script :
 * - declare ces chaines en francais (langue de leur texte) ;
 * - enregistre leurs traductions anglaise, espagnole, portugaise et
 *   allemande (textes de reference de Complianz, vouvoiement), statut
 *   "traduction terminee".
 * Decision d'Aurélien du 01/12/2026 : textes enregistres directement, relus
 * ensuite par l'AFT dans WPML > Traduction de chaines.
 *
 * Idempotent : n'ecrit que ce qui differe, rejouable sans degat.
 * Usage (console preprod, puis vider le cache de pages) :
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/traduire-bandeau-cookies.php dry-run
 *   wp eval-file htdocs/wp-content/themes/ditl/cli/traduire-bandeau-cookies.php
 *
 * @package DiTL
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$ditl_bc_args    = isset( $args ) && is_array( $args ) ? $args : array();
$ditl_bc_dry_run = in_array( 'dry-run', $ditl_bc_args, true );

if ( array_diff( $ditl_bc_args, array( 'dry-run' ) ) ) {
	WP_CLI::error( 'Argument inconnu : seul "dry-run" est accepte.' );
}

if ( ! function_exists( 'icl_add_string_translation' ) || ! class_exists( 'WPML_ST_String' ) ) {
	WP_CLI::error( 'WPML String Translation inactif.' );
}

if ( $ditl_bc_dry_run ) {
	WP_CLI::log( '=== MODE SIMULATION (dry-run) : aucune ecriture en base ===' );
}

$ditl_bc_message = array(
	'en'    => 'To provide the best experiences, we use technologies like cookies to store and/or access device information. Consenting to these technologies will allow us to process data such as browsing behaviour or unique IDs on this site. Not consenting or withdrawing consent may adversely affect certain features and functions.',
	'es'    => 'Para ofrecer las mejores experiencias, utilizamos tecnologías como las cookies para almacenar y/o acceder a la información del dispositivo. El consentimiento de estas tecnologías nos permitirá procesar datos como el comportamiento de navegación o las identificaciones únicas en este sitio. No consentir o retirar el consentimiento puede afectar negativamente a ciertas características y funciones.',
	'pt-pt' => 'Para proporcionar as melhores experiências, utilizamos tecnologias como cookies para armazenar e/ou aceder a informações do dispositivo. Consentir estas tecnologias permitir-nos-á processar dados, tais como o comportamento de navegação ou identificações únicas neste site. Não consentir ou retirar o consentimento pode afetar negativamente determinadas características e funções.',
	'de'    => 'Um Ihnen ein optimales Erlebnis zu bieten, verwenden wir Technologien wie Cookies, um Geräteinformationen zu speichern und/oder darauf zuzugreifen. Wenn Sie diesen Technologien zustimmen, können wir Daten wie das Surfverhalten oder eindeutige IDs auf dieser Website verarbeiten. Wenn Sie Ihre Zustimmung nicht erteilen oder zurückziehen, können bestimmte Merkmale und Funktionen beeinträchtigt werden.',
);

$ditl_bc_consentement = array(
	'en'    => 'Manage consent',
	'es'    => 'Gestionar el consentimiento',
	'pt-pt' => 'Gerir o consentimento',
	'de'    => 'Zustimmung verwalten',
);

$ditl_bc_accepter = array(
	'en'    => 'Accept',
	'es'    => 'Aceptar',
	'pt-pt' => 'Aceitar',
	'de'    => 'Akzeptieren',
);

// Nom de la chaine => traductions par code de langue WPML.
$ditl_bc_textes = array(
	'header'                    => $ditl_bc_consentement,
	'revoke'                    => $ditl_bc_consentement,
	'message_optin'             => $ditl_bc_message,
	'message_optout'            => $ditl_bc_message,
	'accept'                    => $ditl_bc_accepter,
	'accept_informational'      => $ditl_bc_accepter,
	'dismiss'                   => array(
		'en'    => 'Deny',
		'es'    => 'Rechazar',
		'pt-pt' => 'Recusar',
		'de'    => 'Ablehnen',
	),
	'view_preferences'          => array(
		'en'    => 'View preferences',
		'es'    => 'Ver preferencias',
		'pt-pt' => 'Ver preferências',
		'de'    => 'Einstellungen ansehen',
	),
	'save_preferences'          => array(
		'en'    => 'Save preferences',
		'es'    => 'Guardar preferencias',
		'pt-pt' => 'Guardar preferências',
		'de'    => 'Einstellungen speichern',
	),
	'category_functional'       => array(
		'en'    => 'Functional',
		'es'    => 'Funcional',
		'pt-pt' => 'Funcional',
		'de'    => 'Funktional',
	),
	'category_prefs'            => array(
		'en'    => 'Preferences',
		'es'    => 'Preferencias',
		'pt-pt' => 'Preferências',
		'de'    => 'Präferenzen',
	),
	'category_stats'            => array(
		'en'    => 'Statistics',
		'es'    => 'Estadísticas',
		'pt-pt' => 'Estatísticas',
		'de'    => 'Statistiken',
	),
	'category_all'              => array(
		'en'    => 'Marketing',
		'es'    => 'Marketing',
		'pt-pt' => 'Marketing',
		'de'    => 'Marketing',
	),
	'functional_text'           => array(
		'en'    => 'The technical storage or access is strictly necessary for the legitimate purpose of enabling the use of a specific service explicitly requested by the subscriber or user, or for the sole purpose of carrying out the transmission of a communication over an electronic communications network.',
		'es'    => 'El almacenamiento o acceso técnico es estrictamente necesario para la finalidad legítima de permitir el uso de un servicio específico explícitamente solicitado por el abonado o usuario, o con el único propósito de llevar a cabo la transmisión de una comunicación a través de una red de comunicaciones electrónicas.',
		'pt-pt' => 'O armazenamento ou acesso técnico é estritamente necessário para a finalidade legítima de permitir a utilização de um determinado serviço expressamente solicitado pelo assinante ou utilizador, ou para a finalidade exclusiva de efetuar a transmissão de uma comunicação através de uma rede de comunicações eletrónicas.',
		'de'    => 'Die technische Speicherung oder der Zugang ist unbedingt erforderlich für den rechtmäßigen Zweck, die Nutzung eines bestimmten Dienstes zu ermöglichen, der vom Teilnehmer oder Nutzer ausdrücklich gewünscht wird, oder für den alleinigen Zweck, die Übertragung einer Nachricht über ein elektronisches Kommunikationsnetz durchzuführen.',
	),
	'preferences_text'          => array(
		'en'    => 'The technical storage or access is necessary for the legitimate purpose of storing preferences that are not requested by the subscriber or user.',
		'es'    => 'El almacenamiento o acceso técnico es necesario para la finalidad legítima de almacenar preferencias no solicitadas por el abonado o usuario.',
		'pt-pt' => 'O armazenamento ou acesso técnico é necessário para a finalidade legítima de armazenar preferências que não são solicitadas pelo assinante ou utilizador.',
		'de'    => 'Die technische Speicherung oder der Zugriff ist für den rechtmäßigen Zweck der Speicherung von Präferenzen erforderlich, die nicht vom Abonnenten oder Benutzer angefordert wurden.',
	),
	'statistics_text'           => array(
		'en'    => 'The technical storage or access that is used exclusively for statistical purposes.',
		'es'    => 'El almacenamiento o acceso técnico que se utiliza exclusivamente con fines estadísticos.',
		'pt-pt' => 'O armazenamento ou acesso técnico que é utilizado exclusivamente para fins estatísticos.',
		'de'    => 'Die technische Speicherung oder der Zugriff, der ausschließlich zu statistischen Zwecken erfolgt.',
	),
	'statistics_text_anonymous' => array(
		'en'    => 'The technical storage or access that is used exclusively for anonymous statistical purposes. Without a subpoena, voluntary compliance on the part of your Internet Service Provider, or additional records from a third party, information stored or retrieved for this purpose alone cannot usually be used to identify you.',
		'es'    => 'El almacenamiento o acceso técnico que se utiliza exclusivamente con fines estadísticos anónimos. Sin un requerimiento, el cumplimiento voluntario por parte de su proveedor de servicios de Internet, o los registros adicionales de un tercero, la información almacenada o recuperada solo para este propósito no se puede utilizar para identificarle.',
		'pt-pt' => 'O armazenamento ou acesso técnico que é utilizado exclusivamente para fins estatísticos anónimos. Sem uma intimação, o cumprimento voluntário por parte do seu fornecedor de serviços de Internet ou registos adicionais de terceiros, as informações armazenadas ou recuperadas apenas para este fim não podem, em regra, ser utilizadas para o identificar.',
		'de'    => 'Die technische Speicherung oder der Zugriff, der ausschließlich zu anonymen statistischen Zwecken verwendet wird. Ohne eine Vorladung, die freiwillige Zustimmung Ihres Internetdienstanbieters oder zusätzliche Aufzeichnungen von Dritten können die zu diesem Zweck gespeicherten oder abgerufenen Informationen allein in der Regel nicht dazu verwendet werden, Sie zu identifizieren.',
	),
	'marketing_text'            => array(
		'en'    => 'The technical storage or access is required to create user profiles to send advertising, or to track the user on a website or across several websites for similar marketing purposes.',
		'es'    => 'El almacenamiento o acceso técnico es necesario para crear perfiles de usuario para enviar publicidad, o para rastrear al usuario en un sitio web o en varios sitios web con fines de marketing similares.',
		'pt-pt' => 'O armazenamento ou acesso técnico é necessário para criar perfis de utilizador para enviar publicidade, ou para seguir o utilizador num site ou em vários sites para fins de marketing semelhantes.',
		'de'    => 'Die technische Speicherung oder der Zugriff ist erforderlich, um Nutzerprofile zu erstellen, um Werbung zu versenden oder um den Nutzer auf einer Website oder über mehrere Websites hinweg zu ähnlichen Marketingzwecken zu verfolgen.',
	),
);

global $wpdb;
$ditl_bc_ecritures = 0;
$ditl_bc_statut    = defined( 'ICL_TM_COMPLETE' ) ? ICL_TM_COMPLETE : 10;

foreach ( $ditl_bc_textes as $ditl_bc_nom => $ditl_bc_traductions ) {
	$ditl_bc_chaine = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT id, language, value FROM {$wpdb->prefix}icl_strings WHERE context = 'complianz' AND name = %s",
			$ditl_bc_nom
		)
	);

	if ( ! $ditl_bc_chaine ) {
		WP_CLI::warning( sprintf( 'Chaine "%s" absente : re-enregistrer la banniere dans Complianz puis rejouer.', $ditl_bc_nom ) );
		continue;
	}

	$ditl_bc_id     = (int) $ditl_bc_chaine->id;
	$ditl_bc_string = new WPML_ST_String( $ditl_bc_id, $wpdb );

	if ( 'fr' !== $ditl_bc_chaine->language ) {
		++$ditl_bc_ecritures;
		WP_CLI::log( sprintf( '  %s %s : langue %s -> fr', $ditl_bc_dry_run ? '[simulation]' : '[ecrit]', $ditl_bc_nom, $ditl_bc_chaine->language ) );

		if ( ! $ditl_bc_dry_run ) {
			$ditl_bc_string->set_language( 'fr' );
		}
	}

	foreach ( $ditl_bc_traductions as $ditl_bc_langue => $ditl_bc_texte ) {
		$ditl_bc_actuel = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT value, status FROM {$wpdb->prefix}icl_string_translations WHERE string_id = %d AND language = %s",
				$ditl_bc_id,
				$ditl_bc_langue
			)
		);

		if ( $ditl_bc_actuel && $ditl_bc_actuel->value === $ditl_bc_texte && (int) $ditl_bc_actuel->status === (int) $ditl_bc_statut ) {
			continue;
		}

		++$ditl_bc_ecritures;
		WP_CLI::log( sprintf( '  %s %s [%s]', $ditl_bc_dry_run ? '[simulation]' : '[ecrit]', $ditl_bc_nom, $ditl_bc_langue ) );

		if ( ! $ditl_bc_dry_run ) {
			icl_add_string_translation( $ditl_bc_id, $ditl_bc_langue, $ditl_bc_texte, $ditl_bc_statut );
		}
	}
}

WP_CLI::success( sprintf( '%d ecriture(s) %s.', $ditl_bc_ecritures, $ditl_bc_dry_run ? 'prevue(s)' : 'faite(s)' ) );
