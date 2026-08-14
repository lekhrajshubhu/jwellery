<?php

namespace Systha\Jwellery\Domains\Shared\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class VendorCollection extends ResourceCollection
{
    public $collects = VendorResource::class;

    /**
     * @param  Request  $request
     * @return array<int, mixed>
     */
    public function toArray($request): array
    {
        return [
            'data' => VendorResource::collection($this->collection)->resolve($request),
        ];
    }
}
