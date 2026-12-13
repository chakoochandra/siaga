<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Can the web server write everything an update replaces? Used by the update banner (partials/_update_banner.php), which
 * only offers the update when ok(), and by Updater::apply(), which refuses it otherwise: an update that stops half-way
 * because of one file it may not write leaves a mix of two versions.
 *
 * Checked: the folders and files that Updater_lib writes (release package, backup, download). Not checked, because an update
 * never touches them: logs, caches, uploads, config.php and database.php. They often belong to another user (cron as root), and
 * the banner takes the place of the whole page, so a false alarm would lock everybody out.
 *
 * PHP 5.6 compatible.
 */
class Update_permissions
{
	/** Files named per folder; the others are only counted. */
	const EXAMPLES = 5;

	/** Files of the release package in the application's root folder. */
	protected $root_files = array('.htaccess', 'README.md', 'changelogs.md', 'composer.json', 'index.example.php', 'license.txt', 'robots.txt');

	/** Relative paths an update never writes (excluded from the package or kept: see build.php). */
	protected $kept = array('application/logs', 'application/cache', 'application/config/config.php', 'application/config/database.php');

	protected $root;
	protected $writable;
	protected $temp;
	protected $report = null;

	/** @param array $params root, writable, temp: other folders than the application's own (tests) */
	public function __construct($params = array())
	{
		$this->root     = $this->clean(isset($params['root']) ? $params['root'] : FCPATH);
		$this->writable = $this->clean(isset($params['writable']) ? $params['writable'] : WRITEPATH);
		$this->temp     = $this->clean(isset($params['temp']) ? $params['temp'] : sys_get_temp_dir());
	}

	/** Everything writable? */
	public function ok()
	{
		foreach ($this->report() as $item) {
			if (!$item['ok']) {
				return false;
			}
		}
		return true;
	}

	/**
	 * @return array[] one per folder: label (without the server's own path), path, ok, missing, count (paths that cannot be
	 *                 written), examples (some of them)
	 */
	public function report()
	{
		if ($this->report !== null) {
			return $this->report;
		}
		clearstatcache();

		$files = array();
		foreach ($this->root_files as $f) {
			if (is_file($this->root . '/' . $f)) {
				$files[] = $this->root . '/' . $f;
			}
		}
		$this->report = array(
			$this->item(basename($this->root) . '/', $this->root, $files),
			$this->item('application/', $this->root . '/application', null),
			$this->item('assets/', $this->root . '/assets', null),
			// the backup and the downloaded package; made by the updater when they are missing
			$this->item('writable/', $this->writable, array_filter(array(
				$this->writable . '/backups', $this->writable . '/backups/latest.txt',
				$this->writable . '/updates', $this->writable . '/updates/release.zip',
			), 'file_exists')),
			$this->item('Folder sementara PHP', $this->temp, array()),
		);
		return $this->report;
	}

	/** @param string[]|null $inside paths to check besides the folder itself; null = everything in it */
	protected function item($label, $path, $inside)
	{
		$item = array('label' => $label, 'path' => $path, 'ok' => true, 'missing' => false, 'count' => 0, 'examples' => array());
		if (!is_dir($path)) {
			$item['ok'] = false;
			$item['missing'] = true;
			return $item;
		}
		$this->check($path, $item);
		if ($inside === null) {
			$this->walk($path, $item);
		} else {
			foreach ($inside as $p) {
				$this->check($p, $item);
			}
		}
		$item['ok'] = $item['count'] === 0;
		return $item;
	}

	protected function walk($dir, &$item)
	{
		$names = @scandir($dir);
		if ($names === false) {
			$this->bad($dir, $item);
			return;
		}
		foreach ($names as $name) {
			$path = $dir . '/' . $name;
			if ($name === '.' || $name === '..' || in_array(substr($path, strlen($this->root) + 1), $this->kept, true)) {
				continue;
			}
			$this->check($path, $item);
			if (is_dir($path) && !is_link($path)) {
				$this->walk($path, $item);
			}
		}
	}

	protected function check($path, &$item)
	{
		// Windows: is_writable() takes milliseconds per file (seconds for the whole application) and misjudges folders. The
		// folder permissions are inherited, so the top folder is tried by writing, and files by their read-only attribute.
		if ($this->is_windows()) {
			$ok = is_dir($path) ? ($path !== $item['path'] || $this->try_write($path)) : (@fileperms($path) & 0200) !== 0;
		} else {
			$ok = is_writable($path);
		}
		if (!$ok) {
			$this->bad($path, $item);
		}
	}

	protected function bad($path, &$item)
	{
		$item['count']++;
		if (count($item['examples']) < self::EXAMPLES) {
			$item['examples'][] = $path;
		}
	}

	protected function try_write($dir)
	{
		$file = $dir . '/.write-test-' . uniqid('', true);
		$fp = @fopen($file, 'x');
		if (!$fp) {
			return false;
		}
		fclose($fp);
		@unlink($file);
		return true;
	}

	/**
	 * Commands that give the web server's user the folders (Linux), for the administrator.
	 *
	 * @return string[] empty on Windows
	 */
	public function fix_commands()
	{
		if ($this->is_windows()) {
			return array();
		}
		$user = $this->web_user();
		$dir  = preg_match('#^[\w./-]+$#', $this->root) ? $this->root : escapeshellarg($this->root);
		$out  = array('chown -R ' . $user . ' ' . $dir, 'chmod -R u+rwX ' . $dir);
		// SELinux refuses web applications to write, whoever owns the files
		if (trim((string) @file_get_contents('/sys/fs/selinux/enforce')) === '1') {
			$out[] = 'chcon -R -t httpd_sys_rw_content_t ' . $dir;
		}
		return $out;
	}

	/** "user:group" that PHP runs as. */
	public function web_user()
	{
		if (function_exists('posix_geteuid') && function_exists('posix_getpwuid') && function_exists('posix_getgrgid')) {
			$u = @posix_getpwuid(posix_geteuid());
			$g = @posix_getgrgid(posix_getegid());
			if (!empty($u['name'])) {
				return $u['name'] . ':' . (!empty($g['name']) ? $g['name'] : $u['name']);
			}
		}
		return 'apache:apache';
	}

	protected function is_windows()
	{
		return DIRECTORY_SEPARATOR === '\\';
	}

	protected function clean($path)
	{
		$real = realpath($path);
		return rtrim(str_replace('\\', '/', $real !== false ? $real : $path), '/');
	}
}
