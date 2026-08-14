<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use App\Helpers\ArrayHelper;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\systhaecommerce\Http\Controllers\API\ApiCookieController;
use Systha\Jwellery\Domains\Shared\Models\GiftCard;



class ApiCartController extends ApiCookieController
{

    /**
     * Adding product(s) to cart
     *
     * @param Request $request
     * @param string $cartDetails
     * @return void
     */
    public function addToCart(Request $request, $cartDetails)
    {
        $cartDetails = json_decode($cartDetails, true);
        $inventory = Inventory::find($cartDetails['inventoryId']);
        if ($inventory->available < $cartDetails['quantity']) {
            return response(['message' => 'Quantity not available!'], 422);
        }
        if ($cartDetails['quantity'] == 0) {
            return response(['message' => 'Quantity is too low to add to cart!'], 422);
        }
        $updateCart = [[
            "inventory_id" => $inventory['id'],
            "quantity" => $cartDetails['quantity']
        ]];
        $inventory->inv_hold += $cartDetails['quantity'];
        $inventory->update();
        if (isset($_COOKIE['cart'])) {
            $cart =  $this->updateCookie($inventory['id'], $cartDetails['quantity'], 'cart');
            $addCart = $this->setCookie($request, 'cart', json_encode($cart));

            return response($this->getCookie(request(), 'cart'))->cookie($addCart);
        } else {
            $cart = $this->setCookie($request, 'cart', json_encode($updateCart));
            return response($this->getCookie(request(), 'cart'))->cookie($cart);
        }

    }


    public function addToCartWithDataParam(Request $request)
    {
        $cookiestring = $request[array_keys($request->all())[0]];
        // $jsonstring = array_keys($request->all())[0] . "[" . array_keys(array_values($request->all())[0])[0] . "]}";
        $cartDetails = json_decode($cookiestring, true);
        $inventory = Inventory::find($cartDetails['inventoryId']);
        if ($inventory->available < (int) $cartDetails['quantity']) {
            return response(['message' => 'Quantity not available!'], 422);
        }
        if ($cartDetails['quantity'] == 0) {
            return response(['message' => 'Quantity is too low to add to cart!'], 422);
        }
        $updateCart = [[
            "inventory_id" => $inventory['id'],
            "quantity" => $cartDetails['quantity']
        ]];

        if (isset($_COOKIE['cart'])) {
            $cart =  $this->updateCookie($inventory['id'], $cartDetails['quantity'], 'cart');
            $addCart = $this->setCookie($request, 'cart', json_encode($cart));

            return response($this->getCookie(request(), 'cart'))->cookie($addCart);
        } else {
            $cart = $this->setCookie($request, 'cart', json_encode($updateCart));
            $inventory->inv_hold += $cartDetails['quantity'];
            $inventory->update();
            return response($this->getCookie(request(), 'cart'))->cookie($cart);
        }
    }

    public function setCouponCookie(Request $request)
    {
        // dd($request->all());
        // $coupon = json_decode($couponDetail, true);
        // if (isset($_COOKIE['coupon'])) {
        //     $x = $this->getCookie(request(), 'coupon');
        //     $cdata = json_decode($x);
        //     foreach($cdata as $key => $value){
        //         // dd($value->coupon_code);
        //         if($value->coupon_code == $request->code){
        //             return response(['message' => 'Coupon already applied!'], 500);
        //         }else{
        //             $c = $this->setCookie($request, 'coupon', json_encode([['coupon_code' => $request->code]]));
        //             return response(['data' => $this->getCookie(request(), 'coupon'), 'code' => $request->code], 200)->cookie($c);
        //         }
        //     }
        // }else{
            $c = $this->setCookie($request, 'coupon', json_encode(['coupon_code' => $request->code]));
            return response()->json(['data' => $request->code], 200)->cookie($c);
        // }
    }

    public function setGiftCardCookie(Request $request, GiftCard $giftcard, $amount)
    {
        $gc = $this->setCookie($request, 'giftcard', json_encode(['id' => $giftcard->id, 'code' => $giftcard->vc_code, 'amount' => $amount]));
        return response()->json(['data' => $giftcard], 200)->cookie($gc);
    }
    /**
     * Retrieve cart data
     *
     * @param Request $request
     * @return void
     */
    public function getCart(Request $request)
    {
        $inventories = $this->cartDetails($request);
        return response($inventories);
    }


