<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use Illuminate\Http\Request;

class AdminMenuController extends Controller{
    public function index(){
        return response()->json(MenuItem::orderBy('category')->orderBy('name')->get());
    }

    public function store(Request $request){
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'category' => 'required|string|max:255',
            'available' => 'boolean',
        ]);

        $item = MenuItem::create($request->all());
        return response()->json($item, 201);
    }

    public function update(Request $request, $id){
        $item = MenuItem::findOrFail($id);
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'category' => 'required|string|max:255',
            'available' => 'boolean',
        ]);

        $item->update($request->all());
        return response()->json($item);
    }

    public function destroy($id){
        MenuItem::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    public function toggleAvailable($id){
        $item = MenuItem::findOrFail($id);
        $item->update(['available' => !$item->available]);
        return response()->json($item);
    }
}