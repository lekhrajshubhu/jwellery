<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use Systha\Jwellery\Domains\Shared\Models\Inventory;

class ApiCookieController extends Controller
{
    public function setCookie(Request $request, $name, $value)
    {
        $minutes = 525600;
        return cookie($name, $value, $minutes);
    }
    public function resetCookie()
    {
        $cookie = $this->getCookie(request(), 'cart');
        $this->setCookie(request(), 'cart', $cookie);
    }
    public function getCookie(Request $request, $name)
    {
        return $request->cookie($name);
    }

    public function clearCookie($cookie)
    {
        return Cookie::queue(Cookie::forget($cookie));
    }

    public function removeFromCookie(Inventory $inventory, $cookie)
    {
        $cookieJSON = $this->getCookie(request(), $cookie);
        if (!$cookieJSON) {
            throw new \Exception("Cookie $cookie doesn't exists!");
        }
        $cookieData = json_decode($cookieJSON, true);
        foreach ($cookieData as $key => $value) {
            if ($value['inventory_id'] == $inventory->id) {
                if (!is_null($inventory->inv_hold) || ($inventory->inv_hold !== 0)) {
                    $inventory->inv_hold -= (int)$value["quantity"];
                    $inventory->update();
                }
            }
        }
        $updatedCart = array_filter($cookieData, function ($cookieArray) use ($inventory) {
            return (int)$cookieArray['inventory_id'] !== $inventory->id;
        });
        // dd($updatedCart);
        return $updatedCart;
    }

    public function updateCookie(int $inventory, int $quantity, $cookie, $replace = false)
    {
        $inv = Inventory::find($inventory);
        $cookieJSON = $this->getCookie(request(), $cookie);
        if (!$cookieJSON) {
            throw new \Exception("Cookie $cookie doesn't exists!");
        }
        $cookieData = json_decode($cookieJSON, true);
        foreach ($cookieData as $key => $value) {
            if ($value['inventory_id'] == $inventory) {
                if (!is_null($inv->inv_hold || $inv->inv_hold !== 0)) {
                    if ($quantity < $value['quantity']) {
                        $inv->inv_hold -= ((int)$value['quantity'] - $quantity);
                    }
                    if ($quantity > $value['quantity']) {
                        $inv->inv_hold += ($quantity - (int)$value['quantity']);
                    }
                    $inv->update();
                }
            }
        }
        $updatedCart = array_map(function ($cookieArray) use ($inventory, $quantity, $replace) {
            if ((int)$cookieArray['inventory_id'] === $inventory) {
                if ($replace) {
                    $cookieArray['quantity'] = $quantity;
                } else {
                    $cookieArray['quantity'] += $quantity;
                }
            }
            return $cookieArray;
        }, $cookieData);
        if (!collect($updatedCart)->pluck('inventory_id')->contains($inventory)) {
            array_push($updatedCart, ["inventory_id" => $inventory, "quantity" => $quantity]);
        }
        // $this->setCookie(request(), 'cart', json_encode($cookieData));
        return $updatedCart;
    }
}
