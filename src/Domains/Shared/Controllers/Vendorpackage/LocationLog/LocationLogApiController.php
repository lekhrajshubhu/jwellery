<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\LocationLog;

use Systha\Jwellery\Domains\Shared\Models\User;
use Exception;
use Systha\Jwellery\Domains\Shared\Models\Subscription;
use Systha\Jwellery\Domains\Shared\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\FoodtruckBaseController;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Firebase\FirebaseNotificationApiController;

class LocationLogApiController extends FoodtruckBaseController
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
            return auth('contact')->setToken($request->access_token)->user();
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

            // firebase topic
            // $firebaseController = new FirebaseNotificationApiController();
            // $firebaseController->subscribeTopic($location->city, $user->deviceToken);

            DB::commit();
            return response()->json($result, Response::HTTP_CREATED);
        } catch (TokenInvalidException $exception) {
            $lat = $request->input('lat');
            $lng = $request->input('lng');
            if (!($lat && $lat != 'null' && $lng && $lng != 'null')) {
                $data = $this->fetchProviderLocation($request);
            }
            if (empty($data)) {
                $data = $this->validateLocationData($request);
            }
            DB::beginTransaction();
            $user = (object) [
                'table' => 'guests',
                'table_id' => $request->input('guest'),
            ];
            $this->inactiveOtherLocations($user);
            $location = new LocationLog([
                'table_name' => $user->table,
                'table_id' => $user->table_id,
                'is_active' => 1,
                'country' => 'United States',
                'date' => date('Y-m-d H:i:s'),
            ]);
            $result = save_update($location, $data);

            // firebase topic
            if (isset($user->deviceToken)) {
                $firebaseController = new FirebaseNotificationApiController();
                $firebaseController->subscribeTopic($location->city, $user->deviceToken);
            }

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
            case 'guests':
            case 'clients':
            case 'service_providers':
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
        $city = $request->city;
        return LocationLog::query()->select('location_logs.*')
        ->leftJoin('location_logs as t2', function ($join) {
            $join->on('t2.table_id', 'location_logs.table_id');
            $join->on('t2.table_name', 'location_logs.table_name');
            $join->on('t2.id', '>', 'location_logs.id');
        })
        ->leftJoin('vendors', 'vendors.id', 'location_logs.table_id')
        ->leftJoin('vendor_locations', 'vendor_locations.vendor_id', 'vendors.id')
        ->where('vendors.is_active', 1)
        ->whereNull('t2.id')
        ->where('location_logs.table_name', 'vendors')
        ->whereHasMorph('owner', [Vendor::class], function ($query) {
            $query->has('subscription');
        })
        ->when($request->has('available'), function ($query) use ($request) {
            // $query->where('location_logs.is_active', $request->input('available'));
        })
        ->when($request->name, function($query, $name) {
            $query->where('vendors.name', 'like', '%' . $name . '%');
        })
        ->when($request->date, function ($query, $date) {
            // $query->whereDate('vendor_locations.start_date', $date);
        })
        ->where(function ($query) use ($zips, $city) {
            $query->when(!empty($zips), function ($query) use ($zips) {
                $query->orWhereIn('location_logs.zip_code', array_keys($zips));
            });
            $query->when(!empty($city), function ($query) use ($city) {
                $query->orWhereIn('location_logs.city', $city);
            });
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
            ->when($request->date, function ($query, $date) {
                // $query->whereDate('location_logs.created_at', $date);
            })
            ->when(!empty($zips), function ($query) use ($zips) {
                // $query->whereIn('location_logs.zip_code', array_keys($zips));
            });
    }

    private function getLocations(Request $request, $user, $zips = [])
    {
        $query = $this->normalClientTruck($request, $user, $zips);
        $query2 = $this->premiumTrucks($request, $user, $zips)->groupBy('vendors.id');
        if ($user->table == 'clients' || $user->table == 'guests') {
            $all = $query2->get();
        } else {
            $all = $query->when($this->mySubscription($user), function ($query) use ($query2) {
                $query->union($query2);
            })->get();
        }
        $request->merge(['rel_owner' => 1]);
        $all->load('owner.truck_type', 'owner.contact');
        $locationLog = $this->requestUserLocation($user);
        return $all->filter(function ($location) {
            return true;
            return $location->locate && !$location->locate->is_deleted && $location->locate->is_active;
        })
            ->map(function ($location) use ($user, $zips, $locationLog) {
                $zip_code = $location->zip_code;
                $location->distance = 0;
                if ($zip_code && $locationLog && $locationLog->zip_code) {
                    // $location->distance = $this->getDistance($locationLog->zip_code, $zip_code, $zips);
                }
                if($location->locate && $location->locate->getTable() == 'vendors') {
                    $categories = $location->locate->foodMenuItems()->with('menuCategory:value,id')->get();
                    $location->categories = $categories->pluck('menuCategory.value');
                    $location->categories_id = $categories->pluck('menuCategory.id');
                }
                return $location;
            })
            ->filter(function ($location) {
                if($location->locate && $location->locate->getTable() == 'vendors') {
                    if ($cuisines = request()->input('cuisines')) {
                        return $location->categories_id->intersect(explode(',', $cuisines))->isNotEmpty();
                    }
                }
                return true;
            })->values();
    }

    public function getDistance($origin_zip, $dest_zip, $zips = [])
    {
        if(isset($zips[$dest_zip])) {
            $unit = request()->input('unit', 'mile'); // mile/km
            $distance = $zips[$dest_zip];
            if ($unit == 'mile') {
                return round($distance, 2);
            } else {
                return round($distance * 1.60934, 2);
            }
        }
        $client = new \GuzzleHttp\Client();
        $unit = request()->input('unit', 'mile'); // mile/km
        // origins=$origin_zip&destinations=$dest_zip&mode=bicycling&sensor=false&key=AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54
        $response = $client->request('GET', "https://zip.systha.com/api/zipcodeapi/distance", [
            'query' => [
                'from_zip' => $origin_zip,
                'to_zip' => $dest_zip,
                'mode' => 'driving',
                'sensor' => false,
            ],
        ]);
        if ($distance = (string) $response->getBody()) {
            if ($unit == 'mile') {
                return round($distance, 2);
            } else {
                return round($distance * 1.60934, 2);
            }
        }
    }

    public function getGoogleApiKey(): string
    {
        if (!$key = siteSettingsValue('google_api_key')) {
            $key = 'AIzaSyA5G4DdRXdQ6i09DluONg1Su1zsE8W8p54';
            SiteSetting::query()->create([
                'code' => 'google_api_key',
                'value' => $key,
                'description' => 'zipcode api key for radius search of zips',
            ]);
        }
        return $key;
    }

    private function getLocationsNoAuth(Request $request)
    {
        $all = $this->premiumTrucks($request, null, [])->get();
        $request->merge(['rel_owner' => 1]);
        $all->load('owner.truck_type', 'owner.contact');
        return $all;
    }

    public function getAll(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            if($request->distance) {
                return $this->searchRadius($request, $request->distance);
            }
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
            ->orderByDesc('id')
            ->first();
    }

    public function searchRadius(Request $request, $radius)
    {
        try {
            // $user = $this->requestUser($request);
            // if ($zip = $request->input('zip')) {
            //     $locations = $this->getLocations($request, $user, [$zip]);
            //     return response()->json($locations);
            // }
            $this->validate($request, [
                'distance' => 'required|integer',
                'unit' => 'nullable|in:mile,km',
            ], ['required' => 'required']);

            $unit = request()->input('unit', 'mile'); // mile/km
            $distance = $request->input('distance', 10);
            $user = $this->requestUser($request);
            $zip = $request->input('zip');

            if($unit == 'km') {
                $distance = number_format($distance / 1.60934, 0, '.', '');
            }

            if(!$zip) {
                $location = $this->requestUserLocation($user);
                throw_unless($location && $location->zip_code, new Exception("Current location zip not found"));
                $zip = $location->zip_code;
            }

            $client = new \GuzzleHttp\Client();
            $response = $client->request('GET', "https://zip.systha.com/api/zipcodeapi/zip_code?zip=$zip&distance=$distance");
            if ($results = json_decode($response->getBody(), true)) {
                $zips = array_column($results, 'distance', 'zip');
                $zips[$zip] = 0;
                $locations = $this->getLocations($request, $user, $zips);
                return response()->json($locations);
            }
        } catch (\Illuminate\Validation\ValidationException $validation) {
            return response()->json($validation->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()." Line: ".$th->getLine(),
            ], ($code = $th->getCode() ?: Response::HTTP_INTERNAL_SERVER_ERROR) < 500 ? $code : 500);
        }
    }

    public function getCurrentLocation(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $location = $user->activeLocation();
            throw_unless($location, new Exception('Please turn on location service', 422));

            return response()->json([
                'data' => [
                    "lat" => (float) $location->lat,
                    "lng" => (float) $location->lng,
                ],
            ]);
        } catch (TokenInvalidException $exception) {
            $location = $this->guestLocation($request);
            if (!$location) {
                return response()->json(['message' => 'Please turn on location service'], 422);
            }
            return response()->json([
                'data' => [
                    'lat' => (float) $location->lat,
                    'lng' => (float) $location->lng,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function guestLocation(Request $request)
    {
        $contact = new Contact([
            'table' => 'guests',
            'table_id' => $request->input('guest'),
        ]);
        return $contact->activeLocation();
    }

    public function availableTrucks(Request $request)
    {
        try {
            $user = $this->requestUser($request);
            $location = $user->activeLocation();
            $all = $this->premiumTrucks($request, $user, [$location->zip_code], [$location->city])->get();
            $request->merge(['rel_owner' => 1]);
            $all->load('owner.truck_type', 'owner.contact');
            return response()->json($all);
        } catch (Exception $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 500);
        }
        // return response(['data' => ["lat" => (float) $location[0]['lat'], "lng" => (float) $location[0]['lng']]], 200);
    }
}
