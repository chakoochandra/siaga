<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * CSRF refusal: a clear message instead of "The action you have requested is not allowed", JSON for AJAX calls, and a
 * log line saying what was wrong (no cookie, no token in the form, or a different value), so the cause can be found.
 * The check itself is CodeIgniter's (the posted token must equal the CSRF cookie); assets/js/csrf.js keeps forms current.
 */
class MY_Security extends CI_Security
{
	public function csrf_show_error()
	{
		$cookie = isset($_COOKIE[$this->_csrf_cookie_name]) ? (string) $_COOKIE[$this->_csrf_cookie_name] : null;
		// CI_Security::csrf_verify() has already removed the token from $_POST; $_REQUEST still has the posted copy
		$posted = isset($_REQUEST[$this->_csrf_token_name]) && is_string($_REQUEST[$this->_csrf_token_name]) ? (string) $_REQUEST[$this->_csrf_token_name] : null;
		$why = $cookie === null ? 'no CSRF cookie (expired, blocked, or the request came from another site)'
			: ($posted === null ? 'no CSRF token in the form' : 'the form token differs from the cookie (page older than the cookie)');
		$uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
		$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
		log_message('error', 'CSRF refused ' . substr($uri, 0, 200) . ': ' . $why
			. ($cookie !== null && $posted !== null ? ' [cookie ' . substr($cookie, 0, 6) . '.. form ' . substr($posted, 0, 6) . '..]' : '')
			. ($ref !== '' ? ' referer ' . substr($ref, 0, 200) : ''));

		$message = 'Formulir tidak dapat diproses karena sesi keamanannya sudah berganti (misalnya halaman terlalu lama dibuka atau '
			. 'dibuka di tab lain). Muat ulang halaman, lalu ulangi.';

		$ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
		if ($ajax) {
			set_status_header(403);
			header('Content-Type: application/json; charset=utf-8');
			// a fresh token lets the page retry without a reload
			echo json_encode(array('ok' => false, 'error' => $message, 'csrf' => $this->get_csrf_hash(), 'csrf_hash' => $this->get_csrf_hash()));
			exit(7);
		}

		$back = $ref !== '' && parse_url($ref, PHP_URL_HOST) === (isset($_SERVER['HTTP_HOST']) ? parse_url('//' . $_SERVER['HTTP_HOST'], PHP_URL_HOST) : null)
			? ' <a href="' . htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') . '">Kembali ke halaman sebelumnya</a>' : '';
		show_error($message . $back, 403, 'Sesi Formulir Berakhir');
	}
}
