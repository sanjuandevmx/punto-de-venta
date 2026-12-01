<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        $this->authorize('products.view');

        return Inertia::render('products/Index', [
            'products' => Product::with('stock')
                ->latest()
                ->get()
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'unit' => $product->unit,
                    'cost' => $product->cost,
                    'price' => $product->price,
                    'active' => $product->active,
                    'stock' => isset($product->stock) ? $product->stock->quantity : 0,
                ])
                ->all(),
        ]);
    }

    /**
     * Search products for the purchase form without loading the whole catalog.
     */
    public function search(Request $request): JsonResponse
    {
        $this->authorize('purchases.create');

        return $this->searchResponse($request);
    }

    /**
     * Search products for the point-of-sale cart.
     */
    public function searchForSale(Request $request): JsonResponse
    {
        $this->authorize('sales.create');

        return $this->searchResponse($request);
    }

    /**
     * Search products for the pre-order cart.
     */
    public function searchForPreOrder(Request $request): JsonResponse
    {
        $this->authorize('preorders.create');

        return $this->searchResponse($request);
    }

    private function searchResponse(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        $fields = $this->searchFields();

        $query = Product::query()
            ->where('active', true)
            ->with('stock');

        if ($term !== '') {
            $query->where(function ($query) use ($term, $fields): void {
                foreach ($fields as $field) {
                    $query->orWhere($field, 'like', '%'.$term.'%');
                }
            });
        }

        $products = $query
            ->orderBy('name')
            ->limit((int) config('pos.product_search_limit', 20))
            ->get();

        return response()->json([
            'products' => $products
                ->map(fn (Product $product): array => $this->searchPayload($product))
                ->all(),
            'fields' => config('pos.product_search_fields', []),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('products.create');

        return Inertia::render('products/Create');
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->createProduct($request);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Producto creado correctamente.')]);

        return to_route('products.index');
    }

    /**
     * Create a product from the purchase form and return it for auto-selection.
     */
    public function quickStore(StoreProductRequest $request): JsonResponse
    {
        $product = $this->createProduct($request);

        return response()->json([
            'product' => $this->searchPayload($product->load('stock')),
        ], 201);
    }

    public function edit(Product $product): Response
    {
        $this->authorize('products.update');

        return Inertia::render('products/Edit', [
            'product' => $product,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->fill($request->validated())->save();

        AuditLog::record('product.updated', 'products', $product, [
            'changed' => array_keys($product->getChanges()),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Producto actualizado correctamente.')]);

        return to_route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('products.update');

        $product->update(['active' => false]);

        AuditLog::record('product.deactivated', 'products', $product);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Producto desactivado correctamente.')]);

        return to_route('products.index');
    }

    private function createProduct(StoreProductRequest $request): Product
    {
        $product = Product::create([
            ...$request->validated(),
            'cost' => $request->input('cost') ?? 0,
            'price' => $request->input('price') ?? $request->input('cost') ?? 0,
            'active' => $request->boolean('active', true),
        ]);

        AuditLog::record('product.created', 'products', $product);

        return $product;
    }

    /**
     * @return array<int, string>
     */
    private function searchFields(): array
    {
        $fields = config('pos.product_search_fields', []);

        if (! is_array($fields)) {
            return [];
        }

        return array_map('strval', array_keys($fields));
    }

    /**
     * @return array<string, mixed>
     */
    private function searchPayload(Product $product): array
    {
        $searchFields = [];

        foreach ($this->searchFields() as $field) {
            $searchFields[$field] = $product->getAttribute($field);
        }

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'description' => $product->description,
            'unit' => $product->unit,
            'cost' => $product->cost,
            'price' => $product->price,
            'stock' => isset($product->stock) ? $product->stock->quantity : 0,
            'search_fields' => $searchFields,
        ];
    }
}
