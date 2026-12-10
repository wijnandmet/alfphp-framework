<?php
namespace ALF\database;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class Paginator implements \IteratorAggregate, \Countable, \ArrayAccess {

    public array $items;
    public int $total;
    public int $perPage;
    public int $currentPage;
    public int $lastPage;

    public function __construct(array $items, int $total, int $perPage, int $currentPage, int $lastPage) {
        $this->items = $items;
        $this->total = $total;
        $this->perPage = $perPage;
        $this->currentPage = $currentPage;
        $this->lastPage = $lastPage;
    }

    public function getIterator(): \ArrayIterator {
        return new \ArrayIterator($this->items);
    }

    public function count(): int {
        return count($this->items);
    }

    public function offsetExists(mixed $offset): bool {
        return isset($this->items[$offset]);
    }

    public function offsetGet(mixed $offset): mixed {
        return $this->items[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void {
        $this->items[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void {
        unset($this->items[$offset]);
    }

    public function hasPages(): bool {
        return $this->lastPage > 1;
    }

    public function hasMore(): bool {
        return $this->currentPage < $this->lastPage;
    }

    public function total(): string {
        $from = $this->items === [] ? 0 : ($this->currentPage - 1) * $this->perPage + 1;
        $to = min($this->currentPage * $this->perPage, $this->total);
        $text = lang('pagination.showing', 'Showing :from-:to of :total results');
        return str_replace(
            [':total', ':from', ':to'],
            [$this->total, $from, $to],
            $text
        );
    }

    public function url(int $page): string {
        parse_str($_SERVER['QUERY_STRING'] ?? '', $params);
        $params['page'] = $page;
        $base = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        return $base . '?' . http_build_query($params);
    }

    public function links(): string {
        static $twig = null;
        if ($twig === null) {
            $root = $_SERVER['DOCUMENT_ROOT'] ?? getcwd();
            $loader = new FilesystemLoader([
                $root . '/app/views',
                dirname(__DIR__) . '/views',
            ]);
            $twig = new Environment($loader);
            $twig->addFunction(new \Twig\TwigFunction('lang', function ($key, $default = '') {
                return lang($key, $default);
            }));
        }
        return $twig->render('pagination.twig', [
            'paginator' => $this,
            'pages' => $this->pageItems(),
        ]);
    }

    private function pageItems(): array {
        $pages = [];
        $nums = [1];
        for ($i = max(2, $this->currentPage - 1); $i <= min($this->lastPage - 1, $this->currentPage + 1); $i++) {
            $nums[] = $i;
        }
        if ($this->lastPage > 1) {
            $nums[] = $this->lastPage;
        }
        $nums = array_values(array_unique($nums));
        sort($nums);

        $prev = 0;
        foreach ($nums as $n) {
            if ($prev && $n - $prev > 1) {
                $pages[] = ['dots' => true];
            }
            $pages[] = [
                'dots' => false,
                'page' => $n,
                'url' => $this->url($n),
                'active' => $n === $this->currentPage,
            ];
            $prev = $n;
        }
        return $pages;
    }
}
