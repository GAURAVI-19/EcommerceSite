<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

if (empty($_SESSION['csrf_token'])) {
	$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_token()
{
	return $_SESSION['csrf_token'];
}

function csrf_field()
{
	return '<input type="hidden" name="csrf_token" value="' . escape_html(csrf_token()) . '">';
}

function csrf_is_valid()
{
	$submitted = $_POST['csrf_token'] ?? '';
	return is_string($submitted) && hash_equals($_SESSION['csrf_token'] ?? '', $submitted);
}

function require_csrf_for_post()
{
	if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !csrf_is_valid()) {
		http_response_code(403);
		exit('Invalid request token. Refresh the page and try again.');
	}
}

function json_response($payload, $status = 200)
{
	http_response_code($status);
	header('Content-Type: application/json; charset=utf-8');
	echo json_encode($payload);
	exit;
}

function store_uploaded_image(array $file, $directory)
{
	if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
		return null;
	}
	if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
		return false;
	}
	$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
	$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
	if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
		return false;
	}
	$filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
	if (!is_dir($directory) || !is_writable($directory) || !move_uploaded_file($file['tmp_name'], rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename)) {
		return false;
	}
	return $filename;
}

function escape_html($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize_rich_html($html)
{
	$allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a'];
	$dom = new DOMDocument('1.0', 'UTF-8');
	$previous = libxml_use_internal_errors(true);
	$dom->loadHTML('<?xml encoding="utf-8" ?><div id="rich-content">' . (string) $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
	libxml_clear_errors();
	libxml_use_internal_errors($previous);
	$xpath = new DOMXPath($dom);
	$container = $xpath->query('//*[@id="rich-content"]')->item(0);
	if (!$container) {
		return '';
	}
	$clean = function ($parent) use (&$clean, $allowedTags) {
		foreach (iterator_to_array($parent->childNodes) as $node) {
			if ($node instanceof DOMText) {
				continue;
			}
			if (!$node instanceof DOMElement) {
				$parent->removeChild($node);
				continue;
			}
			$tag = strtolower($node->tagName);
			if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
				$parent->removeChild($node);
				continue;
			}
			if (!in_array($tag, $allowedTags, true)) {
				while ($node->firstChild) {
					$parent->insertBefore($node->firstChild, $node);
				}
				$parent->removeChild($node);
				continue;
			}
			foreach (iterator_to_array($node->attributes) as $attribute) {
				if ($tag !== 'a' || strtolower($attribute->name) !== 'href') {
					$node->removeAttribute($attribute->name);
					continue;
				}
				$scheme = strtolower((string) parse_url(trim($attribute->value), PHP_URL_SCHEME));
				if ($scheme !== '' && !in_array($scheme, ['http', 'https', 'mailto'], true)) {
					$node->removeAttribute($attribute->name);
				}
			}
			$clean($node);
		}
	};
	$clean($container);
	$result = '';
	foreach ($container->childNodes as $child) {
		$result .= $dom->saveHTML($child);
	}
	return $result;
}
