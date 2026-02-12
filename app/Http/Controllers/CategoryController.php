<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::all();
        
        $data = CategoryResource::collection($categories)->collection->map(function ($resource) {
            return $resource->resolve();
        })->all();

        $response = response()->json($data);
        // Désactiver le cache HTTP
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->header('Pragma', 'no-cache');
        $response->header('Expires', '0');
        return $response;
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'category' => (new CategoryResource($category))->resolve(),
        ], 201);
    }

    public function update(UpdateCategoryRequest $request, string $id): JsonResponse
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json([
                'message' => 'Catégorie non trouvée',
                'error' => 'not_found',
            ], 404);
        }

        $category->update($request->validated());

        return response()->json([
            'message' => 'Catégorie modifiée avec succès',
            'category' => (new CategoryResource($category->fresh()))->resolve(),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json([
                'message' => 'Catégorie non trouvée',
                'error' => 'not_found',
            ], 404);
        }

        $category->delete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès',
        ]);
    }
}
