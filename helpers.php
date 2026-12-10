<?php
use ALF\KeyValue;

if (!function_exists('shutdown')) {
    function shutdown() {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            ob_end_clean();
            http_response_code(404);

			if ($error['type'] == E_ERROR) {
				$error['trace'] = array_reverse(debug_backtrace());
			}

            echo view('errors/404')->with(['error' => $error])->render();
            exit;
        }
    }
}

if (!function_exists('exception_to_error')) {
    function exception_to_error($exception) {
        $lasterror = error_get_last();
        $trace = $exception->getTrace();
        array_unshift($trace, $lasterror);

        return [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'message' => $exception->getMessage(),
            'trace' => $trace,
        ];
    }
}

if (!function_exists('env')) {
    function env($key, $value = null)
    {
        if ($value === null) {
            return KeyValue::get('env', $key);
        }
        if (is_array($value)) {
            KeyValue::setArray('env', $value);
            $debug = in_array(strtolower((string) (KeyValue::get('env', 'DEBUG') ?? '')), ['1', 'true', 'yes', 'on'], true);
            ini_set('display_errors', $debug ? '1' : '0');
            ini_set('display_startup_errors', $debug ? '1' : '0');
        } else {
            KeyValue::set('env', $key, $value);
        }
    }
}

if (!function_exists('lang')) {
    function lang($key, $defaultValue = null)
    {
        if (KeyValue::has('lang', $key)) {
            return KeyValue::get('lang', $key);
        }

        return $defaultValue;
    }
}

if (!function_exists('view')) {
	function view(string $file)
	{
		$view = (new \ALF\View)->load($file);
		return $view;
	}
}

if (!function_exists('array_flatten')) {
    function array_flatten($array, $prefix = '')
    {
        $result = array();

        foreach ($array as $key => $value) {
            $new_key = $prefix . (empty($prefix) ? '' : '.') . $key;

            if (is_array($value)) {
                $result = array_merge($result, array_flatten($value, $new_key));
            } else {
                $result[$new_key] = $value;
            }
        }

        return $result;
    }
}

if (!function_exists('debug')) {
	function debug($value, $stop = true)
	{
		echo '<pre>';
		var_export($value);
		echo '</pre>';
		if ($stop) {
			exit;
		}
	}
}

if (!function_exists('dump')) {
    function dump($value, $stop = false)
    {
        debug($value, $stop);
    }
}

if (!function_exists('dd')) {
    function dd($value)
    {
        debug($value, true);
    }
}

if (!function_exists('redirect')) {
	function redirect($url = null, $data = []) {
		return new \ALF\Redirect($url, $data);
	}
}

if (!function_exists('_flash_get')) {
	function _flash_get($key, $default = null) {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}

		static $loaded = false;
		if (!$loaded) {
			$loaded = true;
			if (!empty($_SESSION['__flash'])) {
				foreach ($_SESSION['__flash'] as $k => $v) {
					KeyValue::set('flash', $k, $v);
				}
				unset($_SESSION['__flash']);
			}
		}

		return KeyValue::get('flash', $key) ?? $default;
	}
}

if (!function_exists('old')) {
	function old($key, $default = null) {
		return _flash_get($key, $default);
	}
}

if (!function_exists('messages')) {
	function messages($key = null, $default = null) {
		return _flash_get($key, $default);
	}
}

if (!function_exists('errors')) {
	function errors($field = null) {
		$errors = _flash_get('errors', []);
		if ($field === null) {
			return $errors;
		}
		return $errors[$field][0] ?? null;
	}
}

if (!function_exists('vite')) {
	function vite(string $entry): string
	{
		$production = env('PRODUCTION');

		$base = $production
			? $_SERVER['DOCUMENT_ROOT']  . '/public/build'
			: $_SERVER['DOCUMENT_ROOT'] . '/public/vite';

		$manifest = json_decode(
			file_get_contents($base . '/.vite/manifest.json'),
			true
		);

		$parts = explode('.', $entry);
		$parts = array_reverse($parts);
		if ($parts[0] === 'js') {
			return '<script src="' . ($production ? '/build/' : 'http://localhost:5173/') . $manifest[$entry]['file'] . ($production ? '' : '?v=' . time()) . '"></script>';
		}
		return '<link href="' . ($production ? '/build/' : 'http://localhost:5173/') . $manifest[$entry]['file'] . ($production ? '' : '?v=' . time()) . '" rel="stylesheet">';
	}
}

if (!function_exists('plural')) {
	function plural(string $word): string {
		static $inflector = null;
		if ($inflector === null) {
			$inflector = \Doctrine\Inflector\InflectorFactory::create()->build();
		}
		return $inflector->pluralize($word);
	}
}

if (!function_exists('singular')) {
	function singular(string $word): string {
		static $inflector = null;
		if ($inflector === null) {
			$inflector = \Doctrine\Inflector\InflectorFactory::create()->build();
		}
		return $inflector->singularize($word);
	}
}

if (!function_exists('csrf_token')) {
	function csrf_token(): string {
		if (session_status() !== PHP_SESSION_ACTIVE) {
			session_start();
		}
		if (empty($_SESSION['_csrf'])) {
			$_SESSION['_csrf'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['_csrf'];
	}
}

if (!function_exists('csrf_field')) {
	function csrf_field(): string {
		return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
	}
}

if (!function_exists('auth')) {
	function auth(): \ALF\Auth {
		static $auth = null;
		return $auth ??= new \ALF\Auth;
	}
}

if (!function_exists('download')) {
	/**
	 * Stream a file from public/storage as a download.
	 * @param string $path  bijv. 'storage/uploads/x.pdf' of 'uploads/x.pdf'
	 */
	function download(string $path, ?string $filename = null): void {
		$root = $_SERVER['DOCUMENT_ROOT'] ?? getcwd();
		$storageRoot = realpath($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'storage');

		$relative = preg_replace('#^storage/#', '', ltrim($path, '/'));
		$full = realpath($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . $relative);

		if ($storageRoot === false || $full === false || !str_starts_with($full, $storageRoot) || !is_file($full)) {
			http_response_code(404);
			echo 'File not found';
			exit;
		}

		$filename = $filename ?? basename($full);
		$mime = mime_content_type($full) ?: 'application/octet-stream';

		header('Content-Type: ' . $mime);
		header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
		header('Content-Length: ' . filesize($full));
		header('X-Content-Type-Options: nosniff');
		readfile($full);
		exit;
	}
}

if (!function_exists('upload')) {
	/**
	 * @return \ALF\Upload|\ALF\Upload[]|null
	 */
	function upload(string $field) {
		if (empty($_FILES[$field])) {
			return null;
		}

		$file = $_FILES[$field];

		// multiple files: name/tmp_name/... zijn arrays
		if (is_array($file['name'] ?? null)) {
			$uploads = [];
			foreach ($file['name'] as $i => $name) {
				if ($name === '' && ($file['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
					continue;
				}
				$uploads[] = new \ALF\Upload([
					'name' => $name,
					'type' => $file['type'][$i] ?? '',
					'tmp_name' => $file['tmp_name'][$i] ?? '',
					'error' => $file['error'][$i] ?? UPLOAD_ERR_NO_FILE,
					'size' => $file['size'][$i] ?? 0,
				]);
			}
			return $uploads === [] ? null : $uploads;
		}

		if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE && ($file['name'] ?? '') === '') {
			return null;
		}

		return new \ALF\Upload($file);
	}
}
