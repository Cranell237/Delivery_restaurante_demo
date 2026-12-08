<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imágenes demo (logo, portada y fotos de productos) guardadas en el repo,
 * en database/seeders/images/{slug-del-restaurante}/:
 *
 *   logo.svg                  → tenants.logo_path
 *   cover.jpg                 → tenants.cover_path
 *   products/{slug}.jpg       → products.image_path (slug del nombre del producto)
 *
 * Se copian al disco "public" (tenants/{id}/…), la misma ruta que usa el panel.
 * Idempotente: no pisa una imagen que el admin haya subido; solo rellena las
 * vacías o vuelve a copiar la suya si el archivo se perdió del disco.
 * Un restaurante que no existe en la BD se ignora.
 */
class DemoImagesSeeder extends Seeder
{
    private const SOURCE = __DIR__.'/images';

    public function run(): void
    {
        foreach (File::directories(self::SOURCE) as $dir) {
            $tenant = Tenant::where('slug', basename($dir))->first();

            if (! $tenant) {
                continue;
            }

            $this->attach($tenant, 'logo_path', "{$dir}/logo.svg", "tenants/{$tenant->id}/logo.svg");
            $this->attach($tenant, 'cover_path', "{$dir}/cover.jpg", "tenants/{$tenant->id}/cover.jpg");

            $products = Product::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->get()
                ->keyBy(fn (Product $product) => Str::slug($product->name));

            foreach (File::glob("{$dir}/products/*.jpg") as $file) {
                $product = $products->get(pathinfo($file, PATHINFO_FILENAME));

                if ($product) {
                    $this->attach($product, 'image_path', $file, "tenants/{$tenant->id}/products/".basename($file));
                }
            }
        }
    }

    private function attach(Tenant|Product $model, string $column, string $source, string $target): void
    {
        $current = $model->{$column};
        $disk = Storage::disk('public');

        if (! File::exists($source) || ($current && ($current !== $target || $disk->exists($target)))) {
            return;
        }

        $disk->put($target, File::get($source));
        $model->forceFill([$column => $target])->saveQuietly();
    }
}
