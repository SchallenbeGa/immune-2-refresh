<?php

namespace App\Services\Dropshipping;

class AliExpressService
{
    /**
     * Search for products on AliExpress (Mocked).
     */
    public function search(string $query, int $page = 1): array
    {
        // In production, we would call the AliExpress API here.
        // For now, we return high-quality mock data tied to the query.

        $mockProducts = [];
        for ($i = 0; $i < 12; $i++) {
            $id = rand(1000000, 9999999);
            $price = rand(10, 100) + 0.99;
            $mockProducts[] = [
                'external_id' => (string) $id,
                'name' => ucfirst($query).' '.$this->getRandomAdjective().' Item #'.($i + 1),
                'price' => $price, // Supplier price
                'description' => "This is a high-quality {$query} sourced directly from verified suppliers. Shipping available worldwide by ePacket.",
                'image' => "https://picsum.photos/seed/{$id}/300/300",
                'supplier_url' => "https://aliexpress.com/item/{$id}.html",
                'category' => 'General',
                'shipping_cost' => rand(0, 5),
            ];
        }

        return [
            'total_results' => 1000,
            'current_page' => $page,
            'products' => $mockProducts,
        ];
    }

    /**
     * Get details for a specific product ID (Mocked).
     */
    public function getProductDetails(string $externalId)
    {
        return [
            'external_id' => $externalId,
            'name' => 'Imported AliExpress Product #'.$externalId,
            'price' => 25.99,
            'description' => 'Detailed description of the product via API.',
            'images' => [
                "https://picsum.photos/seed/{$externalId}/400/400",
                "https://picsum.photos/seed/{$externalId}2/400/400",
            ],
            'supplier_url' => "https://aliexpress.com/item/{$externalId}.html",
        ];
    }

    private function getRandomAdjective()
    {
        $adjectives = ['Premium', 'Luxury', 'Essential', 'Modern', 'Classic', 'Durable', 'Smart', 'Eco-friendly'];

        return $adjectives[array_rand($adjectives)];
    }
}
