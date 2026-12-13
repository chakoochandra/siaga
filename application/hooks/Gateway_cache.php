<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shares a good DialogWA gateway check between sessions (writable/cache/gateway_ok.txt). My_hooks::check_gateway() keeps its
 * answer per session, so every new visitor waited for a request to the gateway (about a second). Around it, in config/hooks.php:
 *  - forget()  before handle_reset: ?reset_cache=1 clears the shared answer too;
 *  - prime()   before check_gateway: gives a session without an answer the shared one, when it is younger than TTL;
 *  - store()   after check_gateway: saves a good answer.
 * Only good answers are shared: a failed check stops the request inside check_gateway and is never stored here.
 */
class Gateway_cache
{
	/** Seconds; same as My_hooks::GATEWAY_CACHE_TTL. */
	const TTL = 3600;

	private function file()
	{
		return (defined('WRITEPATH') ? WRITEPATH : APPPATH . '../writable/') . 'cache/gateway_ok.txt';
	}

	/** Identifies the gateway settings, so that changing them in Konfigurasi is checked again at once. */
	private function settings()
	{
		$s = '';
		foreach (array('DIALOGWA_API_URL', 'DIALOGWA_SESSION', 'DIALOGWA_TOKEN') as $c) {
			$s .= '|' . (defined($c) ? constant($c) : '');
		}
		return sha1($s);
	}

	public function forget()
	{
		$CI =& get_instance();
		if (!is_cli() && $CI->input->get('reset_cache') === '1') {
			@unlink($this->file());
		}
	}

	/** Time of the shared good check, or 0. */
	private function checked_at()
	{
		$raw = is_file($this->file()) ? explode(' ', trim((string) @file_get_contents($this->file()))) : array();
		return count($raw) === 2 && $raw[1] === $this->settings() ? (int) $raw[0] : 0;
	}

	public function prime()
	{
		$CI =& get_instance();
		if (is_cli() || !isset($CI->session) || $CI->session->userdata('gateway_checked_at') !== null) {
			return;
		}
		$at = $this->checked_at();
		if ($at > 0 && time() - $at < self::TTL) {
			$CI->session->set_userdata(array('gateway_valid' => true, 'gateway_checked_at' => $at, 'gateway_message' => ''));
		}
	}

	public function store()
	{
		$CI =& get_instance();
		if (is_cli() || !isset($CI->session) || !$CI->session->userdata('gateway_valid')) {
			return;
		}
		$at = (int) $CI->session->userdata('gateway_checked_at');
		// only a check made in this request: an older session answer may belong to other gateway settings
		if ($at >= (int) $_SERVER['REQUEST_TIME'] && $at > $this->checked_at()) {
			@file_put_contents($this->file(), $at . ' ' . $this->settings(), LOCK_EX);
		}
	}
}
