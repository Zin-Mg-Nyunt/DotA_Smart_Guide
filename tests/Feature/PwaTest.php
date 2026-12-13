<?php

test('the manifest points at icons of the declared sizes', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['display'])->toBe('standalone')
        ->and(array_column($manifest['icons'], 'sizes'))->toContain('192x192', '512x512');

    foreach ($manifest['icons'] as $icon) {
        $size = getimagesize(public_path($icon['src']));

        expect("{$size[0]}x{$size[1]}")->toBe($icon['sizes']);
    }
});

test('pages link the manifest and the worker files exist', function () {
    $this->get(route('home'))->assertSee('rel="manifest"', escape: false);

    expect(public_path('sw.js'))->toBeFile()
        ->and(public_path('offline.html'))->toBeFile();
});
