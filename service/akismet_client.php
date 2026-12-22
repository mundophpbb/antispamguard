<?php
/**
 * AntiSpam Guard - Akismet client.
 *
 * @copyright (c) 2026 Mundophpbb
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace mundophpbb\antispamguard\service;

/**
 * Talks to the Akismet REST API (https://akismet.com/developers/).
 *
 * Akismet judges the content of a submission, while StopForumSpam judges who
 * sent it. The answer is one word: "true" (spam) or "false" (not spam). Any
 * failure - no key, timeout, an error answer - is reported as "error" and the
 * caller lets the submission through: Akismet being down must never stop the
 * board.
 */
class akismet_client
{
	const ENDPOINT = 'https://rest.akismet.com/1.1/';

	const STATUS_SPAM  = 'spam';
	const STATUS_HAM   = 'ham';
	const STATUS_ERROR = 'error';

	/** Consecutive failures that open the circuit, and for how long (seconds) */
	const CIRCUIT_THRESHOLD = 3;
	const CIRCUIT_COOLDOWN  = 300;

	/** Akismet answers with a single word; anything long is not an answer */
	const MAX_RESPONSE_BYTES = 1024;

	/** Longest content sent, in bytes (a spam verdict does not need the whole of a very long post) */
	const MAX_CONTENT_BYTES = 65536;

	/** @var \phpbb\config\config|null */
	protected $config;

	/** @var object|null Reusable Guzzle-compatible HTTP client. */
	protected $http_client;

	/** @var string|null */
	protected $user_agent;

	/** @var string Value of the X-akismet-debug-help header of the last failed call */
	protected $last_error = '';

	public function __construct(?\phpbb\config\config $config = null, $http_client = null)
	{
		$this->config = $config;
		$this->http_client = $http_client;
	}

	public function is_enabled()
	{
		return $this->config !== null
			&& !empty($this->config['antispamguard_akismet_enabled'])
			&& $this->has_api_key();
	}

	public function has_api_key()
	{
		return $this->get_api_key() !== '';
	}

	/**
	 * Asks Akismet whether the key is valid for this board.
	 *
	 * @param string $board_url Front page of the board (full URL)
	 * @return array ok (bool), status (valid|invalid|error), detail (string)
	 */
	public function verify_key($board_url)
	{
		if (!$this->has_api_key())
		{
			return array('ok' => false, 'status' => 'invalid', 'detail' => '');
		}

		$response = $this->post('verify-key', array(
			'api_key' => $this->get_api_key(),
			'blog'    => (string) $board_url,
		));

		if ($response === false)
		{
			return array('ok' => false, 'status' => 'error', 'detail' => $this->last_error);
		}

		$body = trim($response['body']);

		return array(
			'ok'     => $body === 'valid',
			'status' => ($body === 'valid') ? 'valid' : (($body === 'invalid') ? 'invalid' : 'error'),
			'detail' => $response['debug'],
		);
	}

