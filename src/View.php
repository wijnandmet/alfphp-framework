<?php
namespace ALF;

use \ALF\traits\InstanceObject;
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
        $packagePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $_SERVER['DOCUMENT_ROOT'] . '/vendor/wijnandmet/alfphp-framework/src/views/');
        $dir = $localPath;
        if (!file_exists($localPath . ltrim($path, '/') . '.twig') && file_exists($packagePath . ltrim($path, '/') . '.twig')) {
            $dir = $packagePath;
        }
		$loader = new FilesystemLoader($dir);
		$this->_twig = new Environment($loader);
        $this->_file = $path;
		$this->addFrameworkMethods();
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

	private function addFrameworkMethods() {
		$methods = ['lang', 'env', 'dump', 'vite', 'errors', 'old', 'messages', 'csrf_token', 'csrf_field'];
		foreach ($methods AS $methodname) {
			$this->_twig->addFunction(new TwigFunction($methodname, function (...$params) use ($methodname) {
				return call_user_func_array($methodname, $params);
			}));
		};
	}
}