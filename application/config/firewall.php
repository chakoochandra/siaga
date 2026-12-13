<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Security headers, firewall signatures and rate limit of every request (application/hooks/Security_hooks.php).
 * Read by the hook directly (it runs before CodeIgniter loads its config), so plain PHP values only.
 *
 * This file is replaced by every SIAGA update. To change a value for one installation, put it in config.php (which updates
 * keep) instead; keys given there win over the ones here:
 *     $config['firewall_override'] = array('csp' => 'enforce', 'rate_guest' => 0);
 */
$config['firewall'] = array(

	// ---------------------------------------------------------------- headers (every web response)
	'headers' => array(
		'Referrer-Policy'              => 'strict-origin-when-cross-origin',
		'X-Content-Type-Options'       => 'nosniff',
		// no other site may show SIAGA in a frame (clickjacking); its own pages may (document previews)
		'X-Frame-Options'              => 'SAMEORIGIN',
		'Cross-Origin-Opener-Policy'   => 'same-origin-allow-popups',
		// other sites may not load SIAGA pages / JSON / files as a resource; the court's own hosts (same site) still may
		'Cross-Origin-Resource-Policy' => 'same-site',
		// camera: the camera form field (MY_form_helper)
		'Permissions-Policy'           => 'camera=(self), geolocation=(), microphone=(), payment=(), usb=()',
	),

	// Strict-Transport-Security, only on https requests (direct or behind a proxy that sends X-Forwarded-Proto: https).
	// Seconds; 0 = not sent. Browsers then refuse plain http for this host for that long, so it is off by default: many
	// installations are opened over http on the office network. Only when every address is https: 31536000 (a year).
	'hsts_max_age' => 0,

	// ---------------------------------------------------------------- Content-Security-Policy
	// enforce | report (Content-Security-Policy-Report-Only: the browser only reports what it would block) | off.
	// SIAGA pages use inline scripts and onclick handlers, so scripts keep 'unsafe-inline'; the policy limits WHERE code,
	// styles, fonts and connections may come from, stops plugins (object-src) and <base> tricks, and keeps SIAGA out of
	// other sites' frames. Run "report" first: violations go to /csp-report and are logged ("CSP blocked ..." in
	// application/logs). Add what is legitimately missing to csp_extra, then switch to "enforce".
	'csp' => 'report',

	// extra allowed origins, e.g. 'https://widget.example.com': added to scripts, styles, fonts and connections.
	// Images, video and frames already allow any https address.
	'csp_extra' => array(),

	// ---------------------------------------------------------------- firewall (requests of visitors not signed in)
	// Online-gambling ("judol") spam in the URL or in form fields: refused (403) and logged.
	// Signed-in staff are not inspected: they work with gambling-related cases.
	// Deliberately NOT "judi" / "perjudian" alone. PCRE, case-insensitive, against the decoded text with - _ + . as spaces.
	'waf_enabled' => TRUE,
	'waf_gambling' => array(
		'slot\s*-?\s*(gacor|online|88|777|thailand|demo|zeus|maxwin|resmi|terpercaya|deposit|dana|pulsa)',
		'(situs|link|agen|bandar|daftar|akun)\s+(slot|togel|toto|judol|casino|sbobet)',
		'gacor', 'maxwin', 'togel', 'toto\s*(4d|macau|slot|gelap)', 'sbobet', 'judol\b', 'scatter\s+hitam',
		'mahjong\s+ways', 'kakek\s+zeus', 'gates\s+of\s+olympus', 'pragmatic\s+play', 'rtp\s+(live|slot)',
		'bonus\s+new\s+member', 'link\s+alternatif', 'depo(sit)?\s*(5|10|25)\s*(k|rb|ribu|000)\b', 'wd\s+(cepat|lancar)',
		'casino\s+online', 'live\s+casino', 'situs\s+judi', 'agen\s+judi', 'bandar\s+(judi|bola|togel)',
	),
	// first URI segments never inspected nor rate limited. download: icons and photos are served through PHP, so one page
	// makes many of these requests. Scheduled jobs run from the command line and never get here.
	'waf_skip' => array('download'),

	// ---------------------------------------------------------------- rate limit
	// Requests per minute: per signed-in user, else per IP (an office behind one public address shares it). 0 = no limit.
	// Behind a reverse proxy on this server or network, the visitor's address is the one the proxy reports.
	// Over the limit: 429 with Retry-After. Counters are small files in writable/cache/ratelimit.
	'rate_guest' => 300,
	'rate_user'  => 900,
);
