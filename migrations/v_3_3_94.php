<?php
/**
 * AntiSpam Guard 3.3.94 - Akismet as a content signal (registrations, posts
 * and the contact form), next to StopForumSpam.
 */

namespace mundophpbb\antispamguard\migrations;

class v_3_3_94 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['antispamguard_version'])
			&& version_compare($this->config['antispamguard_version'], '3.3.94', '>=');
	}

	public static function depends_on()
	{
		return array('\\mundophpbb\\antispamguard\\migrations\\v_3_3_93');
	}

	public function update_data()
	{
		return array(
			// Off until the administrator adds a key: content is sent to a third party
			array('config.add', array('antispamguard_akismet_enabled', 0)),
			array('config.add', array('antispamguard_akismet_api_key', '', true)),
			array('config.add', array('antispamguard_akismet_check_register', 1)),
			array('config.add', array('antispamguard_akismet_check_posts', 1)),
			array('config.add', array('antispamguard_akismet_check_contact', 1)),
			array('config.add', array('antispamguard_akismet_send_email', 1)),
			array('config.add', array('antispamguard_akismet_action', 'score')),
			array('config.add', array('antispamguard_akismet_member_action', 'queue')),
			array('config.add', array('antispamguard_akismet_skip_posts', 0)),
			array('config.add', array('antispamguard_akismet_timeout', 3)),
			array('config.add', array('antispamguard_decision_weight_akismet', 60)),
			// Runtime state
			array('config.add', array('antispamguard_akismet_failure_count', 0, true)),
			array('config.add', array('antispamguard_akismet_circuit_until', 0, true)),
			array('config.add', array('antispamguard_akismet_last_ok_time', 0, true)),
			array('config.add', array('antispamguard_akismet_last_error_time', 0, true)),
			array('config.add', array('antispamguard_akismet_last_error', '', true)),
			array('config.add', array('antispamguard_akismet_count_checks', 0, true)),
			array('config.add', array('antispamguard_akismet_count_spam', 0, true)),
			array('config.update', array('antispamguard_version', '3.3.94')),
		);
	}
}
