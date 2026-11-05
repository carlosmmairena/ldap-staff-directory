<?php
/**
 * Pure-logic tests for the LDAP attribute mapping helpers.
 *
 * @package LDAP_Staff_Directory
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

class AttrMapTest extends TestCase {

	/**
	 * @dataProvider provide_attr_names
	 */
	public function test_sanitize_attr_name( $raw, string $expected ) {
		$this->assertSame( $expected, ldap_ed_sanitize_attr_name( $raw, 'fallback' ) );
	}

	public function provide_attr_names(): array {
		return array(
			'plain'                  => array( 'departmentNumber', 'departmentNumber' ),
			'with hyphen'            => array( 'x-custom-attr', 'x-custom-attr' ),
			'with options'           => array( 'telephoneNumber;lang-es', 'telephoneNumber;lang-es' ),
			'empty'                  => array( '', 'fallback' ),
			'filter injection'       => array( 'mail)(uid=*', 'fallback' ),
			'wildcard'               => array( 'ma*', 'fallback' ),
			'leading digit'          => array( '1mail', 'fallback' ),
			'space'                  => array( 'given name', 'fallback' ),
			'backslash'              => array( 'mail\\', 'fallback' ),
		);
	}

	public function test_disabled_filter_accepts_ad_clause_and_empty() {
		$this->assertSame( LDAP_ED_DEFAULT_DISABLED_FILTER, ldap_ed_sanitize_disabled_filter( LDAP_ED_DEFAULT_DISABLED_FILTER ) );
		$this->assertSame( '', ldap_ed_sanitize_disabled_filter( '' ) );
		$this->assertSame( 'pwdAccountLockedTime=000001010000Z', ldap_ed_sanitize_disabled_filter( 'pwdAccountLockedTime=000001010000Z' ) );
	}

	public function test_disabled_filter_rejects_injection() {
		$this->assertSame( LDAP_ED_DEFAULT_DISABLED_FILTER, ldap_ed_sanitize_disabled_filter( 'a=1)(uid=*' ) );
	}

	public function test_resolve_defaults_when_nothing_saved() {
		$this->assertSame( ldap_ed_default_attr_map(), ldap_ed_resolve_attr_map( array() ) );
	}

	public function test_resolve_fills_missing_keys_per_key() {
		$map = ldap_ed_resolve_attr_map( array( 'attr_map' => array( 'department' => 'departmentNumber' ) ) );
		$this->assertSame( 'departmentNumber', $map['department'] );
		$this->assertSame( 'mail', $map['email'] );
	}

	public function test_resolve_uses_legacy_extension_attr() {
		$map = ldap_ed_resolve_attr_map( array( 'extension_attr' => 'extensionAttribute1' ) );
		$this->assertSame( 'extensionAttribute1', $map['extension'] );
	}

	public function test_attr_map_takes_precedence_over_legacy_extension_attr() {
		$map = ldap_ed_resolve_attr_map(
			array(
				'extension_attr' => 'old',
				'attr_map'       => array( 'extension' => 'new' ),
			)
		);
		$this->assertSame( 'new', $map['extension'] );
	}

	public function test_sanitize_attr_fields_invalid_value_falls_back_to_default() {
		$out = ldap_ed_sanitize_attr_fields( array( 'attr_map' => array( 'email' => 'mail)(uid=*' ) ), array() );
		$this->assertSame( 'mail', $out['attr_map']['email'] );
	}

	public function test_sanitize_attr_fields_keeps_saved_value_when_input_missing() {
		$out = ldap_ed_sanitize_attr_fields( array(), array( 'attr_map' => array( 'title' => 'jobTitle' ) ) );
		$this->assertSame( 'jobTitle', $out['attr_map']['title'] );
	}
}
