<?php

use App\Models\Admin;
use App\Models\Blog;
use App\Models\Services;
use Inertia\Testing\AssertableInertia as Assert;

test('admin content lists paginate five owned records and preserve search', function (string $model, string $key, string $component) {
    $admin = Admin::factory()->create();
    $records = collect(range(1, 12))->map(fn ($number) => $model::factory()->create([
        'admins_id' => $admin->id,
        'title' => ($number <= 6 ? 'Matching' : 'Other').' content '.$number,
        'created_at' => now()->startOfDay(),
    ]));
    $model::factory()->create(['title' => 'Matching another admin content']);
    $ordered = $records->sortByDesc('id')->pluck('id')->values();

    $this->actingAs($admin, 'admin');
    foreach ([1 => 5, 2 => 5, 3 => 2] as $number => $count) {
        $this->get('/dashboard/'.$key.'?page='.$number)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component)
                ->has($key.'.data', $count)
                ->where($key.'.per_page', 5)
                ->where($key.'.total', 12)
                ->where($key.'.last_page', 3)
                ->where($key.'.current_page', $number)
                ->where($key.'.data', fn ($items) => collect($items)->pluck('id')->all() === $ordered->slice(($number - 1) * 5, $count)->values()->all()));
    }

    $this->get('/dashboard/'.$key.'?search=Matching')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has($key.'.data', 5)->where($key.'.total', 6)
            ->where($key.'.next_page_url', fn ($url) => str_contains($url, 'search=Matching') && str_contains($url, 'page=2')));

    $this->get('/dashboard/'.$key.'?search=Matching&page=2')->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has($key.'.data', 1)->where($key.'.total', 6)
            ->where('filters.search', 'Matching')
            ->where($key.'.prev_page_url', fn ($url) => str_contains($url, 'search=Matching') && str_contains($url, 'page=1')));

    $this->get('/dashboard/'.$key.'?search=no-results')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has($key.'.data', 0)->where($key.'.total', 0));
})->with([
    [Blog::class, 'blogs', 'Admin/Blogs/Index'],
    [Services::class, 'services', 'Admin/Services/Index'],
]);
