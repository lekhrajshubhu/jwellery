<?php

use Illuminate\Database\Eloquent\Model;
use Systha\Jwellery\Domains\Shared\Models\DefaultCompany;
use Systha\Jwellery\Domains\Shared\Models\VendorDefault;

if (! function_exists('default_company')) {
    function default_company(?string $property = null, mixed $default = null): mixed
    {
        if ($property === null || $property === '') {
            return $default;
        }

        $value = DefaultCompany::query()
            ->where('property', $property)
            ->where('is_deleted', 0)
            ->value('value');

        return $value ?? $default;
    }
}

if (! function_exists('getVendorDefault')) {
    function getVendorDefault(?string $property = null, mixed $default = null, ?int $vendorId = null): mixed
    {
        if ($property === null || $property === '') {
            return $default;
        }

        $query = VendorDefault::query()
            ->where('property', $property)
            ->where('is_deleted', 0);

        if ($vendorId !== null) {
            $query->where('vendor_id', $vendorId);
        } elseif (request()?->filled('vendor_id')) {
            $query->where('vendor_id', request()->integer('vendor_id'));
        }

        $value = $query->value('value');

        return $value ?? default_company($property, $default);
    }
}

if (! function_exists('getDefault')) {
    function getDefault(?string $property = null, mixed $default = null): mixed
    {
        return default_company($property, $default);
    }
}

if (! function_exists('save_update')) {
    /**
     * Update an Eloquent model instance with the provided data and persist it.
     *
     * @param  Model|object|null  $model
     * @param  array<string, mixed>  $data
     * @return Model|object|null
     */
    function save_update(object|null $model, array $data): object|null
    {
        if (! $model instanceof Model) {
            if (is_object($model) && method_exists($model, 'fill') && method_exists($model, 'save')) {
                $model->fill($data);
                $model->save();

                return $model;
            }

            return $model;
        }

        $model->fill($data);
        $model->save();

        return $model;
    }
}
