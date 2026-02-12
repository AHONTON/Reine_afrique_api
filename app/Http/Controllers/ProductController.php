<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::all();
        
        $data = ProductResource::collection($products)->collection->map(function ($resource) {
            return $resource->resolve();
        })->all();

        $response = response()->json($data);
        // Désactiver le cache HTTP
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->header('Pragma', 'no-cache');
        $response->header('Expires', '0');
        return $response;
    }

    public function publicIndex(): JsonResponse
    {
        $query = Product::where('is_available', true);

        if (request()->has('category_id')) {
            $query->where('category_id', request('category_id'));
        }

        $products = $query->get();
        
        $data = ProductResource::collection($products)->collection->map(function ($resource) {
            return $resource->resolve();
        })->all();

        return response()->json($data);
    }

    public function show($id): JsonResponse
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produit non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        return response()->json((new ProductResource($product))->resolve());
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        
        // Gestion flexible de la catégorie (ID existant ou Nouveau Nom)
        $categoryInput = $request->input('categoryId') ?? $request->input('category_id');
        
        if (is_numeric($categoryInput)) {
            $data['category_id'] = (int) $categoryInput;
        } elseif (is_string($categoryInput) && !empty($categoryInput)) {
            // Créer ou récupérer la catégorie par nom
            $category = \App\Models\Category::firstOrCreate(['name' => trim($categoryInput)]);
            $data['category_id'] = $category->id;
        }

        unset($data['categoryId']); // Nettoyage

        $data['price_per_meter'] = $data['pricePerMeter'] ?? $data['price_per_meter'];
        unset($data['pricePerMeter']);

        // Gestion de l'image (fichier ou URL)
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image'] = url('storage/' . $path);
        }

        $product = Product::create($data);

        return response()->json([
            'message' => 'Produit créé avec succès',
            'product' => (new ProductResource($product))->resolve(),
        ], 201);
    }

    public function update(UpdateProductRequest $request, string $id): JsonResponse
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produit non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        $data = $request->validated();
        
        // Gestion flexible de la catégorie (ID existant ou Nouveau Nom)
        $categoryInput = $request->input('categoryId');
        if($categoryInput !== null) {
             if (is_numeric($categoryInput)) {
                $data['category_id'] = (int) $categoryInput;
            } elseif (is_string($categoryInput) && !empty($categoryInput)) {
                $category = \App\Models\Category::firstOrCreate(['name' => trim($categoryInput)]);
                $data['category_id'] = $category->id;
            }
            unset($data['categoryId']);
        }

        if (isset($data['pricePerMeter'])) {
            $data['price_per_meter'] = $data['pricePerMeter'];
            unset($data['pricePerMeter']);
        }

        // Gestion de l'image (fichier ou URL)
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image'] = url('storage/' . $path);
        }

        $product->update($data);

        return response()->json([
            'message' => 'Produit modifié avec succès',
            'product' => (new ProductResource($product->fresh()))->resolve(),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produit non trouvé',
                'error' => 'not_found',
            ], 404);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produit supprimé avec succès',
        ]);
    }
}
