<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Shop\Catalog;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\Variant;

/**
 * Zdjęcia produktów: plik przesłany z panelu (zwalidowany regułami rules() PRZED dekodowaniem — typ, rozmiar pliku,
 * wymiary, czyli ochrona przed „bombami dekompresji”) dekoduje intervention/image na sterowniku GD (bez Imagicka i jego
 * dekoderów PDF/SVG), obraca według EXIF i koduje na nowo do WebP w szerokościach CatalogSettings::imageWidths() bez
 * powiększania. Ponowne kodowanie usuwa EXIF (także GPS) i wszystko, co oryginał niósł poza obrazem; oryginał nie jest
 * zapisywany. Zdjęć z adresów URL nie ma (SSRF). Pliki leżą na dysku publicznym pod `<katalog>/<token produktu>/<losowy
 * klucz>-<szerokość>.webp`.
 */
final readonly class ProductImages
{
    /** Typy plików przyjmowane z panelu. */
    public const array MIMES = ['jpg', 'jpeg', 'png', 'webp'];

    public const string EXTENSION = 'webp';

    public function __construct(
        private CatalogSettings $settings,
        private FilesystemFactory $filesystems,
        private ConnectionInterface $database,
    ) {}

    /**
     * Reguły walidacji pliku zdjęcia (Form Request panelu) — sprawdzane przed store().
     *
     * @return list<string>
     */
    public function rules(): array
    {
        $min = $this->settings->imageMinDimension();
        $max = $this->settings->imageMaxDimension();

        return [
            'required',
            'file',
            'image:allow_svg=false',
            'mimes:' . implode(',', self::MIMES),
            'max:' . $this->settings->imageMaxKilobytes(),
            "dimensions:min_width={$min},min_height={$min},max_width={$max},max_height={$max}",
        ];
    }

    /**
     * Zapisuje zdjęcie na końcu galerii produktu (opcjonalnie zdjęcie wariantu) i zwraca jego rekord.
     *
     * @param array<string, string> $alt tekst alternatywny w językach sklepu
     */
    public function store(Product $product, UploadedFile $file, ?Variant $variant = null, array $alt = []): ProductImage
    {
        $image = (new ImageManager(Driver::class, autoOrientation: true, decodeAnimation: false, strip: true))->decodePath($file->getRealPath());
        $path = $this->settings->imageDirectory() . '/' . $product->token . '/' . Str::lower(Str::random(32));
        $written = [];

        try {
            foreach ($this->settings->imageWidths() as $width) {
                $target = self::filePath($path, $width);
                $encoded = (clone $image)->scaleDown(width: $width)->encode(new WebpEncoder(quality: $this->settings->imageQuality(), strip: true));
                $this->disk()->put($target, $encoded->toString(), 'public');
                $written[] = $target;
            }

            return $this->database->transaction(static function () use ($file, $product, $variant, $path, $image, $alt): ProductImage {
                $record = (new ProductImage())->forceFill([
                    'name' => Str::limit($file->getClientOriginalName(), 250, ''),
                    Product::FOREIGN_KEY => $product->id,
                    Variant::FOREIGN_KEY => $variant?->id,
                    ProductImage::PATH => $path,
                    ProductImage::WIDTH => $image->width(),
                    ProductImage::HEIGHT => $image->height(),
                    'sort_order' => self::nextSortOrder($product),
                    'json_i18n' => $alt === [] ? null : $alt,
                ]);
                $record->save();

                return $record;
            });
        } catch (\Throwable $exception) {
            $this->disk()->delete($written);

            throw $exception;
        }
    }

    /**
     * Usuwa rekord zdjęcia i jego pliki.
     */
    public function delete(ProductImage $image): void
    {
        $this->database->transaction(static fn() => $image->delete());
        $this->disk()->delete(array_map(static fn(int $width): string => self::filePath($image->path, $width), $this->settings->imageWidths()));
    }

    /**
     * Publiczny adres pliku zdjęcia w najmniejszej szerokości nie mniejszej niż $width (największej, gdy żadna).
     */
    public function url(ProductImage $image, int $width): string
    {
        $widths = $this->settings->imageWidths();
        $chosen = array_find($widths, static fn(int $candidate): bool => $candidate >= $width) ?? $widths[array_key_last($widths)];

        return $this->disk()->url(self::filePath($image->path, $chosen));
    }

    /**
     * Atrybut `srcset` zdjęcia: wszystkie szerokości plików.
     */
    public function srcset(ProductImage $image): string
    {
        return implode(', ', array_map(fn(int $width): string => $this->disk()->url(self::filePath($image->path, $width)) . " {$width}w", $this->settings->imageWidths()));
    }

    private static function nextSortOrder(Product $product): int
    {
        $last = ProductImage::query()->where(Product::FOREIGN_KEY, $product->id)->max('sort_order');

        return (is_numeric($last) ? (int) $last : 0) + 1;
    }

    private static function filePath(string $path, int $width): string
    {
        return "{$path}-{$width}." . self::EXTENSION;
    }

    private function disk(): FilesystemAdapter
    {
        $disk = $this->filesystems->disk($this->settings->imageDisk());

        return $disk instanceof FilesystemAdapter ? $disk : throw new \LogicException('Dysk zdjęć sklepu nie ma publicznych adresów: ' . $this->settings->imageDisk());
    }
}
