<?php

namespace Systha\Jwellery\Domains\Shared\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Systha\Jwellery\Domains\Shared\Models\Contact;

class ContactProfileResource extends JsonResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        /** @var Contact $contact */
        $contact = $this->resource;
        $contact->loadMissing('user');

        $user = $contact->user;
        $primaryAddress = $user?->address;

        $profile = [
            'id' => $contact->id,
            'name' => $contact->fname . ' ' . $contact->mname . ' ' . $contact->lname,
            'email' => $contact->email,
            'phone' => $contact->phone_no,
            'role' => $contact->table == 'vendors' ? 'admin' : 'store-shop',
            'tax_id' => null,
            'user' => null,
            'address' => $primaryAddress ? $this->formatAddress($primaryAddress) : null,
            // 'addresses' => $primaryAddress ? [
            //     $this->formatAddress($primaryAddress),
            // ] : [],
        ];

        if ($user === null) {
            return $profile;
        }

        $profile['user'] = match ($contact->table) {
            'clients' => [
                'id' => $user->id,
                'store_name' => $user->company_name,
                'store_type' => $user->store_type,
                'on_account' => $user->payment_type === 'on_account' ? true : false,
            ],
            'vendors' => [
                'id' => $user->id,
                'name' => $user->name,
                'logo' => $user->profile_pic,
            ],
            default => [
                'id' => $user->id,
            ],
        };

        return $profile;
    }

    /**
     * @param  mixed  $address
     * @return array<string, mixed>|null
     */
    protected function formatAddress(mixed $address): ?array
    {
        if (! $address) {
            return null;
        }

        return [
            'id' => $address->id,
            'add1' => $address->add1,
            'add2' => $address->add2,
            'city' => $address->county,
            'state' => $address->state,
            'zip' => $address->zip,
            'country' => $address->country,
            'lat' => $address->lat,
            'lng' => $address->lon,
        ];
    }
}
