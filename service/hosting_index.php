<?php
/**
 * Local IPv4 and IPv6 network (ASN) lookup for DB-IP ASN Lite CSV data,
 * used to tell hosting providers and data centres from home connections.
 *
 * @copyright (c) 2026 Mundophpbb
 * @license GNU General Public License, version 2 (GPL-2.0)
 */

namespace mundophpbb\antispamguard\service;

class hosting_index
{
	const MAX_UPLOAD = 67108864;
	protected const HEADER = "ASGAS01\n";
	protected const RECORD_SIZE = 38;
	protected const NAMES_HEADER = "ASGAN01\n";
	protected const NAME_SIZE = 48;
	protected const MAX_RECORDS = 2500000;
	protected const MAX_NAMES = 400000;
	protected const MAX_EXPANDED = 536870912;

	/** Organisation names that are never hosting, whatever else they contain. */
	protected const NEVER = array(
		'cloudflare', 'akamai technologies', 'akamai international', 'fastly', 'zscaler', 'netskope',
		'opendns', 'cisco', 'apple inc', 'starlink', 'spacex',
	);

	/** Hosting, cloud and server-rental brands. */
	protected const BRANDS = array(
		'amazon', 'google llc', 'google cloud', 'microsoft', 'digitalocean', 'ovh', 'hetzner',
		'linode', 'akamai connected cloud', 'vultr', 'choopa', 'constant company', 'contabo', 'leaseweb',
		'm247', 'datacamp', 'cdn77', 'alibaba', 'tencent', 'huawei cloud', 'oracle', 'scaleway',
		'online s.a.s', 'hostinger', 'ionos', '1&1', 'godaddy', 'colocrossing', 'psychz', 'quadranet',
		'servers.com', 'serverius', 'worldstream', 'hostwinds', 'dreamhost', 'bluehost', 'hostgator',
		'namecheap', 'liquid web', 'rackspace', 'softlayer', 'ibm cloud', 'fdcservers', 'frantech',
		'buyvm', 'ponynet', 'racknerd', 'zenlayer', 'gcore', 'g-core', 'equinix', 'upcloud', 'kamatera',
		'aeza', 'selectel', 'timeweb', 'firstvds', 'pq hosting', 'stark industries', 'locaweb', 'kinghost',
		'uolhost', 'uol diveo', 'hostdime', 'interserver', 'limestone networks', 'nocix', 'cherry servers',
		'netcup', 'strato', 'hostkey', 'ipxo', 'packethub', 'clouvider', 'latitude.sh', 'maxihost',
	);

	/** Generic words that describe a hosting business. */
	protected const GENERIC = array(
		'hosting', 'hosted', 'hospedagem', 'datacenter', 'data center', 'data centre', 'dedicated',
		'vps', 'colocation', 'server', 'servidor', 'cloud',
	);

	/** Words of access providers; they cancel a generic match (never a brand match). */
	protected const ACCESS = array(
		'telecom', 'telecomunic', 'telekom', 'provedor', 'fibra', 'fiber', 'fibre', 'broadband',
		'banda larga', 'mobile', 'movil', 'móvel', 'wireless', 'cable', 'dsl', 'internet service',
		'university', 'universidade', 'universit',
	);

	protected $path;
	protected $names_path;
	protected $reader;
	protected $size = 0;
	protected $names = null;
	protected $cache = array();

	public function __construct($root_path)
	{
		$this->path = $root_path . 'store/antispamguard-asn.dat';
		$this->names_path = $root_path . 'store/antispamguard-asn-names.dat';
	}

	public function available()
	{
		if ($this->reader === null)
		{
			$this->reader = @fopen($this->path, 'rb');
			if ($this->reader !== false)
			{
				$file = fstat($this->reader);
				$data_size = $file['size'] - strlen(self::HEADER);
				if ($data_size <= 0 || $data_size % self::RECORD_SIZE !== 0
					|| fread($this->reader, strlen(self::HEADER)) !== self::HEADER)
				{
					fclose($this->reader);
					$this->reader = false;
				}
				else
				{
					$this->size = intdiv($data_size, self::RECORD_SIZE);
				}
			}
		}
		return $this->reader !== false;
	}

