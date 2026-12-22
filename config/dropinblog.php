<?php

return [
    /*
    |--------------------------------------------------------------------------
    | DropInBlog API Configuration
    |--------------------------------------------------------------------------
    */

    'id' => env('DROPINBLOG_ID'),

    'api_key' => env('DROPINBLOG_API_KEY', env('DROPINBLOG_API_TOKEN')),

    'response_fields' => 'head_html,body_html,head_items',

    /*
    |--------------------------------------------------------------------------
    | Routes Configuration
    |--------------------------------------------------------------------------
    */

    'path' => 'blog',

    /*
    |--------------------------------------------------------------------------
    | View Configuration
    |--------------------------------------------------------------------------
    |
    | Configure which layout to extend and which section to use.
    |
    */

    'layout' => 'layouts.app',

    'sections' => [
        'content' => 'content',
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Head
    |--------------------------------------------------------------------------
    |
    | When the laravel/head package is installed, the blog's title, description,
    | canonical, robots, Open Graph and Twitter tags go through it, so your
    | layout needs both @head and @dropInBlogHead. Set this to false to have
    | @dropInBlogHead render every tag instead.
    |
    */

    'laravel_head' => true,

    /*
    |--------------------------------------------------------------------------
    | Feed Configuration
    |--------------------------------------------------------------------------
    */

    'feed' => [
        'type' => 'rss',
        'limit' => 10,
    ],
];
