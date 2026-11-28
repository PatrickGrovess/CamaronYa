<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index() { return CategoryResource::collection(Category::withCount('jobOffers')->orderBy('name')->paginate(30)); }
    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name'], 'description' => ['nullable', 'string', 'max:1000'], 'icon' => ['nullable', 'string', 'max:50']]);
        $data['slug'] = Str::slug($data['name']); $data['is_active'] = true;
        $category = Category::create($data); return (new CategoryResource($category))->response()->setStatusCode(201);
    }
    public function update(Request $request, Category $category)
    {
        $data = $request->validate(['name' => ['sometimes', 'string', 'max:100', 'unique:categories,name,'.$category->id], 'description' => ['nullable', 'string', 'max:1000'], 'icon' => ['nullable', 'string', 'max:50'], 'is_active' => ['sometimes', 'boolean']]);
        if (isset($data['name'])) $data['slug'] = Str::slug($data['name']);
        $category->update($data); return new CategoryResource($category->fresh()->loadCount('jobOffers'));
    }
    public function destroy(Category $category)
    {
        if ($category->workerProfiles()->exists() || $category->jobOffers()->exists()) { $category->update(['is_active' => false]); return response()->json(['message' => 'La categoría tiene perfiles u ofertas y fue desactivada.']); }
        $category->delete(); return response()->json(['message' => 'Categoría eliminada.']);
    }
}
