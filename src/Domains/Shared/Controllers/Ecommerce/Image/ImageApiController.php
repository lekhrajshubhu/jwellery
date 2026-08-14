<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Image;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Systha\Jwellery\Domains\Shared\Models\EcommFile;

class ImageApiController extends Controller
{
    public function show(?string $folderName = null, ?string $fileName = null): Response
    {
        $folderName = is_string($folderName) ? trim($folderName, '/') : '';
        $fileName = is_string($fileName) ? trim($fileName) : '';

        if ($fileName === '') {
            return response()->file(public_path('/images/noimage.png'));
        }

        $relativePath = $folderName !== ''
            ? $folderName.'/'.$fileName
            : $fileName;

        $fullPath = storage_path('app/public/'.$relativePath);

        if (file_exists($fullPath)) {
            return response()->file($fullPath);
        }

        $file = EcommFile::query()
            ->where('file_name', $fileName)
            ->where('is_deleted', 0)
            ->first();

        if ($file instanceof EcommFile) {
            $resolvedPath = $file->storageRelativePath();

            if (is_string($resolvedPath) && $resolvedPath !== '') {
                $resolvedFullPath = storage_path('app/public/'.$resolvedPath);

                if (file_exists($resolvedFullPath)) {
                    return response()->file($resolvedFullPath);
                }
            }
        }

        return response()->file(public_path('/images/noimage.png'));
    }
}
