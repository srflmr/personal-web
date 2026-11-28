<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        $projects = Portfolio::with('technologies')
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(8)
            ->withQueryString();

        return view('portfolio.index', [
            'projects' => $projects,
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        $project = Portfolio::with('technologies')->where('slug', $slug)->firstOrFail();

        return view('portfolio.show', [
            'project' => $project,
            // Paragraphs are separated by a blank line.
            'bodyParagraphs' => preg_split('/\R{2,}/', trim($project->body)),
        ]);
    }
}
