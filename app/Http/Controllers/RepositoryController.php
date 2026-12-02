<?php

namespace App\Http\Controllers;

use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RepositoryController extends Controller
{
    public function index(Request $request): View
    {
        $repositories = Repository::query()
            ->visibleTo($request->user())
            ->withCount(['documents' => fn ($q) => $q->documents()])
            ->orderBy('name')
            ->get();

        return view('repositories.index', compact('repositories'));
    }
}
