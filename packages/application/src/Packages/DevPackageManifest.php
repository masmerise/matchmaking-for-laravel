<?php declare(strict_types=1);

namespace Masmerise\Matchmaking\Packages;

use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Collection;

final class DevPackageManifest extends PackageManifest
{
    /** Laravel rebuilds a missing manifest on boot (e.g. after optimize:clear), so the framework's own binding must go. */
    public static function bind(Application $app): void
    {
        $app->singleton(PackageManifest::class, static fn () => self::create(new Filesystem(), $app->basePath(), $app->getCachedPackagesPath()));
    }

    public static function create(Filesystem $files, string $basePath, string $manifestPath): self
    {
        return new self($files, $basePath, $manifestPath);
    }

    public function build(): self
    {
        parent::build();

        return $this;
    }

    public function collect(): Collection
    {
        return Collection::make($this->getManifest());
    }

    protected function packagesToIgnore(): array
    {
        // Apps that declined matchmaking:restrict-package-discovery keep full discovery.
        if ($this->files->exists($schema = "{$this->basePath}/composer.json") && ! str_contains($this->files->get($schema), 'package:discover-dev')) {
            return parent::packagesToIgnore();
        }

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
