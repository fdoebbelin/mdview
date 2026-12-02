<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Simple LIKE search over titles and bodies.
 * Planned: SQLite FTS5 / MySQL FULLTEXT behind a SearchIndex interface (ROADMAP M4).
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'repository' => ['nullable', 'string', 'max:255'],
        ]);
        $term = trim($validated['q'] ?? '');

        $repositories = Repository::query()->visibleTo($request->user())->orderBy('name')->get();
        $scope = $repositories->when(
            $validated['repository'] ?? null,
            fn ($all, $slug) => $all->where('slug', $slug)
        );

        $results = null;
        if (mb_strlen($term) >= 2) {
            // Wildcards typed by the user (% _) are allowed – they only widen the search.
            $like = '%'.$term.'%';

            $results = Document::query()
                ->documents()
                ->whereIn('repository_id', $scope->modelKeys())
                ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('body', 'like', $like))
                ->with('repository')
                ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', [$like])
                ->orderBy('title')
                ->paginate(20)
                ->withQueryString();

            $results->getCollection()->transform(function (Document $document) use ($term) {
                $document->excerpt = Str::excerpt((string) $document->body, $term, ['radius' => 120]);

                return $document;
            });
        }

        return view('search.index', compact('term', 'results', 'repositories'));
    }
}
