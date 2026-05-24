<?php

namespace App\Http\Controllers;

use App\Models\Table;

class TableController extends Controller
{
    public function index()
    {
        return response()->json(Table::orderBy('number')->get());
    }
}