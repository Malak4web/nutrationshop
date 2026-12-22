<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class SyncStoreAssets extends Command
{
    protected $signature = 'store:sync-assets';

    protected $description = 'Download brand logo and product images locally from nutritionshop4me.com for instant loading.';

    public function handle(): int
    {
        File::ensureDirectoryExists(public_path('images/brand'));
        File::ensureDirectoryExists(public_path('images/catalog'));

        $this->info('Downloading brand logo...');
        $this->downloadFile(
            'https://nutritionshop4me.com/wp-content/uploads/2026/05/Untitled-1.png',
            public_path('images/brand/logo.png')
        );

        $this->info('Downloading category images...');
        foreach (Category::all() as $category) {
            if (! $category->image_url) {
                continue;
            }
            $ext = pathinfo(parse_url($category->image_url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg';
            $filename = "cat-{$category->slug}.{$ext}";
            $dest = public_path("images/catalog/{$filename}");

            if ($this->downloadFile($category->image_url, $dest)) {
                $category->update(['local_image' => "/images/catalog/{$filename}"]);
            }
        }

        $this->info('Downloading product images...');
        $products = Product::all();
        $bar = $this->output->createProgressBar($products->count());
        $bar->start();

        foreach ($products as $product) {
            $gallery = $product->gallery ?? [];
            $updatedGallery = [];

            foreach ($gallery as $index => $entry) {
                $remote = is_array($entry) ? ($entry['remote'] ?? null) : $entry;
                if (! $remote || ! str_starts_with($remote, 'http')) {
                    continue;
                }

                $ext = pathinfo(parse_url($remote, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION) ?: 'jpg';
                $filename = "prod-{$product->wp_id}-{$index}.{$ext}";
                $dest = public_path("images/catalog/{$filename}");
                $localPath = "/images/catalog/{$filename}";

                if ($this->downloadFile($remote, $dest)) {
                    $updatedGallery[] = ['local' => $localPath, 'remote' => $remote];
                } else {
                    $updatedGallery[] = ['local' => null, 'remote' => $remote];
                }
            }

            if (! empty($updatedGallery)) {
                $firstLocal = $updatedGallery[0]['local'] ?? $updatedGallery[0]['remote'];
                $product->update([
                    'primary_image' => $firstLocal,
                    'gallery' => $updatedGallery,
                ]);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('All brand & catalog assets synced!');

        return self::SUCCESS;
    }

    private function downloadFile(string $url, string $destination): bool
    {
        if (File::exists($destination) && File::size($destination) > 500) {
            return true;
        }

        try {
            $response = Http::withoutVerifying()
                ->timeout(15)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'])
                ->get($url);

            if ($response->successful() && strlen($response->body()) > 200) {
                File::put($destination, $response->body());

                return true;
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
