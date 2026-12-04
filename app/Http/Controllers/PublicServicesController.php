<?php

namespace App\Http\Controllers;

use App\Models\Services;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PublicServicesController extends Controller
{
    public function index(): Response
    {
        $services = Services::query()
            ->published()
            ->orderBy('title')
            ->get(['id', 'title', 'slug', 'meta_overview', 'meta_description', 'image_path'])
            ->map(fn (Services $service) => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
                'display_overview' => $service->display_overview,
                'image_url' => $service->image_path !== ''
                    ? Storage::disk('public')->url($service->image_path)
                    : null,
            ]);

        return Inertia::render('Services', ['services' => $services]);
    }
}
