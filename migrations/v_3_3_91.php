<?php
/**
 * AntiSpam Guard 3.3.91 - hosting provider signal for the decision engine,
 * RFC 4180 CSV exports and reorganised block logs page.
 */

namespace mundophpbb\antispamguard\migrations;

class v_3_3_91 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['antispamguard_version'])
			&& version_compare($this->config['antispamguard_version'], '3.3.91', '>=');
	}

	public static function depends_on()
	{
		return array('\\mundophpbb\\antispamguard\\migrations\\v_3_3_90');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('antispamguard_hosting_enabled', 1)),
			array('config.add', array('antispamguard_decision_weight_hosting', 20)),
			array('config.add', array('antispamguard_hosting_asn_include', '')),
			array('config.add', array('antispamguard_hosting_asn_exclude', '')),
			array('config.update', array('antispamguard_version', '3.3.91')),
		);
	}
}
