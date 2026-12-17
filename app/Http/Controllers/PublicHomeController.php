<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Site;
use App\Models\Tree;
use App\Models\TreeSpecies;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class PublicHomeController
{
    public function __invoke(): View
    {
        // Only aggregate public availability. Never serialize inventory or care records.
        $eligible = static fn (Builder $trees) => $trees
            ->availableForAdoption()
            ->whereHas('plot', fn (Builder $plots) => $plots->where('status', 'open'))
            ->whereHas('plot.site.program', fn (Builder $programs) => $programs->where('status', 'active'));

        $species = TreeSpecies::query()
            ->select('name')
            ->where('is_active', true)
            ->whereHas('trees', $eligible)
            ->withCount(['trees as available_count' => $eligible])
            ->orderByDesc('available_count')
            ->orderBy('name')
            ->orderBy('id')
            ->simplePaginate(3, ['*'], 'koleksi')
            ->fragment('katalog');

        return view('home', [
            'species' => $species,
            'treeCount' => Tree::query()->count(),
            'siteCount' => Site::query()->whereHas('program', fn (Builder $q) => $q->where('status', 'active'))->count(),
            'nextActivity' => Activity::query()
                ->where('status', 'open')
                ->where('starts_at', '>', now())
                ->whereHas('site.program', fn (Builder $q) => $q->where('status', 'active'))
                ->min('starts_at'),
        ]);
    }
}
