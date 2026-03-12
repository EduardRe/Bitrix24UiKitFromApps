<?php


require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/View.php';

use Vite\Env;

class Vite {
    const MANIFEST_FILE_NAME = 'manifest.json';

    const HOT_FILE = 'hot';

    const PROPS_KEY = 'vite_vue_js_props';

    private static array $props = [];

    private static function isRunningHot(): bool
    {
        $public_dir = getenv('PUBLIC_DIRECTORY');
        return file_exists(__DIR__. "/../{$public_dir}/" . self::HOT_FILE);
    }

    public static function asset(array $assets, array $props = []): void
    {
        if (!Env::load()){
            self::showError('File .env not found');
            return;
        }

        self::setProps($props);
        self::includeAssets($assets);
    }

    public static function setProps(array $props): void {
        self::$props = array_merge(self::$props, $props);
    }

    private static function includeAssets(array $assets): void
    {
        self::addPageProps();

        if (self::isRunningHot()){
            $hotUrl = self::getHotUrl();
            self::getTagScript("{$hotUrl}/@vite/client");

            foreach ($assets as $asset){
                $asset = ltrim($asset, '/');
                self::getTagScript("{$hotUrl}/{$asset}");
            }
            return;
        }

        if (!self::isManifestExist()){
            self::showError('Manifest file not found! Please run<br>"npm install"<br>"npm run build"');
            return;
        }

        self::includeAssetsManifest($assets);
    }

    private static function addPageProps(): void{
        $props = json_encode(self::$props, JSON_UNESCAPED_UNICODE);
        $key = self::PROPS_KEY;
        echo <<<PROPS
            <script class="{$key}">
                window.{$key} = {$props};
            </script>
            PROPS;

    }

    private static function includeAssetsManifest(array $assets): void{
        $manifest = json_decode(file_get_contents(self::getManifestFilePath()), true);
        foreach ($assets as $asset){
            $chunk = self::getManifestChunk($manifest, $asset);
            self::getTagScript(self::getAssetsPath($chunk['file']));

            foreach ($chunk['css'] ?? [] as $css){
                self::getTagCss(self::getAssetsPath($css));
            }
        }
    }

    private static function getAssetsPath(string $asset): string {
        $build_dir = getenv('BUILD_DIRECTORY');
        $public_dir = getenv('PUBLIC_DIRECTORY');
        return str_replace($_SERVER['DOCUMENT_ROOT'], '', realpath(__DIR__.'/..'))."/{$public_dir}/{$build_dir}/{$asset}";
    }

    private static function getManifestChunk(array $manifest, string $asset): array{
        if (!array_key_exists($asset, $manifest)) {
            self::showError("Unable to locate file in Vite manifest: {$asset}.");
            return [];
        }

        return $manifest[$asset];
    }

    private static function getTagScript(string $path): void
    {
        echo <<<SCRIPT
            <script type="module" src="{$path}"></script>
            SCRIPT;
    }

    private static function getTagCss(string $path): void
    {
        echo <<<CSS
            <link rel="stylesheet" href="{$path}" />
            CSS;
    }

    private static function getManifestFilePath(): string {
        $build_dir = getenv('BUILD_DIRECTORY');
        $public_dir = getenv('PUBLIC_DIRECTORY');
        return __DIR__. "/../{$public_dir}/{$build_dir}/" . self::MANIFEST_FILE_NAME;
    }

    private static function getHotUrl(): string
    {
        $public_dir = getenv('PUBLIC_DIRECTORY');
        $hotPath = __DIR__. "/../{$public_dir}/" . self::HOT_FILE;
        $hotUrl = is_file($hotPath) ? trim((string) file_get_contents($hotPath)) : '';

        if ($hotUrl !== '') {
            return rtrim($hotUrl, '/');
        }

        $url = (string) getenv('APP_URL');
        $port = (string) getenv('PORT');
        return rtrim("{$url}:{$port}", '/');
    }

    private static function isManifestExist(): bool{
        return file_exists(self::getManifestFilePath());
    }

    public static function showError(string $error): void {
        echo <<<HTML
            <h1>{$error}</h1>
            HTML;

    }

}
