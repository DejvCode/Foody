<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;

class MenuItemController extends Controller
{
    public function index()
    {
        $items = MenuItem::where('available', true)
            ->orderBy('category')
            ->get();

        return response()->json($items);
    }
}