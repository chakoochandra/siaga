<?php
defined('BASEPATH') or exit('No direct script access allowed');

/*
 * 404 page: show_404() and show_error(..., 404). Stands alone (no layout, helpers or database): it is also shown when no
 * controller was found, before CodeIgniter has loaded anything.
 * AJAX requests get a short fragment instead of a whole page.
 */
$app = defined('APP_SHORT_NAME') && APP_SHORT_NAME ? APP_SHORT_NAME : 'SIAGA';
$esc = function ($s) {
	return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
$root = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')), '/') . '/';

// CodeIgniter's own texts are English: shown in Indonesian. A text given by the caller is kept.
$default = !isset($heading) || $heading === '404 Page Not Found';
$title = $default || $heading === 'An Error Was Encountered' ? 'Halaman tidak ditemukan' : strip_tags($heading);
$text = $default ? 'Alamat yang dibuka tidak ada. Halaman mungkin sudah dipindahkan atau dihapus, atau ada salah ketik pada alamatnya.'
	: html_entity_decode(strip_tags(isset($message) ? $message : ''), ENT_QUOTES, 'UTF-8');
if ($text === 'File not found') {
	$title = 'Berkas tidak ditemukan';
	$text = 'Berkas yang diminta tidak ada atau sudah dihapus.';
}

if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
	echo '<div class="alert alert-warning m-3" role="alert"><strong>' . $esc($title) . '</strong><br>' . $esc($text) . '</div>';
	return;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo $esc($title . ' - ' . $app) ?></title>
	<link rel="shortcut icon" href="<?php echo $esc($root) ?>assets/images/joss.png" type="image/png">
	<style>
		:root { color-scheme: light dark; --bg: #f3f5f8; --card: #fff; --line: #dde3ea; --text: #1e293b; --muted: #55637a; --main: #1d4ed8; --on-main: #fff; }
		@media (prefers-color-scheme: dark) {
			:root { --bg: #12171e; --card: #1b222c; --line: #303a47; --text: #e6ebf2; --muted: #a3b0c2; --main: #8ab4ff; --on-main: #0d1b36; }
		}
		* { box-sizing: border-box; }
		body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; background: var(--bg); color: var(--text); font: 16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
		main { width: 100%; max-width: 520px; background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 32px; }
		.app { display: flex; align-items: center; gap: 10px; font-weight: 600; margin-bottom: 24px; }
		.app img { height: 32px; width: auto; }
		.code { margin: 0; font-size: 72px; line-height: 1; font-weight: 700; color: var(--main); }
		h1 { margin: 12px 0 8px; font-size: 24px; line-height: 1.3; }
		p { margin: 0; color: var(--muted); }
		.path { margin-top: 16px; padding: 8px 12px; border: 1px solid var(--line); border-radius: 8px; font: 14px/1.5 Consolas, Menlo, monospace; overflow-wrap: anywhere; color: var(--text); }
		.go { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 24px; }
		.go a, .go button { font: inherit; font-weight: 600; padding: 10px 18px; border-radius: 8px; border: 1px solid var(--main); cursor: pointer; text-decoration: none; background: transparent; color: var(--main); }
		.go a { background: var(--main); color: var(--on-main); }
		.go a:focus-visible, .go button:focus-visible { outline: 3px solid var(--main); outline-offset: 3px; }
		[hidden] { display: none !important; }
	</style>
</head>

<body>
	<main>
		<div class="app"><img src="<?php echo $esc($root) ?>assets/images/joss.png" alt=""><span><?php echo $esc($app) ?></span></div>
		<p class="code">404</p>
		<h1><?php echo $esc($title) ?></h1>
		<p><?php echo $esc($text) ?></p>
		<?php $path = (string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH); ?>
		<?php if ($path !== ''): ?>
			<div class="path"><?php echo $esc(substr(rawurldecode($path), 0, 200)) ?></div>
		<?php endif; ?>
		<div class="go">
			<a href="<?php echo $esc($root) ?>">Ke beranda</a>
			<button type="button" id="back" hidden>Kembali</button>
		</div>
	</main>
	<script>
		(function () {
			var b = document.getElementById('back');
			if (window.history.length > 1) {
				b.hidden = false;
				b.onclick = function () { window.history.back(); };
			}
		})();
	</script>
</body>

</html>
