<?php

namespace App\Http\Middleware;

use App\Models\Consultation;
use App\Models\Services;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $admin = $request->user('admin');

        return [
            ...parent::share($request),
            'serviceOptions' => fn () => Services::query()
                ->published()
                ->orderBy('title')
                ->get(['id', 'title']),
            'navigationServices' => fn () => Services::query()
                ->published()
                ->orderBy('title')
                ->limit(4)
                ->get(['id', 'title', 'slug', 'meta_overview', 'meta_description', 'image_path'])
                ->map(fn (Services $service) => [
                    'id' => $service->id,
                    'title' => $service->title,
                    'slug' => $service->slug,
                    'display_overview' => $service->display_overview,
                    'image_url' => $service->image_path !== ''
                        ? Storage::disk('public')->url($service->image_path)
                        : null,
                ]),
            'uscities' => fn() => collect(
                json_decode(
                    file_get_contents(config('cities.path').'/us_cities_states.json'),
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                ),
            )->map(
                    fn(array $city) => $city['city'] . ' (' . $city['state'] . ')',
                )->values()->all(),
            'auth' => [
                'user' => $admin,
                'emailVerified' => $admin?->hasVerifiedEmail() ?? false,
                'canViewEnquiries' => $admin?->can('viewAny', Consultation::class) ?? false,
                'canViewAdmins' => $admin?->isAdmin ?? false,
            ],
            'pendingEnquiriesCount' => fn () => $admin?->can('viewAny', Consultation::class)
                ? Cache::remember(
                    'pending_enquiries_count',
                    now()->addSeconds(45),
                    fn () => Consultation::pending()->count(),
                )
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
