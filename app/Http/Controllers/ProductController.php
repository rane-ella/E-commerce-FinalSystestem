<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

use Illuminate\Pagination\LengthAwarePaginator;

class ProductController extends Controller
{
    // Show all products
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $products = $query->paginate(12);
        
        // If no products in DB, provide dummy data for visualization
        if ($products->isEmpty()) {
            $dummyItems = collect([
                (object) [
                    'id' => 1,
                    'name' => 'Matte Lipstick',
                    'price' => 25.00,
                    'category' => (object) ['name' => 'Makeup'],
                    'image' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-1.2.1&auto=format&fit=crop&w=687&q=80'
                ],
                (object) [
                    'id' => 2,
                    'name' => 'Eyeshadow Palette',
                    'price' => 45.00,
                    'category' => (object) ['name' => 'Makeup'],
                    'image' => 'https://images.unsplash.com/photo-1512496015851-a90fb38ba796?ixlib=rb-1.2.1&auto=format&fit=crop&w=735&q=80'
                ],
                (object) [
                    'id' => 3,
                    'name' => 'Hydrating Serum',
                    'price' => 35.00,
                    'category' => (object) ['name' => 'Skincare'],
                    'image' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-1.2.1&auto=format&fit=crop&w=687&q=80'
                ],
            ]);

            $products = new LengthAwarePaginator(
                $dummyItems,
                $dummyItems->count(),
                12,
                1,
                ['path' => request()->url()]
            );
        }
        return view('products.index', compact('products'));
    }

    // Show product details
    public function show(Product $product)
    {
        // Eager load category to prevent N+1 and ensure relationship is available
        $product->load('category');
        
        return view('products.show', compact('product'));
    }

    // Show create form
    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    // Store product
    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
        ]);

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully!');
    }

    // Show edit form
    public function edit(Product $product)
    {
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    // Update product
    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
        ]);

        $product->update($data);

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully!');
    }

    // Delete product
    public function destroy(Product $product)
    {
        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully!');
    }
}
