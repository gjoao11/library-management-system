<?php

namespace App\Http\Controllers;

class BaseController extends Controller
{
    protected $filter_params = [];

    /*
     * Apply filters based on Get parameters to index queries
     */
    protected function filterQuery(&$query)
    {
        foreach ($this->filter_params as $filter) {
            if (request()->filled($filter)) {
                $val = request()->input($filter);
                $query->where($filter, '=', $val);
            }
        }
    }
}
