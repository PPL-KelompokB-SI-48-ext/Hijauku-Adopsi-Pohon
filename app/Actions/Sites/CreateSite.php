<?php

namespace App\Actions\Sites;

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class CreateSite
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $actor, array $attributes): Site
    {
        Gate::forUser($actor)->authorize('create', Site::class);

        return Site::query()->create(SiteData::validated($attributes));
    }
}
