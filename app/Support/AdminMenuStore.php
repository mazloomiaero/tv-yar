<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Persists admin sidebar tree (order + nesting + labels + custom links) outside the 41-table schema.
 */
final class AdminMenuStore
{
    public const PATH = 'admin_menu.json';

    /**
     * @return list<array{key: string, label: string|null, url: string|null, children: list<array{key: string, label: string|null, url: string|null, children: list}>}>
     */
    public function tree(): array
    {
        return $this->normalizeTree($this->readStored()['tree']);
    }

    /**
     * @param  list<mixed>  $tree
     */
    public function save(array $tree): void
    {
        $normalized = $this->normalizeTree($tree);
        Storage::disk('local')->put(
            self::PATH,
            Crypt::encryptString(json_encode(['tree' => $normalized], JSON_THROW_ON_ERROR)),
        );
    }

    /**
     * @return list<array{key: string, label: string, href: string|null, active: bool, children: list}>
     */
    public function navigation(): array
    {
        $catalog = AdminMenuCatalog::keyed();
        $nodes = $this->mapNodes($this->tree(), $catalog);

        $nodes = array_values(array_filter(
            $nodes,
            static fn (?array $node): bool => $node !== null && $node['key'] !== AdminMenuCatalog::CUSTOMIZE_KEY,
        ));

        // New catalog destinations (e.g. service reports) appear even if a saved custom menu predates them.
        $present = [];
        foreach ($nodes as $node) {
            $present[$node['key']] = true;
            foreach ($node['children'] as $child) {
                $present[$child['key']] = true;
            }
        }

        foreach (AdminMenuCatalog::items() as $item) {
            if ($item['key'] === AdminMenuCatalog::CUSTOMIZE_KEY || isset($present[$item['key']])) {
                continue;
            }
            $extra = $this->resolveCatalogNode($item['key'], null, [], $catalog);
            if ($extra !== null) {
                $nodes[] = $extra;
            }
        }

        $customize = $this->resolveCatalogNode(AdminMenuCatalog::CUSTOMIZE_KEY, null, [], $catalog);
        if ($customize !== null) {
            $nodes[] = $customize;
        }

        return $nodes;
    }

    /**
     * Catalog items not currently present in the saved tree.
     *
     * @return list<array{key: string, label: string, route: string, active: string}>
     */
    public function availableItems(): array
    {
        $used = [];
        $this->collectKeys($this->tree(), $used);

        $available = [];
        foreach (AdminMenuCatalog::items() as $item) {
            if ($item['key'] === AdminMenuCatalog::CUSTOMIZE_KEY) {
                continue;
            }
            if (! isset($used[$item['key']])) {
                $available[] = $item;
            }
        }

        return $available;
    }

    /**
     * @param  list<array{key: string, label: string|null, url: string|null, children: list}>  $tree
     * @param  array<string, array{key: string, label: string, route: string, active: string}>  $catalog
     * @return list<array{key: string, label: string, href: string|null, active: bool, children: list}>
     */
    private function mapNodes(array $tree, array $catalog): array
    {
        $out = [];
        foreach ($tree as $node) {
            $mapped = AdminMenuCatalog::isCustomKey($node['key'])
                ? $this->resolveCustomNode($node['key'], $node['label'], $node['url'] ?? null, $node['children'], $catalog)
                : $this->resolveCatalogNode($node['key'], $node['label'], $node['children'], $catalog);

            if ($mapped !== null) {
                $out[] = $mapped;
            }
        }

        return $out;
    }

    /**
     * @param  list<array{key: string, label: string|null, url: string|null, children: list}>  $children
     * @param  array<string, array{key: string, label: string, route: string, active: string}>  $catalog
     * @return array{key: string, label: string, href: string|null, active: bool, children: list}|null
     */
    private function resolveCatalogNode(string $key, ?string $label, array $children, array $catalog): ?array
    {
        if ($key === '' || ! isset($catalog[$key])) {
            return null;
        }

        $item = $catalog[$key];
        $childNodes = $this->mapNodes($children, $catalog);
        $href = Route::has($item['route']) ? route($item['route']) : null;
        $selfActive = request()->routeIs($item['active']);
        $childActive = collect($childNodes)->contains(fn (array $child): bool => $child['active']);

        return [
            'key' => $key,
            'label' => filled($label) ? (string) $label : $item['label'],
            'href' => $href,
            'active' => $selfActive || $childActive,
            'children' => $childNodes,
        ];
    }

