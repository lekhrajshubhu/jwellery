<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Location;

use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Systha\Jwellery\Domains\Shared\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Systha\Jwellery\Domains\Shared\Models\Subscription;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class LocationApiController extends FoodtruckBaseController
{
    private function validateLocationData(Request $request)
    {
        return $this->validate($request, [
            'add1' => 'required',
            'add2' => 'nullable',
            'city' => 'required',
            'state' => 'required',
            'zip_code' => 'required',
            'country' => 'nullable',
            'lat' => 'required',
            'lng' => 'required',
        ], [
            'required' => 'required',
        ]);
    }

    public function requestUser(Request $request): Contact
    {
        try {
            return auth('api')->setToken($request->access_token)->user();
        } catch (TokenInvalidException $exception) {
            return new Contact([
                'table' => 'guests',
                'table_id' => $request->input('guest'),
            ]);
        }
    }

    public function fetchProviderLocation(Request $request)
    {
        $client = new \GuzzleHttp\Client();
        $ip = $request->ip();
        $ip = $ip === '127.0.0.1' ? '27.34.13.32' : $ip;
        $response = $client->request('GET', 'http://ip-api.com/json/' . $ip);
        if ($result = json_decode($response->getBody(), true)) {
            if ($result['status'] !== 'success') {
                return null;
            }

            return [
                'add1' => $result['as'] ?? $result['isp'] ?? $result['org'],
                'city' => $result['city'],
                'zip_code' => $result['zip'],
                'state' => $result['regionName'],
                'country' => $result['country'],
                'lat' => $result['lat'],
                'lng' => $result['lon'],
            ];
        }
        return null;
    }

    public function saveCurrentLocation(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $data = null;
            if (!($request->input('lat') && $request->input('lng'))) {
                if (!$data = $this->fetchProviderLocation($request)) {
                    app()->makeWith('sendOnlineMail.mailer', [
                        'id' => $user->id,
                        'to' => 'sales@systhatech.com',
                        'subject' => 'Failed to save location',
                        'content_message' => view('foodTruck::email.location_save_fail', compact('user'))->render(),
                    ]);
                }
            }
            if (empty($data)) {
                $data = $this->validateLocationData($request);
            }
            DB::beginTransaction();

            $this->inactiveOtherLocations($user);
            $location = new LocationLog([
                'table_name' => $user->table ?? '',
                'table_id' => $user->table_id ?? 0,
                'is_active' => 1,
                'country' => 'United States',
                'date' => date('Y-m-d H:i:s'),
            ]);
            $result = save_update($location, $data);

            DB::commit();
            return response()->json($result, Response::HTTP_CREATED);
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => "{$th->getMessage()} .. {$th->getFile()}:{$th->getLine()}",
            ], $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function inactiveOtherLocations($user)
    {
        LocationLog::query()->where([
            'table_name' => $user->table ?? '',
            'table_id' => $user->table_id ?? 0,
            'is_active' => 1,
        ])->update([
            'is_active' => 0,
        ]);
    }

    private function mapWhere($type)
    {
        switch ($type) {
            case 'clients':
                return ['location_logs.table_name' => 'vendors'];
            case 'vendors':
                return ['location_logs.table_name' => 'clients'];
            default:
                throw new Exception('Table not configured [' . $type . ']');
        }
    }

    private function mySubscription($user)
    {
        return Subscription::query()
            ->where('table_name', $user->table)
            ->where('table_id', $user->table_id)
            ->where('is_active', 1)
            ->first();
    }

    private function premiumTrucks(Request $request, $user, $zips = [])
    {
        return LocationLog::query()->select('location_logs.*')
            ->leftJoin('location_logs as t2', function ($join) {
                $join->on('t2.table_id', 'location_logs.table_id');
                $join->on('t2.table_name', 'location_logs.table_name');
                $join->on('t2.id', '>', 'location_logs.id');
            })
            ->leftJoin('vendors', 'vendors.id', 'location_logs.table_id')
            ->where('vendors.is_active', 1)
            ->whereNull('t2.id')
            ->where('location_logs.table_name', 'vendors')
            ->whereHasMorph('owner', [Vendor::class], function ($query) {
                $query->has('subscription');
            })
            ->when($request->has('available'), function ($query) use ($request) {
                $query->where('location_logs.is_active', $request->input('available'));
            })
            ->when($request->has('date'), function ($query, $date) {
                $query->whereDate('location_logs.created_at', $date);
            })
            ->when(!empty($zips), function ($query) use ($zips) {
                $query->whereIn('location_logs.zip_code', $zips);
            });
    }

    public function normalClientTruck(Request $request, $user, $zips = [])
    {
        return LocationLog::query()->select('location_logs.*')
            ->leftJoin('location_logs as t2', function ($join) {
                $join->on('t2.table_id', 'location_logs.table_id');
                $join->on('t2.table_name', 'location_logs.table_name');
                $join->on('t2.id', '>', 'location_logs.id');
            })
            ->whereNull('t2.id')
            ->where($this->mapWhere($user->table))
            ->when($request->has('available'), function ($query) use ($request) {
                $query->where('location_logs.is_active', $request->input('available'));
            })
            ->when($request->has('date'), function ($query, $date) {
                $query->whereDate('location_logs.created_at', $date);
            })
            ->when(!empty($zips), function ($query) use ($zips) {
                $query->whereIn('location_logs.zip_code', $zips);
            });
    }

    private function getLocations(Request $request, $user, $zips = [])
    {
        $query = $this->normalClientTruck($request, $user, $zips);
        $query2 = $this->premiumTrucks($request, $user, $zips);
        if ($user->table == 'clients') {
            $all = $query2->get();
        } else {
            $all = $query->when($this->mySubscription($user), function ($query) use ($query2) {
                $query->union($query2);
            })->get();
        }
        $request->merge(['rel_owner' => 1]);
        $all->load('owner.truck_type', 'owner.contact');
        return $all;
    }

    public function getAll(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $locations = $this->getLocations($request, $user);
            return response()->json($locations);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function requestUserLocation($user)
    {
        return LocationLog::query()
            ->where('table_name', $user->table)->where('table_id', $user->table_id)
            ->where('is_active', 1)
            ->first();
    }

    public function searchRadius(Request $request, $radius)
    {
        try {
            $user = $this->requestUser($request);
            if ($zip = $request->input('zip')) {
                $locations = $this->getLocations($request, $user, [$zip]);
                return response()->json($locations);
            }
            $this->validate($request, [
                'distance' => 'required|integer',
            ], ['required' => 'required']);

            $distance = $request->input('distance', 10);
            $user = $this->requestUser($request);
            $location = $this->requestUserLocation($user);
            throw_unless($location && $location->zip_code, new Exception("Current location zip not found"));
            $zip = $location->zip_code;

            $client = new \GuzzleHttp\Client();
            if (!$key = siteSettingsValue('zipcode_api_key')) {
                $key = 'FxviH09zAabzXF08nRC2bC7WVicRX3nQZfXF9kP2hsl4L6zfHzaNzZDSv0b7eqgh';
                SiteSetting::query()->create([
                    'code' => 'zipcode_api_key',
                    'value' => $key,
                    'description' => 'zipcode api key for radius search of zips',
                ]);
            }
            $response = $client->request('GET', "https://www.zipcodeapi.com/rest/{$key}/radius.json/{$zip}/{$distance}/$radius");
            if ($results = json_decode($response->getBody(), true)) {
                if (isset($results['zip_codes'])) {
                    $zips = array_column($results['zip_codes'], 'zip_code');
                    $zips[] = $zip;
                    $locations = $this->getLocations($request, $user, $zips);
                    return response()->json($locations);
                }
            }
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function getCurrentLocation(Request $request)
    {
        $user = $this->requestUser($request);

        $location = LocationLog::where([
            'table_name' => $user->table,
            'table_id' => $user->table_id,
        ])
            ->orderByDesc('created_at')
            ->first();

        if ($location) {
            return response(['data'=>["lat" => (float)$location->lat, "lng" => (float)$location->lng]],200);
        }else{
            return response(['message'=>'Please turn on location service'],422);
        }
        // return response(['data' => ["lat" => (float) $location[0]['lat'], "lng" => (float) $location[0]['lng']]], 200);
    }
}
