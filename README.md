# DropInBlog Laravel Rendered Package

Add a [DropInBlog](https://dropinblog.com) blog to your Laravel application. The package registers the blog's routes, fetches each page as ready-made HTML from DropInBlog's API, and displays it inside your own layout, so there is no blog content to manage in your database.

- [Requirements](#requirements)
- [Installation](#installation)
- [Laravel Head](#laravel-head)
- [Blade Directives](#blade-directives)
- [Routes](#routes)
- [Configuration](#configuration)
- [Customizing Views](#customizing-views)
- [Upgrading](#upgrading)

## Requirements

- PHP 8.2 or higher
- Laravel 11.x, 12.x, or 13.x
- A DropInBlog account with API access

## Installation

### 1. Install the package

```bash
composer require dropinblog/laravel-rendered
```

On Laravel 13.17 or higher with PHP 8.3 or higher, we recommend also installing [Laravel Head](#laravel-head), which manages the blog's SEO tags together with the rest of your site's:

```bash
composer require laravel/head
```

### 2. Add your credentials

Add your DropInBlog ID and a **public** API key to your `.env` file:

```
DROPINBLOG_ID=your-dropinblog-id
DROPINBLOG_API_KEY=your-dropinblog-api-key
```

### 3. Update your layout

The blog extends `resources/views/layouts/app.blade.php` and fills its `content` section. To use a different layout or section, change them in the [configuration](#configuration). The layout must output the section with `@yield`; component layouts that use `{{ $slot }}` don't work.

**With Laravel Head**, add `@head` and `@dropInBlogHead` to the `<head>`:

```blade
<html>
<head>
    @head
    @dropInBlogHead
</head>
<body>
    @yield('content')
</body>
</html>
```

**Without Laravel Head**, add `@dropInBlogHead`, and wrap your own title and meta tags in `@notDropInBlog` so blog pages don't get them twice:

```blade
<html>
<head>
    @dropInBlogHead

    @notDropInBlog
        <title>Your Site Title</title>
        <meta name="description" content="Your site description">
    @endnotDropInBlog
</head>
<body>
    @yield('content')
</body>
</html>
```

### 4. View your blog

Your blog is now at `/blog`.

## Laravel Head

When [Laravel Head](https://laravel.com/php/docs/13.x/head) is installed, the package uses it automatically. Set your site's title, description and other tags in `Head::defaults()`, and blog pages replace them field by field. You get one title and one description on every page, and defaults the blog doesn't set, such as `og:site_name` or the Twitter card type, also apply to the blog.

The two directives split the work:

| Directive | Renders on blog pages |
| --- | --- |
| `@head` | Title, description, canonical URL, robots, Open Graph, Twitter, article dates, pagination links |
| `@dropInBlogHead` | Styles, fonts, scripts, RSS link, structured data |

> **IMPORTANT:** Don't wrap `@head` in `@notDropInBlog`. Once `laravel/head` is installed, blog pages have no title or meta tags unless `@head` renders on them.

If you can't add `@head` to your layout, set `'laravel_head' => false` in the [configuration](#configuration). `@dropInBlogHead` then renders every tag, as it does without Laravel Head.

Blog titles are used exactly as set in DropInBlog, without the prefix or suffix from `Head::defaults()`.

## Blade Directives

`@dropInBlogHead` outputs the blog's head tags and belongs in your layout's `<head>`. It outputs nothing on other pages.

Use `@isDropInBlog` and `@notDropInBlog` anywhere in your layout to show content only on blog pages, or only on the rest of your site:

```blade
@isDropInBlog
    <p>Subscribe to our newsletter for new posts.</p>
@endisDropInBlog

@notDropInBlog
    <p>This only shows outside the blog.</p>
@endnotDropInBlog
```

## Routes

The package registers these routes. To move the blog from `/blog`, change `path` in the [configuration](#configuration).

| URL | Page |
| --- | --- |
| `/blog` | Blog index |
| `/blog/page/{page}` | Paginated blog index |
| `/blog/{slug}` | Post |
| `/blog/category/{slug}` | Category |
| `/blog/category/{slug}/page/{page}` | Paginated category |
| `/blog/author/{slug}` | Author |
| `/blog/author/{slug}/page/{page}` | Paginated author |
| `/blog/feed` | RSS or Atom feed |
| `/blog/feed/category/{slug}` | Category feed |
| `/blog/feed/author/{slug}` | Author feed |
| `/blog/sitemap.xml` | XML sitemap |

## Configuration

The defaults work for most sites. To change them, publish the configuration file to `config/dropinblog.php`:

```bash
php artisan vendor:publish --provider="DropInBlog\\Laravel\\Providers\\DropInBlogServiceProvider" --tag="config"
```

| Option | Default | Description |
| --- | --- | --- |
| `id` | `DROPINBLOG_ID` from `.env` | Your DropInBlog ID |
| `api_key` | `DROPINBLOG_API_KEY` from `.env` | Your public DropInBlog API key |
| `response_fields` | `head_html,body_html,head_items` | The fields requested from the API. The package needs all three |
| `path` | `blog` | The base URL path for your blog |
| `layout` | `layouts.app` | The layout your blog pages extend |
| `sections.content` | `content` | The section of your layout that shows the blog |
| `laravel_head` | `true` | Send SEO tags through [Laravel Head](#laravel-head) when it is installed |
| `feed.type` | `rss` | The default feed type, `rss` or `atom` |
| `feed.limit` | `10` | The default number of items in feeds |

## Customizing Views

To change the markup around the blog, publish the views to `resources/views/vendor/dropinblog/`:

```bash
php artisan vendor:publish --provider="DropInBlog\\Laravel\\Providers\\DropInBlogServiceProvider" --tag="views"
```

Each view receives:

- `$bodyHtml`: The main content of the page
- `$headHtml`: The tags `@dropInBlogHead` outputs

## Upgrading

### From 1.2.x

If your app already has `laravel/head` installed, the blog now uses it automatically. Make sure your layout renders `@head` on blog pages, without `@notDropInBlog` around it. See [Laravel Head](#laravel-head).

### From 1.1.x

The credential is now `api_key` / `DROPINBLOG_API_KEY`. Existing installs keep working without changes: the old `api_token` config key and `DROPINBLOG_API_TOKEN` variable are still read.

If you rename the variable in your `.env`, republish the config so it picks up the new key. This overwrites any changes you made to `config/dropinblog.php`:

```bash
php artisan vendor:publish --provider="DropInBlog\\Laravel\\Providers\\DropInBlogServiceProvider" --tag="config" --force
php artisan config:clear
```

## License

The MIT License (MIT). See the [license file](LICENSE) for more information.
