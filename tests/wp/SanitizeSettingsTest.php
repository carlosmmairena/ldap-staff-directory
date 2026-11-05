<?php
/**
 * LDAP_ED_Admin::sanitize_settings(): attribute mapping validation and scoped cache purge.
 *
 * @package LDAP_Staff_Directory
 */

class SanitizeSettingsTest extends WP_UnitTestCase {

	private $admin;

	public function set_up() {
		parent::set_up();
		$this->admin = new LDAP_ED_Admin();
		delete_option( LDAP_ED_OPTION_KEY );
	}

	private function seed_cache() {
		set_transient( LDAP_ED_CACHE_KEY, array( 'x' ), 3600 );
		update_option( LDAP_ED_STALE_KEY, array( 'x' ) );
	}

	public function test_saves_valid_attr_map() {
		$out = $this->admin->sanitize_settings(
			array(
				'_tab'     => 'display',
				'attr_map' => array( 'department' => 'departmentNumber' ),
			)
		);

		$this->assertSame( 'departmentNumber', $out['attr_map']['department'] );
		$this->assertSame( 'mail', $out['attr_map']['email'] );
	}

	public function test_invalid_attr_falls_back_to_default() {
		$out = $this->admin->sanitize_settings(
			array(
				'_tab'     => 'display',
				'attr_map' => array( 'email' => 'mail)(uid=*' ),
			)
		);

		$this->assertSame( 'mail', $out['attr_map']['email'] );
	}

	public function test_legacy_extension_attr_is_carried_into_attr_map_and_removed() {
		update_option( LDAP_ED_OPTION_KEY, array( 'extension_attr' => 'extensionAttribute1' ) );

		$out = $this->admin->sanitize_settings( array( '_tab' => 'display' ) );

		$this->assertSame( 'extensionAttribute1', $out['attr_map']['extension'] );
		$this->assertArrayNotHasKey( 'extension_attr', $out );
	}

	public function test_changing_an_attribute_purges_cache() {
		$this->seed_cache();

		$this->admin->sanitize_settings(
			array(
				'_tab'     => 'display',
				'attr_map' => array( 'title' => 'jobTitle' ),
			)
		);

		$this->assertFalse( get_transient( LDAP_ED_CACHE_KEY ) );
		$this->assertFalse( get_option( LDAP_ED_STALE_KEY ) );
	}

	public function test_saving_without_attribute_changes_does_not_purge() {
		$this->admin->sanitize_settings( array( '_tab' => 'display' ) );
		update_option( LDAP_ED_OPTION_KEY, $this->admin->sanitize_settings( array( '_tab' => 'display' ) ) );
		$this->seed_cache();

		$this->admin->sanitize_settings(
			array(
				'_tab'     => 'display',
				'per_page' => 50,
			)
		);

		$this->assertSame( array( 'x' ), get_transient( LDAP_ED_CACHE_KEY ) );
	}

	public function test_empty_disabled_filter_is_preserved() {
		$out = $this->admin->sanitize_settings(
			array(
				'_tab'            => 'display',
				'filter_disabled' => '',
			)
		);

		$this->assertSame( '', $out['filter_disabled'] );
	}
}
