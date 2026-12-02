<?php
/**
 * Template Name: Gabarit Hub (page a cartes)
 *
 * Gabarit des pages de rubrique qui presentent leurs sous-rubriques par des
 * cartes (ex. "Mesures d'adaptation et technologies de compensation..." sous
 * Resultats). Il reprend tel quel le modele de page d'Astra (titre, contenu
 * de l'editeur, mise en page) : seules les cartes choisies dans la metabox du
 * gabarit (inc/metaboxes/hub.php) s'ajoutent sous le contenu, rendues par
 * ditl_hub_afficher_cartes() (inc/hub.php) sur le crochet
 * astra_entry_content_after.
 *
 * Le modele d'Astra est inclus plutot que recopie : sa structure suit
 * automatiquement les mises a jour du theme parent.
 *
 * Compatibilite requise : PHP 7.4 (production actuelle) et PHP 8.x (cible).
 *
 * @package DiTL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/page.php';
