<?php

namespace App\Ssr;

use Illuminate\Support\Facades\Http;
use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\Response;
use Throwable;

class PublicPagesSsrGateway extends HttpGateway
{
    /**
     * Only send public website pages to the SSR server.
     * @param  array<string, mixed>  $page
     */
    public function dispatch(array $page): ?Response
    {
        $component = $page['component'] ?? '';

        if (! in_array($component, config('inertia.ssr.pages', []), true)) {
            return null;
        }

        $token = config('inertia.ssr.auth_token');

        if (! is_string($token) || $token === '') {
            return parent::dispatch($page);
        }

        // Managed SSR is only used for anonymous public pages, over HTTPS.
        if (! $this->shouldDispatch() || ! str_starts_with($this->getUrl('/render'), 'https://')
            || ! empty($page['props']['auth']['user'])) {
            return null;
        }

        try {
            $response = Http::withToken($token)
                ->connectTimeout(2)
                ->timeout(5)
                ->withoutRedirecting()
                ->post($this->getUrl('/render'), $page)
                ->throw()
                ->json();

            if (! is_array($response) || ! is_array($response['head'] ?? null)
                || ! is_string($response['body'] ?? null)) {
                return null;
            }

            return new Response(implode("\n", $response['head']), $response['body']);
        } catch (Throwable) {
            return null; // Keep the live website available if the renderer is unavailable.
        }
    }
}
