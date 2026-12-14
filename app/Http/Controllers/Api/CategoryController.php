<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')->paginate(15);

        return response()->json(['status' => 'success', 'data' => $categories], 200);
    }

    public function show($id)
    {
        $category = Category::withCount('books')->find($id);

        if (! $category) {
            return response()->json(['status' => 'error', 'message' => 'Category not found.'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $category], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:categories,name|max:255',
            'description' => 'nullable|string',
        ]);

        $category = Category::create($validated);

        return response()->json(['status' => 'success', 'data' => $category], 201);
    }

    public function update(Request $request, $id)
    {
        $category = Category::find($id);
        if (! $category) {
            return response()->json(['status' => 'error', 'message' => 'Category not found.'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,'.$id,
            'description' => 'nullable|string',
        ]);

        $category->update($validated);

        return response()->json(['status' => 'success', 'data' => $category], 200);
    }

    public function destroy($id)
    {
        $category = Category::find($id);
        if (! $category) {
            return response()->json(['status' => 'error', 'message' => 'Category not found.'], 404);
        }

        $category->delete(); // Soft delete

        return response()->json(['status' => 'success', 'message' => 'Category deleted.'], 200);
    }
}
