<?php declare(strict_types=1);

namespace Masmerise\Matchmaking\Packages;

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Collection;

final class DevPackageManifest extends PackageManifest
{
    /** Interfaces choose their own providers, so only dev packages may be discovered, whoever builds the manifest. */
    public static function bind(Application $app): void
    {
        $app->singleton(PackageManifest::class, static fn () => new self(new Filesystem(), $app->basePath(), $app->getCachedPackagesPath()));
    }

    protected function packagesToIgnore(): array
    {
        if (! $this->files->exists($path = "{$this->vendorPath}/composer/installed.json")) {
            return parent::packagesToIgnore();
        }

        $installed = json_decode($this->files->get($path), true);
        $versions = InstalledVersions::getAllRawData()[0]['versions'];
        $isDevRequirement = static fn (string $name) => $versions[$name]['dev_requirement'] ?? false;

        return Collection::make($installed['packages'] ?? $installed)
            ->filter(static fn (array $package) => $package['extra']['laravel'] ?? false)
            ->map(static fn (array $package) => $package['name'])
            ->reject($isDevRequirement)
            ->values()
            ->concat(parent::packagesToIgnore())
            ->all();
    }
}
