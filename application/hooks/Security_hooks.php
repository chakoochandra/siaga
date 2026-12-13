<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Request protections (config/firewall.php; the same ones JOSS and the court website have):
 *  - headers()   pre_system: forged "I am localhost" headers neutralised (distrust_forged_loopback), security headers and the Content-Security-Policy on every web response, and the CSP
 *                violation reports (POST .../csp-report: logged, answered 204, nothing else runs);
 *  - firewall()  post_controller_constructor: rate limit (per user / per IP) and the online-gambling spam signatures
 *                (visitors not signed in only).
 *
 * PHP 5.6 compatible.
 */
class Security_hooks
{
	/** Reports read per IP per minute; the same violation is logged once per DEDUPE seconds. */
	const REPORTS_PER_MINUTE = 30;
	const DEDUPE = 600;

	private static $cfg = null;

	private static function cfg()
	{
		if (self::$cfg === null) {
			$config = array();
			if (is_file(APPPATH . 'config/firewall.php')) {
				include APPPATH . 'config/firewall.php';
			}
			$cfg = isset($config['firewall']) && is_array($config['firewall']) ? $config['firewall'] : array();

			// this installation's own values: config.php is kept by updates, firewall.php is not
			$config = array();
			if (is_file(APPPATH . 'config/config.php')) {
				include APPPATH . 'config/config.php';
			}
			if (isset($config['firewall_override']) && is_array($config['firewall_override'])) {
				$cfg = array_merge($cfg, $config['firewall_override']);
			}
			self::$cfg = $cfg;
		}
		return self::$cfg;
	}

	private static function get($key, $default)
	{
		$c = self::cfg();
		return array_key_exists($key, $c) ? $c[$key] : $default;
	}

	// ------------------------------------------------------------------ headers

	/**
	 * Address headers that claim the visitor is this server itself (127.x, ::1) become "UNKNOWN". get_client_ip() believes
	 * these headers, so without this anyone could pass for a local visitor (is_localhost(), is_local_ip()) by sending
	 * "X-Forwarded-For: 127.0.0.1". Not removed but replaced: without the header get_client_ip() would use REMOTE_ADDR,
	 * which IS 127.0.0.1 when a reverse proxy runs on this server.
	 */
	private function distrust_forged_loopback()
	{
		foreach (array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED') as $h) {
			if (isset($_SERVER[$h]) && preg_match('/^\s*(for=)?["\[]*(127\.|::1|::ffff:127\.|0:0:0:0:0:0:0:1|localhost)/i', (string) $_SERVER[$h])) {
				$_SERVER[$h] = 'UNKNOWN';
			}
		}
	}

	public function headers()
	{
		if (is_cli()) {
			return;
		}
		$this->distrust_forged_loopback();
		if (headers_sent()) {
			return;
		}
		if ($this->is_report_request()) {
			$this->csp_report(); // exits
		}

		header_remove('X-Powered-By');
		foreach ((array) self::get('headers', array()) as $name => $value) {
			if ($value !== '' && $value !== null) {
				header($name . ': ' . $value);
			}
		}
		$hsts = (int) self::get('hsts_max_age', 0);
		if ($hsts > 0 && $this->is_https()) {
			header('Strict-Transport-Security: max-age=' . $hsts);
		}

		$mode = (string) self::get('csp', 'off');
		if ($mode === 'enforce' || $mode === 'report') {
			header(($mode === 'report' ? 'Content-Security-Policy-Report-Only: ' : 'Content-Security-Policy: ') . $this->csp());
		}
	}

