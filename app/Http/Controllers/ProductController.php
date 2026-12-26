<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\StockLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category:id,name');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%")
                  ->orWhere('hsn_code', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('current_stock', '<=', 'low_stock_alert_qty');
        }

        $products = $query->orderBy('name')->paginate(25)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        Gate::authorize('is-owner');

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request, StockLedgerService $stock)
    {
        Gate::authorize('is-owner');

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:64|unique:products,sku',
            'barcode' => 'nullable|string|max:64',
            'hsn_code' => 'required|string|max:8',
            'gst_rate' => 'required|numeric|in:0,5,12,18,28',
            'base_unit' => 'required|string|max:20',
            'secondary_unit' => 'nullable|string|max:20',
            'conversion_factor' => 'nullable|numeric|min:0.001',
            'purchase_price' => 'required|numeric|min:0',
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'is_tax_inclusive' => 'sometimes|boolean',
            'opening_stock' => 'nullable|numeric|min:0',
            'low_stock_alert_qty' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request, $stock) {
            $openingStock = (float) ($validated['opening_stock'] ?? 0);

            $product = Product::create([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'sku' => strtoupper(trim($validated['sku'])),
                'barcode' => $validated['barcode'] ? trim($validated['barcode']) : null,
                'hsn_code' => trim($validated['hsn_code']),
                'gst_rate' => $validated['gst_rate'],
                'base_unit' => $validated['base_unit'],
                'secondary_unit' => $validated['secondary_unit'] ?: null,
                'conversion_factor' => $validated['secondary_unit'] ? (float) ($validated['conversion_factor'] ?: 1) : 1.000,
                'purchase_price' => $validated['purchase_price'],
                'retail_price' => $validated['retail_price'],
                'wholesale_price' => $validated['wholesale_price'],
                'is_tax_inclusive' => $request->boolean('is_tax_inclusive', true),
                'current_stock' => 0.000,
                'low_stock_alert_qty' => $validated['low_stock_alert_qty'],
                'is_active' => true,
            ]);

            if ($openingStock > 0) {
                $stock->record(
                    $product->id,
                    'adjustment',
                    $openingStock,
                    Product::class,
                    $product->id,
                    'Opening stock entry'
                );
            }
        });

        return redirect()->route('products.index')->with('success', 'Product created successfully.');
    }

    public function edit(Product $product)
    {
        Gate::authorize('is-owner');

        $categories = Category::where('is_active', true)->orderBy('name')->get();
        return view('products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        Gate::authorize('is-owner');

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:64|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:64',
            'hsn_code' => 'required|string|max:8',
            'gst_rate' => 'required|numeric|in:0,5,12,18,28',
            'base_unit' => 'required|string|max:20',
            'secondary_unit' => 'nullable|string|max:20',
            'conversion_factor' => 'nullable|numeric|min:0.001',
            'purchase_price' => 'required|numeric|min:0',
            'retail_price' => 'required|numeric|min:0',
            'wholesale_price' => 'required|numeric|min:0',
            'is_tax_inclusive' => 'sometimes|boolean',
            'low_stock_alert_qty' => 'required|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'sku' => strtoupper(trim($validated['sku'])),
            'barcode' => $validated['barcode'] ? trim($validated['barcode']) : null,
            'hsn_code' => trim($validated['hsn_code']),
            'gst_rate' => $validated['gst_rate'],
            'base_unit' => $validated['base_unit'],
            'secondary_unit' => $validated['secondary_unit'] ?: null,
            'conversion_factor' => $validated['secondary_unit'] ? (float) ($validated['conversion_factor'] ?: 1) : 1.000,
            'purchase_price' => $validated['purchase_price'],
            'retail_price' => $validated['retail_price'],
            'wholesale_price' => $validated['wholesale_price'],
            'is_tax_inclusive' => $request->boolean('is_tax_inclusive', true),
            'low_stock_alert_qty' => $validated['low_stock_alert_qty'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        Gate::authorize('is-owner');

        $product->update(['is_active' => false]);

        return back()->with('success', 'Product deactivated.');
    }
}