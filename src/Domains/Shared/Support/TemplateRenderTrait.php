<?php

namespace Systha\Jwellery\Domains\Shared\Support;

trait TemplateRenderTrait
{
    protected function renderTemplate(string $view, array $data = []): string
    {
        return view($view, $data)->render();
    }
}
