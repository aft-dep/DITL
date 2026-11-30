<?php

namespace WPML\Upgrade\Commands;

use WPML\Compatibility\Divi\ThemeBuilderRepair\LayoutLinks;
use WPML\Compatibility\Divi\ThemeBuilderRepair\Store;

class KeepLinkedDiviLayoutsAsHandBuilt implements \IWPML_Upgrade_Command {

	private $wpdb;

	private $sitepress;

	private $layoutLinks;

	private $results;

	public function __construct( array $args ) {
		$this->wpdb        = $args[0];
		$this->sitepress   = $args[1];
		$this->layoutLinks = isset( $args[2] ) && $args[2] instanceof LayoutLinks ? $args[2] : null;
	}

	public function run() {
		$layoutLinks = $this->layoutLinks ?: new LayoutLinks( new Store( $this->wpdb, $this->sitepress ) );
		$layoutLinks->keepRecordedLinks();

		$this->results = true;

		return $this->results;
	}

	public function run_admin() {
		return $this->run();
	}

	public function run_ajax() {
		return null;
	}

	public function run_frontend() {
		return $this->run();
	}

	public function get_results() {
		return $this->results;
	}
}
