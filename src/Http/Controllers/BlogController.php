<?php

namespace DropInBlog\Laravel\Http\Controllers;

use GuzzleHttp\Psr7\Request;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Response;
use Laravel\Head\Facades\Head;

class BlogController extends Controller
{
    // Bump together with the release tag
    private const PACKAGE_SOURCE = 'laravel@1.3.0';

    public function index(?int $page = 1): Renderable
    {
        return $this->fetchAndRenderView('/list', 'index', ['page' => $page, 'fields' => config('dropinblog.response_fields')]);
    }

    public function category(string $slug, ?int $page = 1): Renderable
    {
        return $this->fetchAndRenderView("/list/category/{$slug}", 'category', ['page' => $page, 'fields' => config('dropinblog.response_fields')]);
    }

    public function author(string $slug, ?int $page = 1): Renderable
    {
        return $this->fetchAndRenderView("/list/author/{$slug}", 'author', ['page' => $page, 'fields' => config('dropinblog.response_fields')]);
    }

    public function post($slug): Renderable
    {
        return $this->fetchAndRenderView("/post/{$slug}", 'post', ['fields' => config('dropinblog.response_fields')]);
    }

    public function sitemap(): Response
    {
        return $this->fetchAndReturnResponse('/sitemap');
    }

    public function feed(): Response
    {
        return $this->fetchAndReturnResponse('/feed', $this->getFeedParams());
    }

    public function feedCategory(string $slug): Response
    {
        return $this->fetchAndReturnResponse("/feed/category/{$slug}", $this->getFeedParams());
    }

    public function feedAuthor(string $slug): Response
    {
        return $this->fetchAndReturnResponse("/feed/author/{$slug}", $this->getFeedParams());
    }

    private function getHttpClient()
    {
        $blogId = config('dropinblog.id');
        // Config files published before the rename still define api_token, and
        // upgrading the package doesn't rewrite them — fall back so existing
        // installs keep authenticating without republishing the config.
        $apiKey = config('dropinblog.api_key') ?: config('dropinblog.api_token');

        if (empty($blogId) || empty($apiKey)) {
            abort(500, 'DropInBlog configuration is incomplete. Please set DROPINBLOG_ID and DROPINBLOG_API_KEY in your .env file. If you are upgrading and have a cached config, republish it with --tag=config and run config:clear.');
        }

        return Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'X-Dib-Package' => self::PACKAGE_SOURCE,
        ])->baseUrl(env('DROPINBLOG_API_URL', 'https://api.dropinblog.com') . '/v2/blog/' . $blogId . '/rendered');
    }

    private function fetchAndRenderView(string $endpoint, string $viewName, array $params = []): Renderable
    {
        $response = $this->getHttpClient()->get($endpoint, $params);

        if ($response->ok()) {
            $data = $response->object()->data;
            $usesLaravelHead = config('dropinblog.laravel_head') && class_exists(Head::class);

            return view("dropinblog::{$viewName}", [
                'bodyHtml' => $data->body_html,
                'headHtml' => $usesLaravelHead ? $this->shareWithLaravelHead((array) $data->head_items) : $data->head_html,
                'headItems' => $data->head_items,
                'isDropInBlog' => true
            ]);
        }

        abort($response->status());
    }

    /**
     * Hand the SEO tags to Laravel Head and return the HTML of everything else.
     */
    private function shareWithLaravelHead(array $items): string
    {
        // Items that are never taken stay in the returned HTML, so a tag the
        // API adds later still reaches the page through @dropInBlogHead.
        $take = function (string $key, string $pattern = '/\scontent="([^"]*)"/') use (&$items): ?string {
            if (! preg_match($pattern, $items[$key] ?? '', $match)) {
                return null;
            }

            unset($items[$key]);

            return html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        };
        $href = '/\shref="([^"]*)"/';

        // DropInBlog titles are complete, so the app's title prefix and suffix don't apply
        if ($title = $take('title', '/<title>(.*)<\/title>/s')) {
            Head::title($title, exact: true);
        }

        if ($description = $take('description')) {
            Head::description($description);
        }

        // Laravel Head otherwise forces https and strips the trailing slash
        if ($canonical = $take('canonical_url', $href)) {
            Head::canonical($canonical, forceHttps: false, trailingSlash: str_ends_with($canonical, '/'));
        }

        if ($robots = $take('noindex')) {
            Head::robots($robots);
        }

        Head::og(type: $take('og:type'), title: $take('og:title'), description: $take('og:description'));
        Head::twitter(title: $take('twitter:title'), description: $take('twitter:description'));

        if ($image = $take('og:image')) {
            Head::ogImage(
                $image,
                alt: $take('og:image:alt'),
                width: (int) $take('og:image:width') ?: null,
                height: (int) $take('og:image:height') ?: null,
            );
        }

        if ($image = $take('twitter:image')) {
            Head::twitterImage($image, alt: $take('twitter:image:alt'));
        }

        foreach (['article:published_time', 'article:modified_time'] as $property) {
            if ($content = $take($property)) {
                Head::meta($property, $content);
            }
        }

        foreach (['next' => 'seo_url_next', 'prev' => 'seo_url_prev'] as $rel => $key) {
            if ($url = $take($key, $href)) {
                Head::link($rel, $url);
            }
        }

        return implode("\n", $items);
    }

    private function fetchAndReturnResponse(string $endpoint, array $params = []): Response
    {
        $response = $this->getHttpClient()->get($endpoint, $params);

        if ($response->ok()) {
            $data = $response->object()->data;

            $content = $data->sitemap ?? $data->feed;
            $contentType = $data->content_type ?? 'application/xml; charset=utf-8';

            return response($content)->header('Content-Type', $contentType);
        }

        abort($response->status());
    }

    private function getFeedParams(): array
    {
        return [
            'type' => request()->input('type', config('dropinblog.feed.type')),
            'limit' => request()->input('limit', config('dropinblog.feed.limit'))
        ];
    }
}