    public function loadCart(Request $request, $inventoriesId)
    {
        return response($inventoriesId);
        $inventories = Inventory::whereIn('id', $inventoriesId);
    }



    public function cartDetails(Request $request)
    {
        if (isset($_COOKIE['cart'])) {
            $cookies = json_decode($this->getCookie($request, 'cart'), true);
            $inventoriesId = [];
            $reqQuantity = [];
            $inventories = [];
            $unavailable = [];
            foreach ($cookies as $cookie) {
                array_push($inventoriesId, $cookie['inventory_id']);
                array_push($reqQuantity, $cookie['quantity']);
            }
            foreach ($inventoriesId as $key => $id) {
                $inventory = Inventory::where('id', $id)->first();
                if ($inventory->available >= (int)$reqQuantity[$key]) {
                    array_push($inventories, $inventory);
                } else {
                    unset($reqQuantity[$key]);
                    array_push($unavailable, ['message' => $inventory->product->name . ' is out of stock.<br> So it is removed from your cart.']);
                }
            }
            foreach ($inventories as $key => $inventory) {
                $inventories[$key]['reqQuantity'] = $reqQuantity[$key];
                $inventories[$key]['image'] = $inventory->product->thumbnail;
            }
            return ['inventories' => $inventories, 'unavailable' => $unavailable];
        }
    }


    public function removeCart($invId)
    {

        $inv = Inventory::where('id', $invId)->first();
        $cart = $this->removeFromCookie($inv, 'cart');
        $addCart = $this->setCookie(request(), 'cart', json_encode($cart));
        return response($this->getCookie(request(), 'cart'))->cookie($addCart);
    }



    public function validateQuantity(Request $request)
    {
        $formatedData = ArrayHelper::lvl1_formatter($request->all());
        $error_array = [];
        foreach ($formatedData as $dindex => $cart_inv) {
            $inv = Inventory::where(['id' => $cart_inv['inventory'], 'is_deleted' => 0])->first();
            if ($inv['available'] < $cart_inv['qnty'] || $cart_inv['qnty'] == 0) {
                $error_array[] = $cart_inv;
            }
        }
        if (count($error_array)) {
            return response(['error' => $error_array], 400);
        }
        return response('success');
    }



    public function updateCart(Request $request, $cartDetails)
    {
        $cartDetails = json_decode($cartDetails, true);
        $updateCart = [[
            "inventory_id" => $cartDetails['id'],
            "quantity" => $cartDetails['quantity']
        ]];
        $replace = false;
        if ($cartDetails['replace']) {
            $replace = true;
        }
        $inventory = Inventory::find($cartDetails['id']);
        if ($inventory->available < $cartDetails['quantity']) {
            return response(['message' => 'Quantity not available!'], 422);
        }
        if (isset($_COOKIE['cart'])) {
            $cart =  $this->updateCookie($cartDetails['id'], $cartDetails['quantity'], 'cart', $replace);
            $addCart = $this->setCookie($request, 'cart', json_encode($cart));
            return response($this->getCookie(request(), 'cart'))->cookie($addCart);
        } else {
            $cart = $this->setCookie($request, 'cart', json_encode($updateCart));
            return response($this->getCookie(request(), 'cart'))->cookie($cart);
        }
    }



    public function clearCart()
    {
        $this->clearCookie('cart');
    }
    public function clearCoupon()
    {
        $this->clearCookie('coupon');
    }


    // public function rebuyOrder(Request $request, Order $order)
    // {
    //     $cart_items = [];
    //     foreach ($order->items as $key => $item) {
    //         $cart_items[$key] = [
    //             'inventoryId' => $item->inventory_id,
    //             'productId' => $item->inventory->product_id,
    //             'quantity' => $item->quantity,
    //             'arr' => $item->inventory->variants,
    //         ];
    //     }
    //     if (is_null($cart_items)) return response(['message' => 'Items not found!'], 500);
    //     return response(['items' => $cart_items], 200);
    // }
}
