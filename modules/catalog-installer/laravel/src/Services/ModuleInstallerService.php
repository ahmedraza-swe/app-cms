<?php

namespace SaasyKit\CatalogInstaller\Services;

use App\Models\Module;
use App\Models\ModuleVersion;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ModuleInstallerService
{
    public function installFromStoragePath(string $storedPath, string $diskName = 'local'): array
    {
        $disk = Storage::disk($diskName);

        if (! $disk->exists($storedPath)) {
            throw new RuntimeException("Stored ZIP not found at path [{$storedPath}] on disk [{$diskName}].");
        }

        $absolutePath = $disk->path($storedPath);

        $zip = new ZipArchive();

        if ($zip->open($absolutePath) !== true) {
            throw new RuntimeException('Could not open ZIP archive.');
        }

        try {
            $moduleJsonPath = $this->findModuleJsonPath($zip);
            $meta = $this->readAndValidateModuleJson($zip, $moduleJsonPath);

            $rootDir = trim(Str::beforeLast($moduleJsonPath, '/'), '/');
            $code = $meta['code'] ?? null;

            if (! $code || ! is_string($code)) {
                throw new RuntimeException('module.json must contain a non-empty "code" field.');
            }

            $code = Str::slug($code, '-');

            $this->extractModuleToFilesystem($zip, $rootDir, $code);

            $iconUrl = $this->copyModuleIcon($zip, $rootDir, $code, $meta);

            [$module, $version] = $this->upsertModuleRecords($meta, $iconUrl);

            return [
                'success' => true,
                'message' => "Module [{$module->code}] version {$version->version} installed successfully.",
                'module'  => $module,
                'version' => $version,
            ];
        } finally {
            $zip->close();
        }
    }

    protected function findModuleJsonPath(ZipArchive $zip): string
    {
        $moduleJsonPath = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'] ?? '';

            if (str_starts_with($name, '/') || str_starts_with($name, '\\') || str_contains($name, '../')) {
                throw new RuntimeException("Invalid path in ZIP: [{$name}].");
            }

            if (str_ends_with($name, 'module.json')) {
                $moduleJsonPath = $name;
                break;
            }
        }

        if (! $moduleJsonPath) {
            throw new RuntimeException('module.json not found in ZIP.');
        }

        return $moduleJsonPath;
    }

    protected function readAndValidateModuleJson(ZipArchive $zip, string $moduleJsonPath): array
    {
        $raw = $zip->getFromName($moduleJsonPath);

        if ($raw === false) {
            throw new RuntimeException("Could not read [{$moduleJsonPath}] from ZIP.");
        }

        $meta = json_decode($raw, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('module.json is not valid JSON: ' . json_last_error_msg());
        }

        $required = ['code', 'name', 'version'];

        foreach ($required as $field) {
            if (! isset($meta[$field]) || $meta[$field] === '' || ! is_string($meta[$field])) {
                throw new RuntimeException("module.json is missing required field [{$field}].");
            }
        }

        if (
            ! isset($meta['server']['laravel']['service_provider']) ||
            ! is_string($meta['server']['laravel']['service_provider']) ||
            $meta['server']['laravel']['service_provider'] === ''
        ) {
            throw new RuntimeException('module.json.server.laravel.service_provider is required.');
        }

        return $meta;
    }

    protected function extractModuleToFilesystem(ZipArchive $zip, string $rootDir, string $code): void
    {
        $modulesPath = base_path('modules');
        $moduleBasePath = $modulesPath . DIRECTORY_SEPARATOR . $code;

        if (! File::exists($modulesPath)) {
            File::makeDirectory($modulesPath, 0755, true);
        }

        if (File::exists($moduleBasePath)) {
            File::deleteDirectory($moduleBasePath);
        }

        File::makeDirectory($moduleBasePath, 0755, true);

        $rootPrefix = rtrim($rootDir, '/') . '/';

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'] ?? '';

            if (! str_starts_with($name, $rootPrefix)) {
                continue;
            }

            $relative = Str::after($name, $rootPrefix);

            if ($relative == '') {
                continue;
            }

            $targetPath = $moduleBasePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            if (str_ends_with($name, '/')) {
                if (! File::exists($targetPath)) {
                    File::makeDirectory($targetPath, 0755, true);
                }

                continue;
            }

            $dir = dirname($targetPath);
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $contents = $zip->getFromName($name);

            if ($contents === false) {
                throw new RuntimeException("Failed to read [{$name}] from ZIP.");
            }

            File::put($targetPath, $contents);
        }
    }

    protected function copyModuleIcon(ZipArchive $zip, string $rootDir, string $code, array $meta): ?string
    {
        $iconRelativePath = $meta['icon'] ?? null;

        if (! $iconRelativePath || ! is_string($iconRelativePath)) {
            return null;
        }

        $zipIconPath = rtrim($rootDir, '/') . '/' . ltrim($iconRelativePath, '/');

        $contents = $zip->getFromName($zipIconPath);

        if ($contents === false) {
            return null;
        }

        $publicDisk = Storage::disk('public');
        $publicPath = "modules/{$code}/icon.png";

        $publicDisk->put($publicPath, $contents);

        return $publicPath;
    }

    protected function upsertModuleRecords(array $meta, ?string $iconUrl): array
    {
        $code = Str::slug($meta['code'], '-');

        $module = Module::firstOrNew(['code' => $code]);

        // $module->vendor       = $meta['vendor'] ?? null;
        $module->name         = $meta['name'] ?? $code;
        $module->description  = $meta['description'] ?? null;
        $module->icon_url     = $iconUrl ?? $module->icon_url;
        $module->homepage_url = $meta['homepage_url'] ?? $module->homepage_url;
        $module->type         = $meta['type'] ?? $module->type ?? 'regular';
        $module->visibility   = $meta['visibility'] ?? $module->visibility ?? 'private';

        $module->save();

        $versionString = $meta['version'] ?? '0.0.1';
        $compat        = $meta['compat'] ?? [];

        $version = ModuleVersion::firstOrNew([
            'module_id' => $module->id,
            'version'   => $versionString,
        ]);

        $version->laravel_min = is_array($compat) && isset($compat['laravel'])
            ? (string) $compat['laravel']
            : $version->laravel_min;

        $version->app_min = is_array($compat) && isset($compat['app'])
            ? (string) $compat['app']
            : $version->app_min;

        $version->requires = $meta['requires'] ?? $version->requires;
        $version->status   = $version->status ?? 'published';

        $version->save();

        return [$module, $version];
    }
}