	public function updated_at()
	{
		return $this->available() ? (int) fstat($this->reader)['mtime'] : 0;
	}

	public function total_ranges()
	{
		return $this->available() ? $this->size : 0;
	}

	/**
	 * Network of an address.
	 *
	 * @param string $ip
	 * @param array  $force_hosting ASNs the administrator treats as hosting
	 * @param array  $force_access  ASNs the administrator treats as not hosting
	 * @return array|null array('asn' => int, 'name' => string, 'hosting' => bool), or null when unknown
	 */
	public function lookup($ip, array $force_hosting = array(), array $force_access = array())
	{
		$ip = (string) $ip;
		if (!isset($this->cache[$ip]))
		{
			$this->cache[$ip] = $this->find($ip);
		}

		$network = $this->cache[$ip];
		if ($network === false)
		{
			return null;
		}

		if (in_array($network['asn'], $force_access, true))
		{
			$network['hosting'] = false;
		}
		else if (in_array($network['asn'], $force_hosting, true))
		{
			$network['hosting'] = true;
		}

		return $network;
	}

	/**
	 * Whether an organisation name looks like a hosting provider.
	 *
	 * @param string $name
	 * @return bool
	 */
	public static function is_hosting_name($name)
	{
		$name = ' ' . strtolower(trim((string) $name)) . ' ';
		if (trim($name) === '')
		{
			return false;
		}

		foreach (self::NEVER as $word)
		{
			if (strpos($name, $word) !== false)
			{
				return false;
			}
		}

		foreach (self::BRANDS as $word)
		{
			if (strpos($name, $word) !== false)
			{
				return true;
			}
		}

		$generic = false;
		foreach (self::GENERIC as $word)
		{
			if (strpos($name, $word) !== false)
			{
				$generic = true;
				break;
			}
		}
		if (!$generic)
		{
			return false;
		}

		foreach (self::ACCESS as $word)
		{
			if (strpos($name, $word) !== false)
			{
				return false;
			}
		}

		return true;
	}

	/**
	 * Turn a free-text list ("AS16509, 14061 # note") into ASN numbers.
	 *
	 * @param string $text
	 * @return int[]
	 */
	public static function parse_asn_list($text)
	{
		$list = array();
		foreach (preg_split('/[\s,;]+/', preg_replace('/#[^\r\n]*/', ' ', (string) $text)) as $item)
		{
			if (preg_match('/^(?:AS)?(\d{1,10})$/i', trim($item), $match) && (int) $match[1] > 0 && (int) $match[1] <= 4294967295)
			{
				$list[(int) $match[1]] = (int) $match[1];
			}
		}

		return array_slice(array_values($list), 0, 500);
	}

