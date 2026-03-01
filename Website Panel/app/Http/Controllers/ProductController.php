<?php

namespace App\Http\Controllers;

use App\Models\VendorUsers;
use Google\Client as Google_Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function __construct()
    {
        if (!isset($_COOKIE['address_name'])) {
            Redirect::to('set-location')->send();
        }
    }

    public function productDetail($id)
    {
        $cart = session()->get('cart', []);
        return view('products.detail', ['id' => $id, 'cart' => $cart]);
    }

    public function productList($type, $id)
    {
        return view('products.list', ['type' => $type, 'id' => $id]);
    }

    /**
     * FIX: checkout.blade.php expects $id (uuid). We now always pass it safely.
     */
    public function cart()
    {
        $id = '';

        if (Auth::check()) {
            // Your other endpoints use VendorUsers->uuid for checkout/cart views
            $vendorUser = VendorUsers::where('email', Auth::user()->email)->first();
            $id = $vendorUser?->uuid ?? '';
        }

        return view('checkout.checkout', ['id' => $id]);
    }

    public function productListAll()
    {
        return view('products.list_arrivals');
    }

    public function addToCart(Request $request)
    {
        $req = $request->all();

        $id = $req['id'];
        $restaurant_id = $req['restaurant_id'];

        $cart = Session::get('cart', []);

        // Ensure structure exists
        if (!isset($cart['item']) || !is_array($cart['item'])) {
            $cart['item'] = [];
        }
        if (!isset($cart['item'][$restaurant_id]) || !is_array($cart['item'][$restaurant_id])) {
            $cart['item'][$restaurant_id] = [];
        }

        if (!empty($req['deliveryCharge'])) {
            $cart['deliverychargemain'] = $req['deliveryCharge'];
        }

        $cart['restaurant_latitude'] = $req['restaurant_latitude'] ?? null;
        $cart['restaurant_longitude'] = $req['restaurant_longitude'] ?? null;
        $cart['distanceType'] = $req['distanceType'] ?? 'km';
        $cart['isSelfDelivery'] = $req['isSelfDelivery'] ?? false;

        $deliveryChargemain = $_COOKIE['deliveryChargemain'] ?? null;
        $address_lat = $_COOKIE['address_lat'] ?? null;
        $address_lng = $_COOKIE['address_lng'] ?? null;
        $restaurant_latitude = $_COOKIE['restaurant_latitude'] ?? null;
        $restaurant_longitude = $_COOKIE['restaurant_longitude'] ?? null;

        $selfDelivery = $req['isSelfDelivery'] ?? false;

        if ($deliveryChargemain && $address_lat && $address_lng && $restaurant_latitude && $restaurant_longitude) {
            $deliveryChargemain = json_decode($deliveryChargemain);
            if (!empty($deliveryChargemain)) {
                $distanceType = !empty($req['distanceType']) ? $req['distanceType'] : 'km';

                $delivery_charges_per_km = $deliveryChargemain->delivery_charges_per_km ?? 0;
                $minimum_delivery_charges = $deliveryChargemain->minimum_delivery_charges ?? 0;
                $minimum_delivery_charges_within_km = $deliveryChargemain->minimum_delivery_charges_within_km ?? 0;

                $kmradius = $this->distance($address_lat, $address_lng, $restaurant_latitude, $restaurant_longitude, $distanceType);

                if ($minimum_delivery_charges_within_km > $kmradius) {
                    $cart['deliverychargemain'] = $minimum_delivery_charges;
                } else {
                    $cart['deliverychargemain'] = round(($kmradius * $delivery_charges_per_km), 2);
                }
                $cart['deliverykm'] = $kmradius;
            }
        }

        $req['delivery_option'] = (Session::get('takeawayOption') == "true") ? "takeaway" : "delivery";

        if ($req['delivery_option'] === "delivery") {
            $cart['deliverycharge'] = $cart['deliverychargemain'] ?? 0;
        } else {
            $cart['deliverycharge'] = 0;
            $cart['tip_amount'] = 0;
        }

        if ($selfDelivery === true || $selfDelivery === "true") {
            $cart['deliverycharge'] = 0;
            $cart['tip_amount'] = 0;
        }

        $cart['delivery_option'] = $req['delivery_option'];
        $cart['tip_amount'] = 0;

        // Variant keying
        if (isset($req['variant_info']) && !empty($req['variant_info']['variant_id'])) {
            $id = $id . 'PV' . $req['variant_info']['variant_id'];
        }

        $cart['item'][$restaurant_id][$id] = [
            "name" => $req['name'] ?? '',
            "quantity" => (int)($req['quantity'] ?? 1),
            "stock_quantity" => $req['stock_quantity'] ?? null,
            "item_price" => (float)($req['item_price'] ?? 0),
            "price" => (float)($req['price'] ?? 0),
            "dis_price" => (float)($req['dis_price'] ?? 0),
            "extra_price" => (float)($req['extra_price'] ?? 0),
            "extra" => $req['extra'] ?? null,
            "size" => $req['size'] ?? null,
            "image" => $req['image'] ?? null,
            "veg" => $req['veg'] ?? null,
            "iteam_extra_price" => $req['iteam_extra_price'] ?? null,
            "variant_info" => $req['variant_info'] ?? null,
            "category_id" => $req['category_id'] ?? null,
        ];

        $cart['restaurant']['id'] = $restaurant_id;
        $cart['restaurant']['name'] = $req['restaurant_name'] ?? '';
        $cart['restaurant']['location'] = $req['restaurant_location'] ?? '';
        $cart['restaurant']['image'] = $req['restaurant_image'] ?? '';

        $cart['taxValue'] = $req['taxValue'] ?? ($cart['taxValue'] ?? []);

        // Special offer
        $specialOfferDiscount = 0;
        $specialOfferType = '';
        $specialOfferDiscountVal = 0;

        if (!empty($req['specialOfferForHour']) && is_array($req['specialOfferForHour'])) {
            foreach ($req['specialOfferForHour'] as $value) {
                $specialOfferType = $value['type'] ?? '';
                $specialOfferDiscountVal = $value['discount'] ?? 0;

                $currentTotal = $this->calcItemsSubtotal($cart, $restaurant_id);

                if ($specialOfferType === 'percentage') {
                    $specialOfferDiscount = ($currentTotal * $specialOfferDiscountVal) / 100;
                } else {
                    $specialOfferDiscount = (float)$specialOfferDiscountVal;
                }
            }
        }

        $cart['specialOfferDiscount'] = $specialOfferDiscount;
        $cart['specialOfferDiscountVal'] = $specialOfferDiscountVal;
        $cart['specialOfferType'] = $specialOfferType;

        $cart['decimal_degits'] = $req['decimal_degits'] ?? ($cart['decimal_degits'] ?? 2);
        $cart['coupon_code'] = $cart['coupon_code'] ?? "";

        $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);

        Session::put('cart', $cart);
        Session::save();

        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        echo json_encode($res);
        exit;
    }

    public function distance($lat1, $lon1, $lat2, $lon2, $unit)
    {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2))
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;

        return ($unit == "km") ? ($miles * 1.609344) : $miles;
    }

    public function reorderaddToCart(Request $request)
    {
        $req = $request->all();
        $vendor_id = $req['restaurant_id'];

        $cart = Session::get('cart', []);
        $cart['item'] = [];
        $cart['deliverychargemain'] = !empty($req['deliveryCharge']) ? $req['deliveryCharge'] : 0;

        $req['delivery_option'] = (Session::get('takeawayOption') == "true") ? "takeaway" : "delivery";

        if ($req['delivery_option'] === "delivery") {
            $cart['deliverycharge'] = $cart['deliverychargemain'] ?? 0;
        } else {
            $cart['deliverycharge'] = 0;
            $cart['tip_amount'] = 0;
        }

        $cart['isSelfDelivery'] = $req['isSelfDelivery'] ?? false;
        $selfDelivery = $req['isSelfDelivery'] ?? false;

        if ($selfDelivery === true || $selfDelivery === "true") {
            $cart['deliverycharge'] = 0;
            $cart['tip_amount'] = 0;
        }

        $cart['delivery_option'] = $req['delivery_option'];
        $cart['tip_amount'] = 0;

        $cart['distanceType'] = $req['distanceType'] ?? 'km';
        $cart['restaurant_latitude'] = $req['restaurant_latitude'] ?? null;
        $cart['restaurant_longitude'] = $req['restaurant_longitude'] ?? null;

        if (!isset($cart['item'][$vendor_id])) {
            $cart['item'][$vendor_id] = [];
        }

        foreach (($req['item'] ?? []) as $value) {
            $pid = $value['id'] ?? 0;

            if (isset($req['variant_info']) && !empty($req['variant_info']['variant_id'])) {
                $pid = $pid . 'PV' . $req['variant_info']['variant_id'];
            }

            $quantity = (int)($value['quantity'] ?? 0);
            $item_price = (float)($value['item_price'] ?? 0);
            $extra_price = (float)($value['extra_price'] ?? 0);

            $cart['item'][$vendor_id][$pid] = [
                "name" => $value['name'] ?? '',
                "quantity" => $quantity,
                "stock_quantity" => $req['stock_quantity'] ?? null,
                "item_price" => $item_price,
                "price" => ($quantity * (float)($value['price'] ?? 0)),
                "dis_price" => $req['dis_price'] ?? 0,
                "extra_price" => ($quantity * $extra_price),
                "extra" => !empty($value['extra']) ? explode(',', $value['extra']) : null,
                "size" => $value['size'] ?? null,
                "image" => $value['image'] ?? null,
                "variant_info" => $req['variant_info'] ?? null,
                "category_id" => $value['category_id'] ?? null,
            ];
        }

        $cart['restaurant']['id'] = $vendor_id;
        $cart['restaurant']['name'] = $req['restaurant_name'] ?? '';
        $cart['restaurant']['location'] = $req['restaurant_location'] ?? '';
        $cart['restaurant']['image'] = $req['restaurant_image'] ?? '';

        $cart['taxValue'] = $req['taxValue'] ?? ($cart['taxValue'] ?? []);
        $cart['decimal_degits'] = $req['decimal_degits'] ?? ($cart['decimal_degits'] ?? 2);

        // Special offer from request
        $specialOfferDiscount = 0;
        $specialOfferType = '';
        $specialOfferDiscountVal = 0;

        if (!empty($req['specialOfferForHour']) && is_array($req['specialOfferForHour'])) {
            foreach ($req['specialOfferForHour'] as $value) {
                $specialOfferType = $value['type'] ?? '';
                $specialOfferDiscountVal = $value['discount'] ?? 0;

                $currentTotal = $this->calcItemsSubtotal($cart, $vendor_id);

                if ($specialOfferType === 'percentage') {
                    $specialOfferDiscount = ($currentTotal * $specialOfferDiscountVal) / 100;
                } else {
                    $specialOfferDiscount = (float)$specialOfferDiscountVal;
                }
            }
        }

        $cart['specialOfferDiscount'] = $specialOfferDiscount;
        $cart['specialOfferDiscountVal'] = $specialOfferDiscountVal;
        $cart['specialOfferType'] = $specialOfferType;

        $cart = $this->recalculateLegacyTotals($cart, $vendor_id);

        Session::put('cart', $cart);
        Session::save();

        echo json_encode(['status' => true]);
        exit;
    }

    public function orderTipAdd(Request $request)
    {
        $req = $request->all();
        $cart = Session::get('cart', []);
        $cart['tip_amount'] = $req['tip'] ?? 0;

        Session::put('cart', $cart);
        Session::save();

        if (!empty($req['is_checkout'])) {
            $email = Auth::user()->email;
            $user = VendorUsers::where('email', $email)->first();
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['is_checkout' => 1, 'id' => $user?->uuid, 'cart' => $cart])->render()];
        } else {
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        }

        echo json_encode($res);
        exit;
    }

    public function orderDeliveryOption(Request $request)
    {
        $req = $request->all();
        $cart = Session::get('cart', []);

        $cart['delivery_option'] = $req['delivery_option'] ?? 'delivery';

        if ($cart['delivery_option'] === "takeaway") {
            $cart['tip_amount'] = 0;
            $cart['deliverycharge'] = 0;
        } else {
            if (isset($cart['deliverychargemain'])) {
                $cart['deliverycharge'] = $cart['deliverychargemain'];
            } elseif (isset($req['deliveryCharge'])) {
                $cart['deliverychargemain'] = $req['deliveryCharge'];
                $cart['deliverycharge'] = $cart['deliverychargemain'];
            }
        }

        Session::put('cart', $cart);
        Session::save();

        if (!empty($req['is_checkout'])) {
            $email = Auth::user()->email;
            $user = VendorUsers::where('email', $email)->first();
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['is_checkout' => 1, 'id' => $user?->uuid, 'cart' => $cart])->render()];
        } else {
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        }

        echo json_encode($res);
        exit;
    }

    public function changeQuantityCart(Request $request)
    {
        $req = $request->all();

        $itemId = $req['id'];
        $restaurant_id = $req['restaurant_id'];
        $quantity = (int)($req['quantity'] ?? 0);

        $cart = Session::get('cart', []);

        if (isset($cart['item'][$restaurant_id][$itemId])) {
            if ($quantity <= 0) {
                unset($cart['item'][$restaurant_id][$itemId]);
            } else {
                $cart['item'][$restaurant_id][$itemId]['quantity'] = $quantity;
                $cart['item'][$restaurant_id][$itemId]['price'] =
                    (float)($cart['item'][$restaurant_id][$itemId]['item_price'] ?? 0) * $quantity;
            }

            $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);

            Session::put('cart', $cart);
            Session::save();
        }

        $cart = Session::get('cart', []);
        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart, 'is_checkout' => 1])->render()];
        echo json_encode($res);
        exit;
    }

    public function update(Request $request)
    {
        if (empty($request->id) || !isset($request->quantity)) {
            echo json_encode(['status' => false, 'message' => 'Missing id/quantity']);
            exit;
        }

        $cart = Session::get('cart', []);
        if (!isset($cart['item']) || !is_array($cart['item']) || count($cart['item']) === 0) {
            echo json_encode(['status' => false, 'message' => 'Cart is empty']);
            exit;
        }

        $itemId = $request->id;
        $qty = (int)$request->quantity;

        $restaurant_id = $request->restaurant_id ?: array_key_first($cart['item']);

        if (!isset($cart['item'][$restaurant_id][$itemId])) {
            echo json_encode(['status' => false, 'message' => 'Item not found in cart']);
            exit;
        }

        if ($qty <= 0) {
            unset($cart['item'][$restaurant_id][$itemId]);
        } else {
            $cart['item'][$restaurant_id][$itemId]['quantity'] = $qty;
            $cart['item'][$restaurant_id][$itemId]['price'] =
                (float)($cart['item'][$restaurant_id][$itemId]['item_price'] ?? 0) * $qty;
        }

        $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);

        Session::put('cart', $cart);
        Session::save();

        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        echo json_encode($res);
        exit;
    }

    public function applyCoupon(Request $request)
    {
        if (empty($request->coupon_code)) {
            echo json_encode(['status' => false, 'message' => 'Missing coupon_code']);
            exit;
        }

        $cart = Session::get('cart', []);
        if (!isset($cart['item']) || !is_array($cart['item']) || count($cart['item']) === 0) {
            echo json_encode(['status' => false, 'message' => 'Cart is empty']);
            exit;
        }

        $cart['coupon']['coupon_code'] = $request->coupon_code;
        $cart['coupon']['coupon_id'] = $request->coupon_id ?? null;
        $cart['coupon']['discount'] = $request->discount ?? 0;
        $cart['coupon']['discountType'] = $request->discountType ?? '';

        $restaurant_id = array_key_first($cart['item']);

        $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);

        Session::put('cart', $cart);
        Session::save();

        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        echo json_encode($res);
        exit;
    }

    public function removeCoupon(Request $request)
    {
        $cart = Session::get('cart', []);

        if (isset($cart['coupon'])) {
            unset($cart['coupon']);
        }
        $cart['coupon_code'] = "";

        $restaurant_id = null;
        if (isset($cart['item']) && is_array($cart['item']) && count($cart['item']) > 0) {
            $restaurant_id = array_key_first($cart['item']);
        }

        if ($restaurant_id) {
            $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);
        } else {
            $cart['tax_label'] = '';
            $cart['tax'] = 0;
        }

        Session::put('cart', $cart);
        Session::save();

        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        echo json_encode($res);
        exit;
    }

    public function orderComplete(Request $request)
    {
        $cart = [];
        Session::put('cart', $cart);
        Session::put('success', 'Your order has been successful!');

        if (Storage::disk('local')->has('firebase/credentials.json')) {
            $client = new Google_Client();
            $client->setAuthConfig(storage_path('app/firebase/credentials.json'));
            $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
            $client->refreshTokenWithAssertion(); // deprecated warning; runtime ok

            $client_token = $client->getAccessToken();
            $access_token = $client_token['access_token'] ?? null;

            $fcm_token = $request->fcm;

            if (!empty($access_token) && !empty($fcm_token)) {
                $projectId = env('FIREBASE_PROJECT_ID');
                $url = 'https://fcm.googleapis.com/v1/projects/' . $projectId . '/messages:send';

                $data = [
                    'message' => [
                        'notification' => [
                            'title' => $request->subject,
                            'body' => $request->message,
                        ],
                        'data' => [
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                            'id' => '1',
                            'status' => 'done',
                        ],
                        'token' => $fcm_token,
                    ],
                ];

                $headers = [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $access_token,
                ];

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

                $result = curl_exec($ch);
                if ($result === false) {
                    die('FCM Send Error: ' . curl_error($ch));
                }
                curl_close($ch);

                $response = [
                    'success' => true,
                    'message' => 'Notification successfully sent.',
                    'result' => json_decode($result),
                ];
            } else {
                $response = ['success' => false, 'message' => 'Missing sender id or token to send notification.'];
            }
        } else {
            $response = ['success' => false, 'message' => 'Firebase credentials file not found.'];
        }

        Session::save();

        $order_response = [
            'status' => true,
            'order_complete' => true,
            'html' => view('restaurant.cart_item', ['cart' => $cart, 'order_complete' => true, 'is_checkout' => 1])->render(),
            'response' => $response,
        ];

        return response()->json($order_response);
    }

    public function remove(Request $request)
    {
        if (empty($request->id) || empty($request->restaurant_id)) {
            echo json_encode(['status' => false, 'message' => 'Missing id/restaurant_id']);
            exit;
        }

        $cart = Session::get('cart', []);
        $restaurant_id = $request->restaurant_id;
        $itemId = $request->id;

        if (isset($cart['item'][$restaurant_id][$itemId])) {
            unset($cart['item'][$restaurant_id][$itemId]);

            if (isset($cart['item'][$restaurant_id]) && count($cart['item'][$restaurant_id]) > 0) {
                $cart = $this->recalculateLegacyTotals($cart, $restaurant_id);
            } else {
                unset($cart['item'][$restaurant_id]);
                $cart['tax_label'] = '';
                $cart['tax'] = 0;
            }
        }

        Session::put('cart', $cart);
        Session::save();

        session()->flash('success', 'Product removed successfully');

        $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        echo json_encode($res);
        exit;
    }

    public function orderScheduleTimeAdd(Request $request)
    {
        $req = $request->all();
        $cart = Session::get('cart', []);
        $cart['scheduleTime'] = $req['scheduleTime'] ?? null;

        Session::put('cart', $cart);
        Session::save();

        if (!empty($req['is_checkout'])) {
            $email = Auth::user()->email;
            $user = VendorUsers::where('email', $email)->first();
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['is_checkout' => 1, 'id' => $user?->uuid, 'cart' => $cart])->render()];
        } else {
            $res = ['status' => true, 'html' => view('restaurant.cart_item', ['cart' => $cart])->render()];
        }

        echo json_encode($res);
        exit;
    }

    /* ===================== Helpers ===================== */

    private function calcItemsSubtotal(array $cart, $restaurant_id): float
    {
        $total_item_price = 0;

        if (!isset($cart['item'][$restaurant_id]) || !is_array($cart['item'][$restaurant_id])) {
            return 0;
        }

        foreach ($cart['item'][$restaurant_id] as $value_cart) {
            $qty = (int)($value_cart['quantity'] ?? 0);
            $item_price = (float)($value_cart['item_price'] ?? 0);
            $extra_price = (float)($value_cart['extra_price'] ?? 0);

            $total_one_item_price = ($item_price * $qty) + ($extra_price * $qty);
            $total_item_price += $total_one_item_price;
        }

        return (float)$total_item_price;
    }

    private function recalculateLegacyTotals(array $cart, $restaurant_id): array
    {
        $tax = 0;
        $tax_label = '';

        $total_item_price = $this->calcItemsSubtotal($cart, $restaurant_id);

        // Coupon discount
        $discount_amount = 0;
        if (!empty($cart['coupon']) && !empty($cart['coupon']['discountType'])) {
            $discountType = $cart['coupon']['discountType'];
            $discount = (float)($cart['coupon']['discount'] ?? 0);

            if ($discountType === "Fix Price") {
                $discount_amount = min($discount, $total_item_price);
            } else {
                $discount_amount = ($total_item_price * $discount) / 100;
                if ($discount_amount > $total_item_price) {
                    $discount_amount = $total_item_price;
                }
            }
        }

        // Special offer discount
        $specialOfferDiscount = 0;
        if (!empty($cart['specialOfferType'])) {
            $specialOfferType = $cart['specialOfferType'];
            $specialOfferDiscountVal = (float)($cart['specialOfferDiscountVal'] ?? 0);

            if ($specialOfferType === "amount") {
                $specialOfferDiscount = (float)($cart['specialOfferDiscount'] ?? $specialOfferDiscountVal);
            } else {
                $specialOfferDiscount = ($total_item_price * $specialOfferDiscountVal) / 100;
            }
        }

        $net_total = $total_item_price - $discount_amount - $specialOfferDiscount;
        if ($net_total < 0) {
            $net_total = 0;
        }

        // Tax calculation
        $totalTaxAmount = 0;
        if (!empty($cart['taxValue']) && is_array($cart['taxValue'])) {
            foreach ($cart['taxValue'] as $val) {
                $type = $val['type'] ?? '';
                $t = (float)($val['tax'] ?? 0);

                $taxLine = ($type === 'percentage') ? (($t * $net_total) / 100) : $t;
                $totalTaxAmount += (float)$taxLine;
            }

            $tax = $totalTaxAmount;
            $tax_label = '';
        }

        $cart['tax_label'] = $tax_label;
        $cart['tax'] = $tax;

        return $cart;
    }
}