	/**
	 * Asks Akismet for a verdict about one submission.
	 *
	 * @param array $data Akismet parameters besides the key: blog and user_ip are
	 *                    required; user_agent, referrer, comment_type,
	 *                    comment_author, comment_author_email, comment_content,
	 *                    blog_lang, blog_charset, is_test are optional
	 * @return array status (spam|ham|error), discard (bool: blatant spam), detail (string)
	 */
	public function check(array $data)
	{
		$result = array('status' => self::STATUS_ERROR, 'discard' => false, 'detail' => '');

		if (!$this->has_api_key() || empty($data['blog']) || empty($data['user_ip']))
		{
			$result['detail'] = 'not_configured';

			return $result;
		}

		if ($this->is_circuit_open())
		{
			$result['detail'] = 'circuit_open';

			return $result;
		}

		$fields = array('api_key' => $this->get_api_key());

		foreach ($data as $name => $value)
		{
			$value = $this->strip_control_chars((string) $value);

			if ($value === '')
			{
				continue;
			}

			$fields[(string) $name] = ($name === 'comment_content') ? $this->truncate_bytes($value, self::MAX_CONTENT_BYTES) : $this->truncate_bytes($value, 2000);
		}

		$response = $this->post('comment-check', $fields);

		if ($response === false)
		{
			$this->record_failure($this->last_error !== '' ? $this->last_error : 'no_response');
			$result['detail'] = $this->last_error !== '' ? $this->last_error : 'no_response';

			return $result;
		}

		$body = trim($response['body']);

		if ($body !== 'true' && $body !== 'false')
		{
			// "invalid" (wrong key or missing parameter) and anything else: not a verdict
			$detail = ($response['debug'] !== '') ? $response['debug'] : $this->truncate_bytes($body, 100);
			$this->record_failure($detail);
			$result['detail'] = $detail;

			return $result;
		}

		$this->record_success($body === 'true');

		$result['status'] = ($body === 'true') ? self::STATUS_SPAM : self::STATUS_HAM;
		$result['discard'] = $body === 'true' && strtolower($response['pro_tip']) === 'discard';

		return $result;
	}

	public function get_api_key_masked()
	{
		$key = $this->get_api_key();
		$length = strlen($key);

		if ($length === 0)
		{
			return '';
		}

		return ($length <= 4) ? str_repeat('*', $length) : str_repeat('*', $length - 4) . substr($key, -4);
	}

	public function is_circuit_open()
	{
		return $this->config !== null
			&& !empty($this->config['antispamguard_akismet_circuit_until'])
			&& (int) $this->config['antispamguard_akismet_circuit_until'] > time();
	}

	protected function get_api_key()
	{
		if ($this->config === null || !isset($this->config['antispamguard_akismet_api_key']))
		{
			return '';
		}

		return trim((string) $this->config['antispamguard_akismet_api_key']);
	}

	protected function record_failure($detail)
	{
		if ($this->config === null)
		{
			return;
		}

		$failures = isset($this->config['antispamguard_akismet_failure_count'])
			? ((int) $this->config['antispamguard_akismet_failure_count']) + 1
			: 1;

		if ($failures >= self::CIRCUIT_THRESHOLD)
		{
			// Stop calling for a while: a slow or failing service must not slow every submission down
			$this->config->set('antispamguard_akismet_circuit_until', time() + self::CIRCUIT_COOLDOWN, false);
			$failures = 0;
		}

		$this->config->set('antispamguard_akismet_failure_count', $failures, false);
		$this->config->set('antispamguard_akismet_last_error_time', time(), false);
		$this->config->set('antispamguard_akismet_last_error', $this->truncate_bytes($this->strip_control_chars((string) $detail), 200), false);
	}

	protected function record_success($is_spam)
	{
		if ($this->config === null)
		{
			return;
		}

		if (!empty($this->config['antispamguard_akismet_failure_count']))
		{
			$this->config->set('antispamguard_akismet_failure_count', 0, false);
		}

		if (!empty($this->config['antispamguard_akismet_circuit_until']))
		{
			$this->config->set('antispamguard_akismet_circuit_until', 0, false);
		}

		$this->config->set('antispamguard_akismet_last_ok_time', time(), false);
		$this->config->increment('antispamguard_akismet_count_checks', 1, false);

		if ($is_spam)
		{
			$this->config->increment('antispamguard_akismet_count_spam', 1, false);
		}
	}