	private function csp()
	{
		$extra = array_values(array_filter((array) self::get('csp_extra', array())));
		$cdn   = array('https://cdn.jsdelivr.net', 'https://cdnjs.cloudflare.com', 'https://unpkg.com', 'https://code.jquery.com');

		$policy = array(
			'default-src'     => array("'self'"),
			'script-src'      => array_merge(array("'self'", "'unsafe-inline'", "'unsafe-eval'"), $cdn, array('https://static.cloudflareinsights.com'), $extra),
			'style-src'       => array_merge(array("'self'", "'unsafe-inline'"), $cdn, array('https://fonts.googleapis.com'), $extra),
			'font-src'        => array_merge(array("'self'", 'data:'), $cdn, array('https://fonts.gstatic.com'), $extra),
			'img-src'         => array("'self'", 'data:', 'blob:', 'https:'),
			'media-src'       => array("'self'", 'data:', 'blob:', 'https:'),
			'frame-src'       => array("'self'", 'https:'),
			'connect-src'     => array_merge(array("'self'", 'https://cloudflareinsights.com'), $extra),
			'worker-src'      => array("'self'", 'blob:'),
			'object-src'      => array("'none'"),
			'base-uri'        => array("'self'"),
			'form-action'     => array("'self'"),
			'frame-ancestors' => array("'self'"),
		);

		$out = array();
		foreach ($policy as $directive => $sources) {
			$out[] = $directive . ' ' . implode(' ', array_unique($sources));
		}
		$out[] = 'report-uri ' . $this->base_path() . 'csp-report';
		return implode('; ', $out);
	}

	/** Path of the app's root, with a trailing slash ("/" or "/siaga/"). */
	private function base_path()
	{
		$dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/'));
		return rtrim($dir, '/') . '/';
	}

