<?php

namespace App\Http\Controllers;

use App\Models\Services;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PublicServicesController extends Controller
{
    public function show(string $slug): Response|HttpResponse
    {
        $service = Services::query()->published()->where('slug', $slug)->first();

        if ($service === null) {
            return Inertia::render('Errors/NotFound')->toResponse(request())->setStatusCode(404);
        }

        $config = \HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,strong,b,em,i,u,ul,ol,li,h2,h3,h4,blockquote,a[href|title]');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
        $config->set('Cache.DefinitionImpl', null);
        $purifier = new \HTMLPurifier($config);

        $related = Services::query()->published()->whereKeyNot($service->id)
            ->orderBy('title')->limit(3)
            ->get(['id', 'title', 'slug', 'meta_overview', 'meta_description', 'image_path']);

        return Inertia::render('Service/Show', [
            'service' => [
                ...$this->present($service),
                'description' => $purifier->purify($service->meta_description),
            ],
            'relatedServices' => $related->map(fn (Services $relatedService) => $this->present($relatedService)),
        ]);
    }

    public function index(): Response
    {
        $services = Services::query()
            ->published()
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'meta_overview', 'meta_description', 'image_path'])
            ->map(fn (Services $service) => $this->present($service));

        return Inertia::render('Services', ['services' => $services]);
    }

    private function present(Services $service): array
    {
        return [
            'id' => $service->id,
            'title' => $service->title,
            'slug' => $service->slug,
            'display_overview' => $service->display_overview,
            'image_url' => $service->image_path !== ''
                ? Storage::disk('public')->url($service->image_path)
                : null,
        ];
    }
}
