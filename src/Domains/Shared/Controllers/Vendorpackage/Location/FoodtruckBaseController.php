<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Location;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FoodtruckBaseController extends Controller {

    public static function count($query)
    {
        $sql = to_sql($query, true);
        $result = DB::select("select count(*) as total_rows from ($sql) as BASE_T");
        return $result[0]->total_rows;
    }
    public function paginate($query)
    {
        $request = request();

        $page = $request->input('pagination.page', 1);
        $per_page = $request->input('pagination.perpage', 20);
        $offset = ($page - 1) * $per_page;

        $field = $request->input('sort.field');
        $sort = $request->input('sort.sort', 'asc');

        $total = static::count($query);
        if($per_page) {
            $query->limit($per_page)->offset($offset);
        }
        if($field && $sort) {
            $query->orderBy($field, $sort);
        }

        return [
            'data' => $query->get(),
            'meta' => [
                'page' => $page,
                'perpage' => $per_page,
                'total' => $total,
                'sort' => $sort,
                'field' => $field,
            ]
        ];
    }
}
