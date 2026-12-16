<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Livewire's script is published as static files (public/vendor/livewire)
 * rather than served by PHP. On the OVH demo server, Apache gzips what PHP
 * sends while PHP announces the size of the uncompressed file in
 * Content-Length: the browser cuts the transfer (ERR_HTTP2_PROTOCOL_ERROR), the
 * script never loads and no click does anything. Static files are compressed
 * correctly.
 */

it('publishes the Livewire script of the installed version', function () {
    $dist = base_path('vendor/livewire/livewire/dist');
    $published = public_path('vendor/livewire');
    $hint = 'public/vendor/livewire is out of date: after a Livewire update, copy livewire.js, livewire.min.js and manifest.json from vendor/livewire/livewire/dist.';

    expect(file_get_contents("{$published}/manifest.json"))->toBe(file_get_contents("{$dist}/manifest.json"), $hint);

    foreach (['livewire.js', 'livewire.min.js'] as $file) {
        expect(hash_file('sha256', "{$published}/{$file}"))->toBe(hash_file('sha256', "{$dist}/{$file}"), $hint);
    }
});

it('loads the Livewire script from the published static file, not from a PHP route', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('/vendor/livewire/livewire', false);
});
