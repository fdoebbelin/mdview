<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use App\Support\SafePath;
use App\Sync\SnapshotStore;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Delivers whitelisted assets (images, PDFs, …) of the current snapshot.
 */
class RawController extends Controller
{
    public function __invoke(SnapshotStore $store, Repository $repository, string $path): BinaryFileResponse
    {
        Gate::authorize('view', $repository);

        $absolute = $store->resolve($repository, $path);
        $types = config('mdview.asset_types');
        $extension = SafePath::extension((string) $absolute);

        abort_if($absolute === null || ! is_file($absolute) || ! isset($types[$extension]), 404);

        return response()->file($absolute, [
            'Content-Type' => $types[$extension],
            'X-Content-Type-Options' => 'nosniff',
            // SVGs may contain scripts: never let them run in our origin
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; sandbox",
            'Cache-Control' => ($repository->isPublic() ? 'public' : 'private').', max-age=300',
        ]);
    }
}
