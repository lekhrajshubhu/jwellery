<?php

namespace Systha\Jwellery\Domains\Shared\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'company_id' => $this->company_id,
            'profile_pic' => $this->profile_pic,
            'menu_speciality' => $this->menu_speciality,
            'state' => $this->state,
            'is_deleted' => $this->is_deleted,
        ];
    }
}