	public function import($source)
	{
		$file = @fopen($source, 'rb');
		if ($file === false)
		{
			return false;
		}
		$compressed = fread($file, 2) === "\x1f\x8b";
		fclose($file);
		if ($compressed && !in_array('compress.zlib', stream_get_wrappers(), true))
		{
			return false;
		}
		$file = @fopen(($compressed ? 'compress.zlib://' : '') . $source, 'rb');
		if ($file === false)
		{
			return false;
		}

		$ipv4 = tmpfile();
		$ipv6 = tmpfile();
		$output = @tempnam(dirname($this->path), 'asg-asn-');
		$names_output = @tempnam(dirname($this->path), 'asg-asn-');
		try
		{
			if ($ipv4 === false || $ipv6 === false || $output === false || $names_output === false
				|| realpath(dirname($output)) !== realpath(dirname($this->path)))
			{
				return false;
			}
			$streams = array('4' => $ipv4, '6' => $ipv6);
			$count = array('4' => 0, '6' => 0);
			$previous = array('4' => null, '6' => null);
			$names = array();
			$hosting = array();

			$first_line = true;
			$expanded = 0;
			while (($line = fgets($file, 2048)) !== false)
			{
				$expanded += strlen($line);
				if ($expanded > self::MAX_EXPANDED || strlen($line) >= 2047)
				{
					return false;
				}
				if ($first_line && substr($line, 0, 3) === "\xef\xbb\xbf")
				{
					$line = substr($line, 3);
				}
				$first_line = false;
				if (trim($line) === '')
				{
					continue;
				}

				// ip_start,ip_end,asn,"organisation": only the last field may hold commas or quotes.
				$row = explode(',', rtrim($line, "\r\n"), 4);
				if (count($row) < 3 || !preg_match('/^"?(?:AS)?(\d{1,10})"?$/i', trim($row[2]), $match))
				{
					return false;
				}
				$asn = (int) $match[1];
				$from = $this->encode_ip(trim($row[0], "\" \t"));
				$to = $this->encode_ip(trim($row[1], "\" \t"));
				if ($asn < 1 || $asn > 4294967295 || $from === '' || $to === '' || $from[0] !== $to[0] || strcmp($from, $to) > 0)
				{
					return false;
				}

				if (!isset($names[$asn]))
				{
					if (count($names) >= self::MAX_NAMES)
					{
						return false;
					}
					$name = isset($row[3]) ? trim($row[3]) : '';
					if (strlen($name) >= 2 && $name[0] === '"' && substr($name, -1) === '"')
					{
						$name = str_replace('""', '"', substr($name, 1, -1));
					}
					$name = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $name));
					$names[$asn] = $this->cut_name($name);
					$hosting[$asn] = self::is_hosting_name($name);
				}

				$family = $from[0];
				if (($previous[$family] !== null && strcmp($from, $previous[$family]) <= 0)
					|| ++$count[$family] > self::MAX_RECORDS
					|| fwrite($streams[$family], $from . substr($to, 1) . pack('N', $asn) . ($hosting[$asn] ? "\1" : "\0")) !== self::RECORD_SIZE)
				{
					return false;
				}
				$previous[$family] = $to;
			}

			$total = array_sum($count);
			if (!feof($file) || $total < 1 || !$this->write_index($output, $streams, $count)
				|| !$this->write_names($names_output, $names))
			{
				return false;
			}
			if (!@rename($names_output, $this->names_path) || !@rename($output, $this->path))
			{
				return false;
			}
			if (is_resource($this->reader))
			{
				fclose($this->reader);
			}
			$this->reader = null;
			$this->names = null;
			$this->cache = array();

