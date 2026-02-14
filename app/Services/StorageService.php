<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Serviço de storage (S3 real ou simulado).
 * Em ambiente local/teste usa disco local e URL simulada.
 */
class StorageService
{
    public function __construct(
        private readonly \Illuminate\Contracts\Filesystem\Filesystem $disk
    ) {}

    public function putProductImage(int $productId, UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = sprintf('products/%d/%s.%s', $productId, Str::uuid(), $extension);

        $path = $this->disk->putFileAs(
            dirname($filename),
            $file,
            basename($filename),
            'public'
        );

        $url = $this->getUrl($path);
        Log::info('Product image uploaded', ['product_id' => $productId, 'path' => $path]);

        return $url;
    }

    private function getUrl(string $path): string
    {
        if (config('filesystems.default') === 's3' && config('filesystems.disks.s3.bucket')) {
            return $this->disk->url($path);
        }

        return url('storage/'.$path);
    }
}
