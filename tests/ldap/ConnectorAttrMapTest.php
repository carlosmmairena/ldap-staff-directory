<?php
/**
 * LDAP_ED_Connector attribute mapping against the real openldap-test fixture.
 *
 * @package LDAP_Staff_Directory
 */

require_once __DIR__ . '/ConnectorTestCase.php';

class ConnectorAttrMapTest extends ConnectorTestCase {

	public function test_defaults_match_previous_behavior() {
		$this->assertCount( 518, $this->make_connector()->get_users() );
	}

	public function test_object_class_inet_org_person_matches_fixture_entries() {
		$users = $this->make_connector( array( 'filter_object_class' => 'inetOrgPerson' ) )->get_users();
		$this->assertCount( 518, $users );
	}

	public function test_unknown_object_class_returns_no_users() {
		$users = $this->make_connector( array( 'filter_object_class' => 'noSuchClass' ) )->get_users();
		$this->assertIsArray( $users );
		$this->assertCount( 0, $users );
	}

	public function test_department_read_from_configured_attribute() {
		$users = $this->make_connector( array( 'attr_map' => array( 'department' => 'title' ) ) )->get_users();
		$ada   = current( array_filter( $users, static fn( $u ) => 'ada.lovelace@example.test' === $u['email'] ) );

		$this->assertSame( 'Principal Engineer', $ada['department'] );
	}

	public function test_exclusion_uses_configured_department_attribute() {
		$users = $this->make_connector(
			array(
				'attr_map'             => array( 'department' => 'title' ),
				'excluded_departments' => array( 'Principal Engineer' ),
			)
		)->get_users();

		foreach ( $users as $user ) {
			$this->assertNotSame( 'Principal Engineer', $user['department'] );
		}
		$this->assertLessThan( 518, count( $users ) );
	}

	public function test_missing_attribute_yields_empty_field_without_error() {
		$users = $this->make_connector( array( 'attr_map' => array( 'phone' => 'noSuchAttribute' ) ) )->get_users();

		$this->assertIsArray( $users );
		$this->assertSame( '', $users[0]['phone'] );
	}

	public function test_injection_attempt_in_attribute_name_falls_back_to_default() {
		$users = $this->make_connector( array( 'attr_map' => array( 'email' => 'mail)(uid=*' ) ) )->get_users();
		$this->assertCount( 518, $users );
	}

	public function test_empty_disabled_filter_omits_clause() {
		$users = $this->make_connector(
			array(
				'exclude_disabled' => '1',
				'filter_disabled'  => '',
			)
		)->get_users();

		$this->assertCount( 518, $users );
	}
}
