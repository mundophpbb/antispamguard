<?php
/**
 * AntiSpam Guard 3.3.93 - ACP in the Mundo phpBB layout (side menu and sub-tabs).
 */

namespace mundophpbb\antispamguard\migrations;

class v_3_3_93 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['antispamguard_version'])
			&& version_compare($this->config['antispamguard_version'], '3.3.93', '>=');
	}

	public static function depends_on()
	{
		return array('\\mundophpbb\\antispamguard\\migrations\\v_3_3_92');
	}

	public function update_data()
	{
		return array(
			array('config.update', array('antispamguard_version', '3.3.93')),
		);
	}
}
