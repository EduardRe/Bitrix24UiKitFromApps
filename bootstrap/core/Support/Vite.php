<?php

declare(strict_types=1);

namespace Bootstrap\Core\Support;

final class Vite
{
    private const MANIFEST_FILE_NAME = 'manifest.json';
    private const HOT_FILE = 'hot';
    private const PROPS_KEY = 'vite_vue_js_props';

    private static array $props = [];

    public static function asset(array $assets, array $props = []): void
    {
        if (!Env::load()) {
            self::showError('File .env not found');
            return;
        }

        self::setProps($props);
        self::includeAssets($assets);
    }

    public static function setProps(array $props): void
    {
        self::$props = array_merge(self::$props, $props);
    }

    public static function showError(string $error): void
    {
        echo "<h1>{$error}</h1>";
    }

    private static function includeAssets(array $assets): void
    {
        self::addPageProps();

        if (self::isRunningHot()) {
            $hotUrl = self::getHotUrl();
            self::tagScript("{$hotUrl}/@vite/client");

            foreach ($assets as $asset) {
                $asset = ltrim((string) $asset, '/');
                self::tagScript("{$hotUrl}/{$asset}");
            }
            return;
        }

        if (!self::manifestExists()) {
            self::showError('Manifest file not found! Please run<br>"npm install"<br>"npm run build"');
            return;
        }

        self::includeAssetsManifest($assets);
    }

    private static function includeAssetsManifest(array $assets): void
    {
        $manifestRaw = file_get_contents(self::manifestPath());
        $manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
        if (!is_array($manifest)) {
            self::showError('Vite manifest is invalid.');
            return;
        }

        foreach ($assets as $asset) {
            $chunk = self::manifestChunk($manifest, (string) $asset);
            if (!isset($chunk['file']) || !is_string($chunk['file'])) {
                continue;
            }

            self::tagScript(self::assetPath($chunk['file']));

            foreach ($chunk['css'] ?? [] as $css) {
                if (is_string($css)) {
                    self::tagCss(self::assetPath($css));
                }
            }
        }
    }

    private static function addPageProps(): void
    {
        $props = json_encode(self::$props, JSON_UNESCAPED_UNICODE);
        if ($props === false) {
            $props = '{}';
        }

        $key = self::PROPS_KEY;
        echo "<script class=\"{$key}\">window.{$key} = {$props};</script>";
    }

    private static function manifestChunk(array $manifest, string $asset): array
    {
        if (!array_key_exists($asset, $manifest) || !is_array($manifest[$asset])) {
            self::showError("Unable to locate file in Vite manifest: {$asset}.");
            return [];
        }

        return $manifest[$asset];
    }

    private static function assetPath(string $asset): string
    {
        $publicDir = trim((string) getenv('PUBLIC_DIRECTORY'), '/');
        $buildDir = trim((string) getenv('BUILD_DIRECTORY'), '/');

        $docRoot = rtrim(str_replace('\\', '/', (string) ($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
        $appRoot = rtrim(str_replace('\\', '/', self::rootPath()), '/');

        $base = '';
        if ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) {
            $base = '/' . trim(substr($appRoot, strlen($docRoot)), '/');
            if ($base === '/') {
                $base = '';
            }
        }

        return $base . '/' . $publicDir . '/' . $buildDir . '/' . ltrim($asset, '/');
    }

    private static function isRunningHot(): bool
    {
        return is_file(self::publicPath() . '/' . self::HOT_FILE);
    }

    private static function getHotUrl(): string
    {
        $hotPath = self::publicPath() . '/' . self::HOT_FILE;
        $hotUrl = is_file($hotPath) ? trim((string) file_get_contents($hotPath)) : '';

        if ($hotUrl !== '') {
            return rtrim($hotUrl, '/');
        }

        $url = (string) getenv('APP_URL');
        $port = (string) getenv('PORT');

        return rtrim("{$url}:{$port}", '/');
    }

    private static function manifestExists(): bool
    {
        return is_file(self::manifestPath());
    }

    private static function manifestPath(): string
    {
        $publicDir = trim((string) getenv('PUBLIC_DIRECTORY'), '/');
        $buildDir = trim((string) getenv('BUILD_DIRECTORY'), '/');

        return self::rootPath() . '/' . $publicDir . '/' . $buildDir . '/' . self::MANIFEST_FILE_NAME;
    }

    private static function publicPath(): string
    {
        $publicDir = trim((string) getenv('PUBLIC_DIRECTORY'), '/');
        return self::rootPath() . '/' . $publicDir;
    }

    private static function rootPath(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function tagScript(string $path): void
    {
        echo "<script type=\"module\" src=\"{$path}\"></script>";
    }

    private static function tagCss(string $path): void
    {
        echo "<link rel=\"stylesheet\" href=\"{$path}\" />";
    }
}