    /**
     * @param  list<array{key: string, label: string|null, url: string|null, children: list}>  $children
     * @param  array<string, array{key: string, label: string, route: string, active: string}>  $catalog
     * @return array{key: string, label: string, href: string|null, active: bool, children: list}|null
     */
    private function resolveCustomNode(string $key, ?string $label, ?string $url, array $children, array $catalog): ?array
    {
        if (! AdminMenuCatalog::isValidCustomKey($key) || ! filled($label)) {
            return null;
        }

        $childNodes = $this->mapNodes($children, $catalog);
        $href = $this->sanitizeUrl($url);
        $selfActive = $href !== null && $this->urlIsActive($href);
        $childActive = collect($childNodes)->contains(fn (array $child): bool => $child['active']);

        if ($href === null && $childNodes === []) {
            return null;
        }

        return [
            'key' => $key,
            'label' => (string) $label,
            'href' => $href,
            'active' => $selfActive || $childActive,
            'children' => $childNodes,
        ];
    }

    private function urlIsActive(string $href): bool
    {
        $path = parse_url($href, PHP_URL_PATH);
        if (! is_string($path) || $path === '') {
            return false;
        }

        $current = '/'.ltrim(request()->path(), '/');

        return $current === $path || Str::startsWith($current, rtrim($path, '/').'/');
    }

    /**
     * @param  list<array{key: string, label: string|null, url: string|null, children: list}>  $tree
     * @param  array<string, bool>  $used
     */
    private function collectKeys(array $tree, array &$used): void
    {
        foreach ($tree as $node) {
            $used[$node['key']] = true;
            $this->collectKeys($node['children'], $used);
        }
    }

    /**
     * @return array{tree: list<array{key: string, label: string|null, url: string|null, children: list}>}
     */
    private function readStored(): array
    {
        $default = ['tree' => $this->defaultTree()];

        if (! Storage::disk('local')->exists(self::PATH)) {
            return $default;
        }

        try {
            $decoded = json_decode(Crypt::decryptString(Storage::disk('local')->get(self::PATH)), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            return $default;
        }

        if (! is_array($decoded) || ! isset($decoded['tree']) || ! is_array($decoded['tree'])) {
            return $default;
        }

        return ['tree' => $this->normalizeTree($decoded['tree'])];
    }

    /**
     * @return list<array{key: string, label: string|null, url: string|null, children: list}>
     */
    private function defaultTree(): array
    {
        $tree = [];
        foreach (AdminMenuCatalog::items() as $item) {
            if ($item['key'] === AdminMenuCatalog::CUSTOMIZE_KEY) {
                continue;
            }
            $tree[] = ['key' => $item['key'], 'label' => null, 'url' => null, 'children' => []];
        }

        return $tree;
    }

    /**
     * @param  list<mixed>  $tree
     * @param  array<string, bool>  $seen
     * @return list<array{key: string, label: string|null, url: string|null, children: list<array{key: string, label: string|null, url: string|null, children: list}>}>
     */
    private function normalizeTree(array $tree, int $depth = 0, array &$seen = []): array
    {
        $allowed = array_flip(AdminMenuCatalog::keys());
        $out = [];

        foreach ($tree as $node) {
            if (! is_array($node)) {
                continue;
            }

            $key = (string) ($node['key'] ?? '');
            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            if ($key === AdminMenuCatalog::CUSTOMIZE_KEY) {
                continue;
            }

            $label = $node['label'] ?? null;
            $label = is_string($label) && trim($label) !== '' ? trim(mb_substr($label, 0, 80)) : null;
            $url = $this->sanitizeUrl($node['url'] ?? null);

            $children = [];
            if ($depth < 1 && isset($node['children']) && is_array($node['children'])) {
                $children = $this->normalizeTree($node['children'], $depth + 1, $seen);
            }

            if (AdminMenuCatalog::isCustomKey($key)) {
                if (! AdminMenuCatalog::isValidCustomKey($key) || $label === null) {
                    continue;
                }
                if ($url === null && $children === []) {
                    continue;
                }
                $seen[$key] = true;
                $out[] = [
                    'key' => $key,
                    'label' => $label,
                    'url' => $url,
                    'children' => $children,
                ];

                continue;
            }

            if (! isset($allowed[$key])) {
                continue;
            }

            $seen[$key] = true;
            $out[] = [
                'key' => $key,
                'label' => $label,
                'url' => null,
                'children' => $children,
            ];
        }

        return $out;
    }

    private function sanitizeUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '' || strlen($url) > 500) {
            return null;
        }

        if (preg_match('/^(javascript|data|vbscript):/i', $url) === 1) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $appUrl = (string) config('app.url');
        $appHost = parse_url($appUrl, PHP_URL_HOST);
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        if (! is_string($appHost) || strcasecmp($parts['host'], $appHost) !== 0) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if (isset($parts['query']) && $parts['query'] !== '') {
            $path .= '?'.$parts['query'];
        }

        return $path;
    }
}