	private function is_https()
	{
		if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
			return true;
		}
		return isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
	}

	// ------------------------------------------------------------------ CSP reports

	private function is_report_request()
	{
		if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
			return false;
		}
		$path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
		return $path === $this->base_path() . 'csp-report' || $path === $this->base_path() . 'index.php/csp-report';
	}

	/**
	 * Logs a browser's CSP violation report ("CSP blocked ..."). Always 204, also over the limit (a 429 would be an error
	 * in the visitor's console). Browser extensions and antivirus injections are dropped; a violation is logged once per DEDUPE.
	 */
	private function csp_report()
	{
		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
		if ($this->hit('csp:' . $ip, self::REPORTS_PER_MINUTE) <= self::REPORTS_PER_MINUTE) {
			$body = json_decode((string) file_get_contents('php://input', false, null, 0, 65536), true);
			$r = is_array($body) ? (isset($body['csp-report']) ? $body['csp-report'] : $body) : null;
			if (is_array($r)) {
				$blocked   = isset($r['blocked-uri']) ? (string) $r['blocked-uri'] : '';
				$source    = isset($r['source-file']) ? (string) $r['source-file'] : '';
				$directive = isset($r['effective-directive']) ? (string) $r['effective-directive'] : (isset($r['violated-directive']) ? (string) $r['violated-directive'] : '');
				$policy    = isset($r['original-policy']) ? (string) $r['original-policy'] : '';
				$noise = preg_match('~^(chrome|moz|safari|ms-browser)-extension~', $blocked . $source)
					|| preg_match('~kaspersky-labs|kis\.v2\.scr|eset\.|avast|avg\.com|bitdefender|norton~i', $policy . ' ' . $blocked . ' ' . $source);
				$line = isset($r['line-number']) ? (int) $r['line-number'] : 0;
				if (!$noise && $this->first_time('cspseen:' . sha1($blocked . '|' . $directive . '|' . $source . '|' . $line))) {
					log_message('error', 'CSP blocked ' . substr($blocked !== '' ? $blocked : '(inline)', 0, 200)
						. ' | directive ' . substr($directive, 0, 60)
						. ' | page ' . substr(isset($r['document-uri']) ? (string) $r['document-uri'] : '', 0, 300)
						. ' | source ' . substr($source, 0, 300) . ($line ? ':' . $line : ''));
				}
			}
		}
		header('HTTP/1.1 204 No Content', true, 204);
		exit;
	}

	// ------------------------------------------------------------------ rate limit + gambling signatures

	public function firewall()
	{
		if (is_cli()) {
			return;
		}
		$CI =& get_instance();
		$seg = strtolower((string) $CI->uri->segment(1));
		if (in_array($seg, array_map('strtolower', (array) self::get('waf_skip', array())), true)) {
			return;
		}

		$uid = 0;
		if (isset($CI->ion_auth) && $CI->ion_auth->logged_in()) {
			$uid = (int) $CI->ion_auth->get_user_id();
		}

		$limit = (int) self::get($uid ? 'rate_user' : 'rate_guest', 0);
		if ($limit > 0) {
			$key = $uid ? 'rate:u' . $uid : 'rate:ip' . $this->visitor_ip();
			if ($this->hit($key, $limit) > $limit) {
				log_message('error', 'Rate limit: ' . $key . ' over ' . $limit . '/minute (' . $CI->uri->uri_string() . ')');
				header('Retry-After: ' . (60 - (int) date('s')));
				show_error('Terlalu banyak permintaan. Coba lagi dalam satu menit.', 429, 'Terlalu Banyak Permintaan');
			}
		}

		if ($uid || !self::get('waf_enabled', false)) {
			return;
		}
		if (($hit = $this->gambling($CI)) !== null) {
			log_message('error', 'WAF blocked gambling spam: "' . $hit . '" ip ' . $CI->input->ip_address() . ' ' . $CI->input->method(true)
				. ' ' . substr($CI->uri->uri_string() . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 0, 300)
				. ' ua ' . substr((string) $CI->input->user_agent(), 0, 200));
			show_error('Permintaan ditolak.', 403, 'Akses Ditolak');
		}
	}

	/**
	 * Address used for the guest rate limit. Behind a reverse proxy on this server / network (private REMOTE_ADDR) it is the
	 * last address in X-Forwarded-For, the one that proxy added; otherwise all visitors would share one counter.
	 */
	private function visitor_ip()
	{
		$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
		$public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
		if (!$public && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$hops = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
			$last = trim(end($hops));
			if (filter_var($last, FILTER_VALIDATE_IP)) {
				return $last;
			}
		}
		return $ip;
	}

	/** The first matching signature's match, or null. Looks at the path, the query string and (non-GET) form fields. */
	private function gambling($CI)
	{
		$parts = array(rawurldecode((string) $CI->uri->uri_string()));
		$walk = function ($v) use (&$parts) {
			if (is_scalar($v)) {
				$parts[] = (string) $v;
			}
		};
		$query = (array) $CI->input->get();
		array_walk_recursive($query, $walk);
		if (!in_array($CI->input->method(true), array('GET', 'HEAD', 'OPTIONS'), true)) {
			$post = (array) $CI->input->post();
			array_walk_recursive($post, $walk);
		}

		$text = implode(' ', $parts);
		$text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
		$text = preg_replace('/[\s_+\-.]+/u', ' ', $text);

		foreach ((array) self::get('waf_gambling', array()) as $pattern) {
			if (@preg_match('/' . str_replace('/', '\/', $pattern) . '/iu', $text, $m) === 1) {
				return $m[0];
			}
		}
		return null;
	}

	// ------------------------------------------------------------------ small file counters (writable/cache/ratelimit)

	private function dir()
	{
		$dir = (defined('WRITEPATH') ? WRITEPATH : APPPATH . '../writable/') . 'cache/ratelimit/';
		if (!is_dir($dir)) {
			@mkdir($dir, 0775, true);
		}
		return $dir;
	}

	/** Counts a request of $key in the current minute; returns the count (stops counting past $limit + 1). */
	private function hit($key, $limit)
	{
		$file = $this->dir() . sha1($key) . '.cnt';
		$fp = @fopen($file, 'c+');
		if (!$fp) {
			return 0; // cannot count: never block because of it
		}
		flock($fp, LOCK_EX);
		$minute = date('YmdHi');
		$raw = trim((string) stream_get_contents($fp));
		$n = 0;
		if ($raw !== '' && strpos($raw, $minute . ':') === 0) {
			$n = (int) substr($raw, strlen($minute) + 1);
		}
		if ($n <= $limit) {
			$n++;
			ftruncate($fp, 0);
			rewind($fp);
			fwrite($fp, $minute . ':' . $n);
		}
		flock($fp, LOCK_UN);
		fclose($fp);
		if (mt_rand(1, 500) === 1) {
			$this->sweep();
		}
		return $n;
	}

	/** TRUE the first time $key is seen within DEDUPE seconds. */
	private function first_time($key)
	{
		$file = $this->dir() . sha1($key) . '.seen';
		if (is_file($file) && filemtime($file) > time() - self::DEDUPE) {
			return false;
		}
		@touch($file);
		return true;
	}

	/** Removes counters older than an hour. */
	private function sweep()
	{
		foreach (array_merge((array) glob($this->dir() . '*.cnt'), (array) glob($this->dir() . '*.seen')) as $f) {
			if (is_file($f) && filemtime($f) < time() - 3600) {
				@unlink($f);
			}
		}
	}
}
