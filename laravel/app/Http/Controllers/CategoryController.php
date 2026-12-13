<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = Category::availableFor($request->user()->id)
            ->when(
                in_array($request->query('type'), ['income', 'expense'], true),
                fn ($q) => $q->where('type', $request->query('type'))
            )
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }
}
