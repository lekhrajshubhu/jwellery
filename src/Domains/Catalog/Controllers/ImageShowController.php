<?php

namespace Systha\Jwellery\Domains\Catalog\Controllers;

use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageShowController extends Controller
{
    public function show(string $folder_name, string $file_name): BinaryFileResponse
    {
        $folder_name = trim($folder_name, '/');
        $file_name = trim($file_name);

        if ($folder_name === '' || $file_name === '') {
            return response()->file(public_path('/images/noimage.png'));
        }

        $relativePath = match ($folder_name) {
            'product' => 'product/thumbnail/'.$file_name,
            'inventory' => 'product/inventory/thumbnail/'.$file_name,
            default => $folder_name.'/'.$file_name,
        };

        $fullPath = storage_path('app/public/'.$relativePath);

        if (file_exists($fullPath)) {
            return response()->file($fullPath);
        }

        return response()->file(public_path('/images/noimage.png'));
    }

    public function noimage(): BinaryFileResponse
    {
        return response()->file(public_path('/images/noimage.png'));
    }
}
