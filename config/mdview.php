<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Snapshot storage
    |--------------------------------------------------------------------------
    |
    | Every successful sync extracts the Markdown files and assets of a
    | repository into <storage_path>/<repository id>/<commit>/. The current
    | commit is stored on the repository record; older snapshots are pruned.
    |
    */

    'storage_path' => env('MDVIEW_STORAGE_PATH', storage_path('app/mdview')),

    'keep_snapshots' => 2,

    /*
    |--------------------------------------------------------------------------
    | File types
    |--------------------------------------------------------------------------
    |
    | Only these files are extracted from a repository. Documents are rendered,
    | assets are delivered unchanged (with the given MIME type). Everything else
    | – including hidden files and folders such as .git or .obsidian – is
    | dropped during extraction and can never be served.
    |
    */

    'document_extensions' => ['md', 'markdown'],

    'asset_types' => [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'svg' => 'image/svg+xml',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain; charset=utf-8',
        'csv' => 'text/plain; charset=utf-8',
    ],

    'image_extensions' => ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg'],

    // Shown below a directory listing when present (first match wins).
    'index_files' => ['README.md', 'readme.md', 'index.md', 'Index.md'],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    */

    'max_archive_bytes' => 200 * 1024 * 1024,      // download size
    'max_extracted_bytes' => 500 * 1024 * 1024,    // total size after filtering
    'max_file_bytes' => 20 * 1024 * 1024,          // single file

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    */

    'git_binary' => env('MDVIEW_GIT_BINARY', 'git'),

    'process_timeout' => 300,

    'github' => [
        'api_url' => env('MDVIEW_GITHUB_API', 'https://api.github.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sync
    |--------------------------------------------------------------------------
    |
    | "after_response": webhooks and the admin UI run the sync right after the
    | HTTP response has been sent. Needs no queue worker – the right choice for
    | shared hosting. "queue": dispatch to the configured queue connection.
    |
    */

    'sync_dispatch' => env('MDVIEW_SYNC_DISPATCH', 'after_response'),

    'stale_after_minutes' => (int) env('MDVIEW_STALE_AFTER', 60),

    // Enables GET /cron/{token} for hosts that only offer URL cron jobs.
    'cron_token' => env('MDVIEW_CRON_TOKEN'),

    // Days to keep sync run logs (pruned by model:prune).
    'sync_run_retention_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Rendering
    |--------------------------------------------------------------------------
    */

    'mermaid' => [
        'enabled' => (bool) env('MDVIEW_MERMAID', true),
        'url' => 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs',
    ],

];
