<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class PublicProductController extends Controller
{
    /**
     * Public, unauthenticated catalogue of every category's products,
     * with display specs parsed out of the product description field.
     * Consumed by the Drakkon storefront's pricing cards.
     */
    public function index(): JsonResponse
    {
        $categories = Category::with(['products' => function ($query) {
            $query->orderBy('sort');
        }])->get();

        $result = [];

        foreach ($categories as $category) {
            $result[$category->slug] = $category->products->map(function ($product) {
                return [
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => (string) $product->price()->formatted->price,
                    'in_stock' => $product->stock !== 0,
                    'launched' => $product->drakkon_status === 'available',
                    'infra' => $product->infraType?->name,
                    'featured' => (bool) $product->drakkon_featured,
                    'specs' => $this->parseSpecs($product->description),
                ];
            })->values();
        }

        return response()->json($result);
    }

    /**
     * Turns a product's rich-text description into structured "Label: Value"
     * spec rows. Falls back to plain prose (specs empty) if no colon-separated
     * lines are found.
     */
    private function parseSpecs(?string $rawDescription): array
    {
        if (! $rawDescription) {
            return [];
        }

        // Convert HTML block breaks into real newlines before stripping tags,
        // otherwise separate lines get squashed together with no separator.
        $normalized = preg_replace('/<br\s*\/?>|<\/p>|<\/div>|<\/li>/i', "\n", $rawDescription);
        $plainText = trim(strip_tags($normalized));

        $specs = [];
        $lines = preg_split('/\r\n|\r|\n/', $plainText);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line !== '' && str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $specs[] = ['key' => trim($key), 'value' => trim($value)];
            }
        }

        return $specs;
    }
}
