<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('id')
            ->get(['id', 'name', 'icon', 'slug', 'description']);

        return response()->json($categories);
    }
}
