<?php

use App\Models\Services;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

test('visitors see only published services from all admins ordered by title', function () {
    $zebra = Services::factory()->create(['title' => 'Zebra support', 'published' => true]);
    $alpha = Services::factory()->create(['title' => 'Alpha support', 'published' => true]);
    Services::factory()->create(['title' => 'Draft support', 'published' => false]);

    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Services')
        ->has('services', 2)
        ->where('services.0', [
            'id' => $alpha->id,
            'title' => $alpha->title,
            'slug' => $alpha->slug,
            'display_overview' => $alpha->display_overview,
            'image_url' => Storage::disk('public')->url($alpha->image_path),
        ])
        ->where('services.1.id', $zebra->id));
});

test('the public services page handles no published records and missing images', function () {
    Services::factory()->create();
    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Services')->has('services', 0));

    Services::factory()->create(['published' => true, 'image_path' => '']);
    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('services', 1)->where('services.0.image_url', null));
});

test('service previews normalize HTML and use readable fallback text', function ($overview, $description, $expected) {
    $service = new Services(['meta_overview' => $overview, 'meta_description' => $description]);

    expect($service->display_overview)->toBe($expected);
})->with([
    ['<p>Birth &amp; care</p><p>For&nbsp; families<br> everywhere</p>', 'Unused', 'Birth & care For families everywhere'],
    ['<p>&nbsp; <br></p>', '<p>Fallback &amp; support</p>', 'Fallback & support'],
    ['', '<p> Description </p>', 'Description'],
    ['<p> </p>', '<p>&nbsp;</p>', ''],
    ['<p>Short <strong>preview</strong></p>', 'Unused', 'Short preview'],
]);

test('long service previews are capped after removing HTML', function () {
    $service = new Services([
        'meta_overview' => '<p>'.str_repeat('a', 200).'</p>',
        'meta_description' => 'Unused',
    ]);

    expect($service->display_overview)->toBe(str_repeat('a', 180).'…');
});

test('shared navigation contains at most four published services with their saved images', function () {
    Services::factory()->create(['title' => 'A draft', 'published' => false]);
    foreach (['Echo', 'Delta', 'Charlie', 'Bravo', 'Alpha'] as $title) {
        Services::factory()->create([
            'title' => $title,
            'published' => true,
            'image_path' => 'services/'.strtolower($title).'.jpg',
        ]);
    }

    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('services', 5)
        ->has('serviceOptions', 5)
        ->where('serviceOptions.0.title', 'Alpha')
        ->where('serviceOptions.4.title', 'Echo')
        ->has('navigationServices', 4)
        ->where('navigationServices.0.title', 'Alpha')
        ->where('navigationServices.0.image_url', Storage::disk('public')->url('services/alpha.jpg'))
        ->where('navigationServices.3.title', 'Delta'));
});

test('navigation is empty when there are no published services', function () {
    Services::factory()->create(['published' => false]);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Home')->has('navigationServices', 0)->has('serviceOptions', 0));
});

test('public service content reflects edits and publishing changes on the next request', function () {
    $service = Services::factory()->create(['published' => true]);
    $service->update([
        'title' => 'Updated support',
        'meta_overview' => '<p>Updated preview</p>',
        'image_path' => 'services/updated.jpg',
    ]);

    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('services.0.title', 'Updated support')
        ->where('services.0.display_overview', 'Updated preview')
        ->where('services.0.image_url', Storage::disk('public')->url('services/updated.jpg'))
        ->where('navigationServices.0.title', 'Updated support')
        ->where('serviceOptions.0.title', 'Updated support'));

    $service->update(['published' => false]);
    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('services', 0)->has('navigationServices', 0)->has('serviceOptions', 0));

    $service->update(['published' => true]);
    $service->delete();
    $this->get('/services')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('services', 0)->has('navigationServices', 0)->has('serviceOptions', 0));
});

test('published service detail renders safe full content and published related services', function () {
    $service = Services::factory()->create([
        'published' => true,
        'meta_description' => '<p>Full <strong>support</strong>.</p><script>alert(1)</script><img src=x onerror=alert(1)><a href="javascript:alert(1)">Unsafe</a><ul><li>Care plan</li></ul>',
    ]);
    Services::factory()->create(['published' => false]);
    Services::factory()->count(4)->create(['published' => true]);

    $this->get('/service/'.$service->slug)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Service/Show')
        ->where('service.id', $service->id)
        ->where('service.image_url', Storage::disk('public')->url($service->image_path))
        ->where('service.description', fn ($html) => str_contains($html, '<strong>support</strong>')
            && str_contains($html, '<li>Care plan</li>')
            && ! str_contains($html, '<script') && ! str_contains($html, 'onerror') && ! str_contains($html, 'javascript:'))
        ->has('relatedServices', 3)
        ->where('relatedServices', fn ($related) => collect($related)->every(fn ($item) => $item['id'] !== $service->id
            && Services::find($item['id'])->published)));
});

test('draft and unknown service slugs return the public 404 page', function () {
    $draft = Services::factory()->create(['published' => false]);
    foreach ([$draft->slug, 'missing-service'] as $slug) {
        $this->get('/service/'.$slug)->assertNotFound()->assertInertia(fn (Assert $page) => $page
            ->component('Errors/NotFound')->missing('service'));
    }
});

test('service detail supports no image or related services and stops serving unpublished records', function () {
    $service = Services::factory()->create(['published' => true, 'image_path' => '']);
    $this->get('/service/'.$service->slug)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('service.image_url', null)->has('relatedServices', 0));
    $service->update(['published' => false]);
    $this->get('/service/'.$service->slug)->assertNotFound();
});
