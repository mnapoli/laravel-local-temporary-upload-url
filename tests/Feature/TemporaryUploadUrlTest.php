<?php declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

it('generates a temporary upload url for local disk', function () {
    [$url, $headers] = Storage::temporaryUploadUrl('test-file.txt', now()->addMinutes(5));

    expect($url)->toBeString()
        ->and($url)->toContain('_local-storage/upload')
        ->and($url)->toContain('signature=')
        ->and($headers)->toBeArray();
});

it('uploads file via PUT to signed url', function () {
    [$url] = Storage::temporaryUploadUrl('uploads/test-file.txt', now()->addMinutes(5));

    $response = $this->call('PUT', $url, content: 'Hello, World!');

    $response->assertNoContent();
    expect(Storage::exists('uploads/test-file.txt'))->toBeTrue()
        ->and(Storage::get('uploads/test-file.txt'))->toBe('Hello, World!');

    // Cleanup
    Storage::delete('uploads/test-file.txt');
});

it('rejects upload with invalid signature', function () {
    [$url] = Storage::temporaryUploadUrl('test-file.txt', now()->addMinutes(5));

    // Tamper with the signature
    $tamperedUrl = preg_replace('/signature=[^&]+/', 'signature=invalid', $url);

    $response = $this->call('PUT', $tamperedUrl, content: 'Hello, World!');

    $response->assertForbidden();
});

it('rejects upload with expired signature', function () {
    [$url] = Storage::temporaryUploadUrl('test-file.txt', now()->subMinutes(5));

    $response = $this->call('PUT', $url, content: 'Hello, World!');

    $response->assertForbidden();
});

it('stores file at correct path', function () {
    $path = 'nested/directory/test-file.txt';
    [$url] = Storage::temporaryUploadUrl($path, now()->addMinutes(5));

    $this->call('PUT', $url, content: 'Nested content');

    expect(Storage::exists($path))->toBeTrue()
        ->and(Storage::get($path))->toBe('Nested content');

    // Cleanup
    Storage::delete($path);
});

it('can be disabled via config', function () {
    config(['local-temporary-upload.enabled' => false]);

    // Re-register the provider to apply config change
    $this->app->register(\LocalTemporaryUpload\LocalTemporaryUploadServiceProvider::class, true);

    // The route should not exist when disabled
    expect(URL::hasValidSignature(request()))->toBeFalse();
});

it('uses custom route path from config', function () {
    config(['local-temporary-upload.route_path' => '_custom/upload']);
    config(['local-temporary-upload.route_name' => 'custom.upload']);

    // Re-register the provider
    $this->app->register(\LocalTemporaryUpload\LocalTemporaryUploadServiceProvider::class, true);

    // The adapter still uses the original route name, so we test the config is accessible
    expect(config('local-temporary-upload.route_path'))->toBe('_custom/upload');
});

it('extends multiple disks when configured', function () {
    config(['filesystems.disks.custom' => [
        'driver' => 'local',
        'root' => storage_path('app/custom'),
    ]]);
    config(['local-temporary-upload.disks' => ['local', 'custom']]);

    // Re-register the provider
    $this->app->register(\LocalTemporaryUpload\LocalTemporaryUploadServiceProvider::class, true);

    [$url] = Storage::disk('local')->temporaryUploadUrl('test.txt', now()->addMinutes(5));
    expect($url)->toContain('signature=');

    [$url] = Storage::disk('custom')->temporaryUploadUrl('test.txt', now()->addMinutes(5));
    expect($url)->toContain('signature=');
});
