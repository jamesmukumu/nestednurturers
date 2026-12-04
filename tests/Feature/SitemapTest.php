<?php

use App\Models\Admin;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Services;
use Illuminate\Support\Facades\Cache;

function sitemapLocations(string $xml): array
{
    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();

    return array_map(
        fn (DOMElement $element) => $element->textContent,
        iterator_to_array($document->getElementsByTagName('loc')),
    );
}

test('sitemap contains public blogs and invalidates when they change', function () {
    Cache::flush();
    $admin = Admin::factory()->create();
    $category = BlogCategory::factory()->create(['admins_id' => $admin->id]);
    $published = Blog::factory()->create([
        'admins_id' => $admin->id,
        'blog_categories_id' => $category->id,
        'slug' => 'public-story',
        'is_published' => true,
    ]);
    $draft = Blog::factory()->create([
        'admins_id' => $admin->id,
        'blog_categories_id' => $category->id,
        'slug' => 'draft-story',
        'is_published' => false,
    ]);

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $locations = sitemapLocations($response->getContent());
    expect($locations)->toContain('https://nestednurturers.com/blogs', 'https://nestednurturers.com/blog/public-story')
        ->not->toContain('https://nestednurturers.com/blog/draft-story')
        ->and(count($locations))->toBe(count(array_unique($locations)));
    $response->assertSee($published->updated_at->toW3cString(), false);

    $draft->update(['is_published' => true]);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))
        ->toContain('https://nestednurturers.com/blog/draft-story');
    $draft->update(['slug' => 'updated-story']);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))
        ->toContain('https://nestednurturers.com/blog/updated-story')
        ->not->toContain('https://nestednurturers.com/blog/draft-story');
    $published->delete();
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))
        ->not->toContain('https://nestednurturers.com/blog/public-story');

    config(['sitemap.include_blogs' => false]);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))
        ->toContain('https://nestednurturers.com/blogs')
        ->not->toContain('https://nestednurturers.com/blog/updated-story');
    expect(file_get_contents(public_path('robots.txt')))
        ->toContain('https://nestednurturers.com/sitemap.xml');
});

test('large sitemaps are split into an index and bounded pages', function () {
    Cache::flush();
    config(['sitemap.blogs_per_page' => 1]);
    $admin = Admin::factory()->create();
    $category = BlogCategory::factory()->create(['admins_id' => $admin->id]);
    foreach (['first', 'second'] as $slug) {
        Blog::factory()->create([
            'admins_id' => $admin->id,
            'blog_categories_id' => $category->id,
            'slug' => $slug,
            'is_published' => true,
        ]);
    }

    expect(sitemapLocations($this->get('/sitemap.xml')->assertOk()->getContent()))
        ->toBe(['https://nestednurturers.com/sitemap-1.xml', 'https://nestednurturers.com/sitemap-2.xml']);
    expect(sitemapLocations($this->get('/sitemap-1.xml')->assertOk()->getContent()))
        ->toContain('https://nestednurturers.com/blogs', 'https://nestednurturers.com/blog/first');
    expect(sitemapLocations($this->get('/sitemap-2.xml')->assertOk()->getContent()))
        ->toContain('https://nestednurturers.com/blog/second')
        ->not->toContain('https://nestednurturers.com/blogs');
    $this->get('/sitemap-3.xml')->assertNotFound();
});

test('sitemap includes only published services and reflects publishing slug and deletion changes', function () {
    Cache::flush();
    $service = Services::factory()->create(['published' => true, 'slug' => 'birth-support']);
    $draft = Services::factory()->create(['published' => false, 'slug' => 'draft-support']);
    $response = $this->get('/sitemap.xml')->assertOk();
    expect(sitemapLocations($response->getContent()))
        ->toContain('https://nestednurturers.com/service/birth-support')
        ->not->toContain('https://nestednurturers.com/service/draft-support');
    $response->assertSee($service->updated_at->toW3cString(), false);

    $draft->update(['published' => true]);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))->toContain('https://nestednurturers.com/service/draft-support');
    $draft->update(['slug' => 'updated-support']);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))
        ->toContain('https://nestednurturers.com/service/updated-support')
        ->not->toContain('https://nestednurturers.com/service/draft-support');
    $service->update(['published' => false]);
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))->not->toContain('https://nestednurturers.com/service/birth-support');
    $draft->delete();
    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))->not->toContain('https://nestednurturers.com/service/updated-support');
});

test('sitemap pagination covers mixed blog and service records without duplicate entries', function () {
    Cache::flush();
    config(['sitemap.blogs_per_page' => 2]);
    Blog::factory()->create(['is_published' => true, 'slug' => 'published-blog']);
    foreach (['first-care', 'second-care', 'third-care'] as $slug) {
        Services::factory()->create(['published' => true, 'slug' => $slug]);
    }

    expect(sitemapLocations($this->get('/sitemap.xml')->getContent()))->toHaveCount(2);
    $first = sitemapLocations($this->get('/sitemap-1.xml')->assertOk()->getContent());
    $second = sitemapLocations($this->get('/sitemap-2.xml')->assertOk()->getContent());
    expect($first)->toHaveCount(9)->toContain('https://nestednurturers.com/blog/published-blog', 'https://nestednurturers.com/service/first-care');
    expect($second)->toHaveCount(2)->toContain('https://nestednurturers.com/service/second-care', 'https://nestednurturers.com/service/third-care');
    expect(array_intersect($first, $second))->toBe([]);
    $this->get('/sitemap-3.xml')->assertNotFound();

    config(['sitemap.include_blogs' => false]);
    $first = sitemapLocations($this->get('/sitemap-1.xml')->assertOk()->getContent());
    expect($first)->toContain('https://nestednurturers.com/service/first-care', 'https://nestednurturers.com/service/second-care')
        ->not->toContain('https://nestednurturers.com/blog/published-blog');
});
