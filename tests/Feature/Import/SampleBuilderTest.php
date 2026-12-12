<?php

use App\Import\ImportException;
use App\Import\Sample\SampleBuilder;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->work = sys_get_temp_dir().'/dota-sample-'.bin2hex(random_bytes(6));
});

afterEach(function () {
    File::deleteDirectory($this->work);
});

test('the committed sample can be rebuilt into an identical copy', function () {
    app(SampleBuilder::class)->build(database_path('sample-data'), $this->work);

    foreach (File::allFiles(database_path('sample-data')) as $file) {
        expect(File::get($this->work.'/'.$file->getRelativePathname()))
            ->toBe($file->getContents(), $file->getRelativePathname());
    }
});

test('files of an earlier sample that are no longer produced are removed', function () {
    app(SampleBuilder::class)->build(database_path('sample-data'), $this->work);

    $manifestFile = $this->work.'/APP-DATA-MANIFEST.json';
    $manifest = json_decode(File::get($manifestFile), true);
    $manifest['entries'][] = ['file' => 'old.json', 'sha256' => 'x'];
    File::put($manifestFile, json_encode($manifest));
    File::put($this->work.'/old.json', '{}');
    File::put($this->work.'/notes.txt', 'not part of the sample');

    app(SampleBuilder::class)->build(database_path('sample-data'), $this->work);

    expect(File::exists($this->work.'/old.json'))->toBeFalse()
        ->and(File::exists($this->work.'/notes.txt'))->toBeTrue();
});

test('the output cannot be inside the data package', function () {
    File::copyDirectory(database_path('sample-data'), $this->work);

    app(SampleBuilder::class)->build($this->work, $this->work.'/out');
})->throws(ImportException::class, 'outside the data package');
