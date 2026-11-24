<?php

use App\Models\UnknownFace;

it('returns a presigned url when image_path points to the configured s3 bucket', function () {
    config([
        'filesystems.disks.s3.key' => 'test-key',
        'filesystems.disks.s3.secret' => 'test-secret',
        'filesystems.disks.s3.region' => 'us-east-1',
        'filesystems.disks.s3.bucket' => 'fasen-dev',
        'filesystems.disks.s3.endpoint' => 'https://minio.test',
        'filesystems.disks.s3.use_path_style_endpoint' => true,
    ]);

    $face = new UnknownFace(['image_path' => 'https://minio.test/fasen-dev/unknown-faces/a.jpg']);

    expect($face->image_url)
        ->toStartWith('https://minio.test/fasen-dev/unknown-faces/a.jpg?')
        ->toContain('X-Amz-Signature=');
});

it('falls back to image_path when s3 is not configured or the url is elsewhere', function () {
    config(['filesystems.disks.s3.key' => null, 'filesystems.disks.s3.bucket' => null]);

    $face = new UnknownFace(['image_path' => 'http://flask.test/storage/unknown-faces/a.jpg']);
    expect($face->image_url)->toBe('http://flask.test/storage/unknown-faces/a.jpg');

    config(['filesystems.disks.s3.key' => 'k', 'filesystems.disks.s3.bucket' => 'fasen-dev']);
    expect($face->image_url)->toBe('http://flask.test/storage/unknown-faces/a.jpg');
});
