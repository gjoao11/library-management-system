<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait Filterable
{
    public function scopeFilterFromRequest(Builder $query, array $allowedParams, ?Request $request = null): Builder
    {
        $request ??= request();

        foreach ($allowedParams as $param) {
            if ($request->filled($param)) {
                $query->where($param, '=', $request->input($param));
            }
        }

        return $query;
    }
}
