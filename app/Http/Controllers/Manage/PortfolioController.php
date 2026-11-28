<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        // Only two known values; anything else shows the active projects.
        $status = $request->query('status') === 'trash' ? 'trash' : 'active';

        $projects = Portfolio::with('technologies')
            ->when($status === 'trash', fn ($query) => $query->onlyTrashed())
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        return view('manage.portfolios.index', [
            'projects' => $projects,
            'filters' => $filters,
            'status' => $status,
            'counts' => [
                'active' => Portfolio::count(),
                'trash' => Portfolio::onlyTrashed()->count(),
            ],
        ]);
    }
}
