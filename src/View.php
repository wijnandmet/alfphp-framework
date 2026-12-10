<?php
namespace ALF;

use \ALF\Traits\InstanceObject;
use \Twig\Environment;
use \Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class View {
    use InstanceObject;

    private Environment $_twig;
	private array $_vars = [];
	private string $_file;

    public function load(string $path) {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $localPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $_SERVER['DOCUMENT_ROOT'] . '/app/views/');
        $packagePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, __DIR__ . '/views/');
        $dir = $localPath;
        if (!file_exists($localPath . ltrim($path, '/') . '.twig') && file_exists($packagePath . ltrim($path, '/') . '.twig')) {
            $dir = $packagePath;
        }
		$this->_twig = self::createTwig($dir);
        $this->_file = $path;
		if (strpos($path, '.twig') === false) {
			$this->_file .= '.twig';
		}
        return $this;
    }

    public function with($array) {
        $this->_vars = [...$array, ...$this->_vars];
        return $this;
    }

    public function render() : string {
		$flatErrors = [];
		foreach ((array) errors() as $messages) {
			foreach ((array) $messages as $message) {
				$flatErrors[] = $message;
			}
		}
		return $this->_twig->render($this->_file, $this->_vars + ['errors' => $flatErrors]);
    }

    public static function cachePath(): string {
        $root = PHP_SAPI === 'cli' ? getcwd() : $_SERVER['DOCUMENT_ROOT'];
        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'twig';
    }

    public static function clearCache(): int {
        $dir = self::cachePath();
        if (!is_dir($dir)) {
            return 0;
        }
        $count = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
                $count++;
            }
        }
        return $count;
    }

    public static function warm(): int {
        if (!self::production()) {
            echo 'View cache is only active when PRODUCTION=true.' . PHP_EOL;
            return 0;
        }

        $count = 0;
        foreach (self::viewDirectories() as $dir) {
            $twig = self::createTwig($dir);
            foreach (self::twigFiles($dir) as $file) {
                $name = str_replace('\\', '/', substr($file, strlen($dir)));
                try {
                    $twig->load($name);
                    $count++;
                } catch (\Throwable $e) {
                    echo 'Skipped ' . $name . ': ' . $e->getMessage() . PHP_EOL;
                }
            }
        }
        return $count;
    }

    private static function production(): bool {
        return (bool) env('PRODUCTION');
    }

    private static function viewDirectories(): array {
        $root = PHP_SAPI === 'cli' ? getcwd() : $_SERVER['DOCUMENT_ROOT'];
        return [
            rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR,
            __DIR__ . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR,
        ];
    }

    private static function twigFiles(string $dir): array {
        if (!is_dir($dir)) {
            return [];
        }
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'twig') {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }

    private static function createTwig(string $dir): Environment {
        $loader = new FilesystemLoader($dir);
        $production = self::production();

        $options = [
            'cache' => false,
            'auto_reload' => true,
            'debug' => true,
        ];

        if ($production) {
            $cacheDir = self::cachePath();
            if (!is_dir($cacheDir)) {
                mkdir($cacheDir, 0775, true);
            }
            $options['cache'] = $cacheDir;
            $options['auto_reload'] = false;
            $options['debug'] = false;
        }

        $twig = new Environment($loader, $options);
        self::addFrameworkMethods($twig);
        return $twig;
    }

	private static function addFrameworkMethods(Environment $twig) {
		$methods = ['lang', 'env', 'dump', 'vite', 'errors', 'old', 'messages', 'csrf_token', 'csrf_field'];
		foreach ($methods AS $methodname) {
			$twig->addFunction(new TwigFunction($methodname, function (...$params) use ($methodname) {
				return call_user_func_array($methodname, $params);
			}));
		};
	}
}