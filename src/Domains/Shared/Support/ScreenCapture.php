<?php

namespace Systha\Jwellery\Domains\Shared\Support;

class ScreenCapture
{
    public function load(mixed $viewTemplate): string
    {
        $directory = storage_path('app/jwellery');

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $path = $directory.'/'.uniqid('invoice_', true).'.pdf';
        file_put_contents($path, (string) $viewTemplate);

        return $path;
    }
}
