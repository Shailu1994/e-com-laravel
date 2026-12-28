<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ProductService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(ProductService $products): JsonResponse
    {
        try {
            return response()->json($products->all());
        } catch (QueryException $exception) {
            return $this->databaseError($exception);
        }
    }

    public function show(int $id, ProductService $products): JsonResponse
    {
        try {
            $product = $products->find($id);

            if ($product === null) {
                return response()->json(['message' => 'Product not found.'], 404);
            }

            return response()->json($product);
        } catch (QueryException $exception) {
            return $this->databaseError($exception);
        }
    }

    public function store(Request $request, ProductService $products): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'brand' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'mrp' => ['required', 'integer', 'gte:price'],
            'rating' => ['required', 'numeric', 'between:0,5'],
            'reviews' => ['required', 'integer', 'min:0'],
            'badge' => ['required', 'string', 'max:255'],
            'image' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'highlights' => ['required', 'array'],
            'highlights.*' => ['required', 'string'],
            'delivery' => ['required', 'string', 'max:255'],
        ]);

        try {
            $product = $products->create($validated);

            return response()->json([
                'message' => 'Product created successfully.',
                'data' => $product,
            ], 201);
        } catch (QueryException $exception) {
            return $this->databaseError($exception);
        }
    }

    private function databaseError(QueryException $exception): JsonResponse
    {
        report($exception);

        return response()->json([
            'message' => 'A database error occurred while processing the product request.',
        ], 500);
    }
}