	/**
	 * One POST, no retry (a lost answer may still have been counted by Akismet)
	 * and no redirect (the key and the submitted data must never move to
	 * another host).
	 *
	 * @param string $method API method name
	 * @param array  $fields
	 * @return array|false body (string), pro_tip (string), debug (string); false when there was no usable answer
	 */
	protected function post($method, array $fields)
	{
		$this->last_error = '';
		$http_client = $this->get_http_client();

		if ($http_client === null)
		{
			$this->last_error = 'no_http_client';

			return false;
		}

		try
		{
			$response = $http_client->request('POST', self::ENDPOINT . $method, array(
				'timeout'         => $this->get_timeout(),
				'connect_timeout' => $this->get_timeout(),
				'http_errors'     => false,
				'allow_redirects' => false,
				'headers'         => array(
					'User-Agent' => $this->get_user_agent(),
					'Accept'     => 'text/plain',
				),
				'form_params'     => $fields,
			));
		}
		catch (\Throwable $e)
		{
			$this->last_error = 'connection_failed';

			return false;
		}

		$status = (is_object($response) && is_callable(array($response, 'getStatusCode'))) ? (int) $response->getStatusCode() : 0;
		$debug = $this->header($response, 'X-akismet-debug-help');

		if ($status < 200 || $status >= 300)
		{
			$this->last_error = ($debug !== '') ? $debug : 'http_' . $status;

			return false;
		}

		$body = $this->read_body($response);

		if ($body === false)
		{
			$this->last_error = 'bad_response';

			return false;
		}

		return array(
			'body'    => $body,
			'pro_tip' => $this->header($response, 'X-akismet-pro-tip'),
			'debug'   => $debug,
		);
	}

	protected function header($response, $name)
	{
		if (!is_object($response) || !is_callable(array($response, 'getHeaderLine')))
		{
			return '';
		}

		return $this->truncate_bytes($this->strip_control_chars((string) $response->getHeaderLine($name)), 200);
	}

	protected function read_body($response)
	{
		if (!is_object($response) || !is_callable(array($response, 'getBody')))
		{
			return false;
		}

		$stream = $response->getBody();

		if (is_object($stream) && is_callable(array($stream, 'read')))
		{
			$contents = (string) $stream->read(self::MAX_RESPONSE_BYTES + 1);
		}
		else
		{
			$contents = (string) $stream;
		}

		return (strlen($contents) <= self::MAX_RESPONSE_BYTES) ? $contents : false;
	}

	protected function get_timeout()
	{
		return ($this->config !== null && isset($this->config['antispamguard_akismet_timeout']))
			? max(1, min(10, (int) $this->config['antispamguard_akismet_timeout']))
			: 3;
	}

	/**
	 * Akismet asks for "Application/version | Plugin/version".
	 */
	protected function get_user_agent()
	{
		if ($this->user_agent !== null)
		{
			return $this->user_agent;
		}

		$version = 'unknown';
		$composer_file = dirname(__DIR__) . '/composer.json';

		if (is_readable($composer_file))
		{
			$composer = json_decode((string) file_get_contents($composer_file), true);

			if (is_array($composer) && !empty($composer['version']))
			{
				$clean_version = preg_replace('/[^0-9A-Za-z.+-]/', '', (string) $composer['version']);
				$version = ($clean_version !== '') ? $clean_version : $version;
			}
		}

		$this->user_agent = 'phpBB/3.3 | AntiSpamGuard/' . $version;

		return $this->user_agent;
	}

	protected function get_http_client()
	{
		if ($this->http_client !== null && is_callable(array($this->http_client, 'request')))
		{
			return $this->http_client;
		}

		if (!class_exists('\\GuzzleHttp\\Client'))
		{
			return null;
		}

		try
		{
			$this->http_client = new \GuzzleHttp\Client();
		}
		catch (\Throwable $e)
		{
			$this->http_client = null;
		}

		return $this->http_client;
	}

	protected function strip_control_chars($value)
	{
		return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $value);
	}

	/**
	 * Cuts on a UTF-8 character boundary.
	 */
	protected function truncate_bytes($value, $max_bytes)
	{
		$value = (string) $value;

		if (strlen($value) <= $max_bytes)
		{
			return $value;
		}

		$value = substr($value, 0, (int) $max_bytes);

		// Drop a multi-byte character cut in the middle
		return (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*$/', '', $value);
	}
}