			return $total;
		}
		finally
		{
			fclose($file);
			foreach (array($ipv4, $ipv6) as $stream)
			{
				if (is_resource($stream))
				{
					fclose($stream);
				}
			}
			foreach (array($output, $names_output) as $temporary)
			{
				if ($temporary !== false && is_file($temporary))
				{
					@unlink($temporary);
				}
			}
		}
	}

	protected function find($ip)
	{
		if (stripos($ip, '::ffff:') === 0)
		{
			$mapped = inet_pton($ip);
			if ($mapped !== false && substr($mapped, 0, 12) === str_repeat("\0", 10) . "\xff\xff")
			{
				$ip = inet_ntop(substr($mapped, 12));
			}
		}
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) || !$this->available())
		{
			return false;
		}

		$key = $this->encode_ip($ip);
		$low = 0;
		$high = $this->size - 1;
		while ($low <= $high)
		{
			$middle = intdiv($low + $high, 2);
			if (fseek($this->reader, strlen(self::HEADER) + ($middle * self::RECORD_SIZE)) !== 0)
			{
				return false;
			}
			$record = fread($this->reader, self::RECORD_SIZE);
			if ($record === false || strlen($record) !== self::RECORD_SIZE)
			{
				return false;
			}

			if (strcmp($key, substr($record, 0, 17)) < 0)
			{
				$high = $middle - 1;
			}
			else if (strcmp($key, $record[0] . substr($record, 17, 16)) > 0)
			{
				$low = $middle + 1;
			}
			else
			{
				$asn = unpack('Nasn', substr($record, 33, 4))['asn'];

				return array(
					'asn' => (int) $asn,
					'name' => $this->name((int) $asn),
					'hosting' => $record[37] === "\1",
				);
			}
		}

		return false;
	}

	protected function name($asn)
	{
		if ($this->names === null)
		{
			$this->names = @fopen($this->names_path, 'rb');
			if ($this->names !== false && fread($this->names, strlen(self::NAMES_HEADER)) !== self::NAMES_HEADER)
			{
				fclose($this->names);
				$this->names = false;
			}
		}
		if ($this->names === false)
		{
			return '';
		}

		$record_size = 4 + self::NAME_SIZE;
		$low = 0;
		$high = intdiv(fstat($this->names)['size'] - strlen(self::NAMES_HEADER), $record_size) - 1;
		$key = pack('N', $asn);
		while ($low <= $high)
		{
			$middle = intdiv($low + $high, 2);
			if (fseek($this->names, strlen(self::NAMES_HEADER) + ($middle * $record_size)) !== 0)
			{
				return '';
			}
			$record = fread($this->names, $record_size);
			if ($record === false || strlen($record) !== $record_size)
			{
				return '';
			}

			$compare = strcmp($key, substr($record, 0, 4));
			if ($compare < 0)
			{
				$high = $middle - 1;
			}
			else if ($compare > 0)
			{
				$low = $middle + 1;
			}
			else
			{
				return rtrim(substr($record, 4), "\0");
			}
		}

		return '';
	}

	/**
	 * Cut a name to the record size without splitting a UTF-8 character.
	 */
	protected function cut_name($name)
	{
		if (strlen($name) <= self::NAME_SIZE)
		{
			return $name;
		}

		$name = substr($name, 0, self::NAME_SIZE);
		while ($name !== '' && !preg_match('//u', $name))
		{
			$name = substr($name, 0, -1);
		}

		return $name;
	}

	protected function write_index($output, array $streams, array $count)
	{
		$target = @fopen($output, 'wb');
		if ($target === false)
		{
			return false;
		}
		try
		{
			if (fwrite($target, self::HEADER) !== strlen(self::HEADER))
			{
				return false;
			}
			foreach ($streams as $family => $stream)
			{
				rewind($stream);
				if (stream_copy_to_stream($stream, $target) !== $count[$family] * self::RECORD_SIZE)
				{
					return false;
				}
			}
			return fflush($target);
		}
		finally
		{
			fclose($target);
		}
	}

	protected function write_names($output, array $names)
	{
		$target = @fopen($output, 'wb');
		if ($target === false)
		{
			return false;
		}
		try
		{
			ksort($names, SORT_NUMERIC);
			if (fwrite($target, self::NAMES_HEADER) !== strlen(self::NAMES_HEADER))
			{
				return false;
			}
			foreach ($names as $asn => $name)
			{
				if (fwrite($target, pack('N', $asn) . str_pad($name, self::NAME_SIZE, "\0")) !== 4 + self::NAME_SIZE)
				{
					return false;
				}
			}
			return fflush($target);
		}
		finally
		{
			fclose($target);
		}
	}

	protected function encode_ip($ip)
	{
		if (!filter_var($ip, FILTER_VALIDATE_IP))
		{
			return '';
		}
		$packed = inet_pton($ip);
		return strlen($packed) === 4 ? '4' . str_repeat("\0", 12) . $packed : '6' . $packed;
	}
}
