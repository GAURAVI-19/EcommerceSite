<?php

function app_env($name, $default = '')
{
	static $localConfig = null;
	if ($localConfig === null) {
		$localConfig = [];
		$localConfigPath = __DIR__ . '/config.local.php';
		if (is_file($localConfigPath)) {
			$loaded = require $localConfigPath;
			if (is_array($loaded)) {
				$localConfig = $loaded;
			}
		}
	}

	$envValue = getenv($name);
	if ($envValue !== false && $envValue !== '') {
		return $envValue;
	}
	if (isset($_ENV[$name]) && is_scalar($_ENV[$name]) && (string) $_ENV[$name] !== '') {
		return (string) $_ENV[$name];
	}
	if (isset($_SERVER[$name]) && is_scalar($_SERVER[$name]) && (string) $_SERVER[$name] !== '') {
		return (string) $_SERVER[$name];
	}
	if (isset($localConfig[$name]) && is_scalar($localConfig[$name])) {
		return (string) $localConfig[$name];
	}
	return $default;
}
