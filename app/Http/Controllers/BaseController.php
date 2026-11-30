<?php

namespace App\Http\Controllers;

class BaseController extends Controller
{
    protected $sort_params = [];

    /*
     * Apply pagination based on Get parameters to index queries
     */
    protected function paginateQuery(&$query)
    {
        $start = 0;
        $limit = 30;
        if (request()->filled('offset')) {
            $start = intval(request()->input('offset'));
        }
        if (request()->filled('limit')) {
            $limit = intval(request()->input('limit'));
        }
        $query->skip($start)->take($limit);
    }

    protected function sortQuery(&$query)
    {
        if (request()->filled('sorts')) {
            $sorts = explode(',', request()->input('sorts'));
            foreach ($sorts as $sort) {
                $param = explode(':', $sort);
                if (in_array($param[0], $this->sort_params)) {
                    if (isset($param[1]) && strtolower($param[1]) == 'desc') {
                        $query->orderBy($param[0], 'desc');
                    } else {
                        $query->orderBy($param[0], 'asc');
                    }
                }
            }
        }
    }
}
