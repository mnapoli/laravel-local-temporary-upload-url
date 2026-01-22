<?php declare(strict_types=1);

namespace LocalTemporaryUpload;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter as FlysystemLocalAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use LocalTemporaryUpload\Http\Controllers\LocalUploadController;

/**
 * Adds support for temporaryUploadUrl() on local filesystem driver.
 *
 * This allows the same upload flow (presigned URL + direct PUT) to work
 * in local development without requiring S3/MinIO.
 */
class LocalTemporaryUploadServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/local-temporary-upload.php' => config_path('local-temporary-upload.php'),
        ], 'config');

        if (! config('local-temporary-upload.enabled', true)) {
            return;
        }

        $this->extendLocalDrivers();
        $this->registerRoutes();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/local-temporary-upload.php',
            'local-temporary-upload'
        );
    }

    private function extendLocalDrivers(): void
    {
        $disks = config('local-temporary-upload.disks', ['local']);
        $routeName = config('local-temporary-upload.route_name', 'local-storage.upload');

        foreach ($disks as $diskName) {
            Storage::extend($diskName, static function ($app, $config) use ($diskName, $routeName) {
                $visibility = PortableVisibilityConverter::fromArray(
                    $config['permissions'] ?? [],
                    $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE
                );

                $links = ($config['links'] ?? null) === 'skip'
                    ? FlysystemLocalAdapter::SKIP_LINKS
                    : FlysystemLocalAdapter::DISALLOW_LINKS;

                $adapter = new FlysystemLocalAdapter(
                    $config['root'],
                    $visibility,
                    $config['lock'] ?? LOCK_EX,
                    $links
                );

                $driver = new Filesystem($adapter, [
                    'directory_visibility' => $config['directory_visibility'] ?? $config['visibility'] ?? Visibility::PRIVATE,
                ]);

                return (new LocalUploadableFilesystemAdapter($driver, $adapter, $config, $routeName))
                    ->diskName($diskName)
                    ->shouldServeSignedUrls(
                        $config['serve'] ?? false,
                        fn () => $app['url'],
                    );
            });
        }
    }

    private function registerRoutes(): void
    {
        $routePath = config('local-temporary-upload.route_path', '_local-storage/upload');
        $routeName = config('local-temporary-upload.route_name', 'local-storage.upload');
        $middleware = config('local-temporary-upload.middleware', ['signed']);

        Route::put($routePath, LocalUploadController::class)
            ->name($routeName)
            ->middleware($middleware);
    }
}
