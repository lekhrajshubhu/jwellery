<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Firebase;

use Systha\Jwellery\Domains\Shared\Models\FirebaseBulk;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Illuminate\Http\JsonResponse;
// use Systha\Jwellery\Domains\Shared\Models\Contact;
use App\Lib\Template\TemplateMerge;
use Illuminate\Support\Facades\File;
// use Systha\Jwellery\Domains\Shared\Models\LocationLog;
// use Systha\Jwellery\Domains\Shared\Models\FirebaseBulk;
// use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Illuminate\Database\Eloquent\Model;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Systha\Jwellery\Domains\Shared\Models\LocationLog;
use Illuminate\Validation\ValidationException;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
// use FirebaseNotification;
// use Systha\Jwellery\Domains\Shared\Models\FirebaseNotification;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Systha\FirebaseNotification\Model\FirebaseNotification;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\FoodtruckBaseController;

class FirebaseNotificationApiController extends FoodtruckBaseController
{
    protected $factory;

    public function __construct()
    {
        if (file_exists(config('firebase.credentials.file')))
            $this->factory = (new Factory())->withServiceAccount(config('firebase.credentials.file'));
        elseif($configFile = $this->checkConfigFile()) {
            $this->factory = (new Factory())->withServiceAccount($configFile);
        }
        else $this->factory = (new Factory());
    }

    private function checkConfigFile()
    {
        $configs = File::allFiles(storage_path('firebase-config'));
        return !empty($configs) ? $configs[0]->getPathName() : false;
    }

    /**
     * @throws \Throwable
     */
    private function getCurrentUser(Request $request): Contact
    {
        $user =  auth('api')->setToken($request->access_token)->user();
        throw_unless($user, new \Exception("Please login to continue...", 401));
        return $user;
    }

    // public function saveDeviceToken(Request $request): JsonResponse
    public function saveDeviceToken(Request $request)
    {
        // $userContact = auth('api_auth_client')->setToken($request->access_token)->user()->contact;
        // return response()->json(["data"=>$userContact],200);
        try {
            $this->validate($request, [
                'deviceToken' => 'required'
            ]);
            if($request->table_from =='vendors'){
                $userContact = $this->requestUserVendor($request);
            }else if($request->table_from == 'clients'){
                $userContact = $this->requestUserClient($request)->contact;
            }else{
                throw_unless($usr, new \Exception('Invalid request', 401));
            }
            // return response(["data"=>$userContact],200);
            $userContact->deviceToken = $request->input('deviceToken');
            $userContact->save();

            // location city
            // $location = $userContact->activeLocation();
            // subscribe
            // if ($location) {
            //     $this->subscribeTopic($location->city, $userContact->deviceToken);
            // }

            return response()->json([
                'status'      => 'ok',
                'deviceToken' => $userContact->deviceToken,
            ], 201);

        } catch (ValidationException $exception) {
            return response()->json($exception->errors(), 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()
            ], $th->getCode() && $th->getCode() > 0 && $th->getCode() < 500 ? $th->getCode() : 500);
        }
    }

    public function topics(Request $request): JsonResponse
    {
        try {
            $contact = $this->getCurrentUser($request);
            $location = $contact->activeLocation();
            throw_unless($location, new \Exception("Active location not found"));

            return response()->json([$location->city]);

        } catch (ValidationException $exception) {
            return response()->json($exception->errors(), 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => error_message($th)
            ], $th->getCode() && $th->getCode() > 0 && $th->getCode() < 500 ? $th->getCode() : 500);
        }
    }

    public function notifyDevice(Request $request, $deviceToken): JsonResponse
    {
        try {
            $contact = $this->getCurrentUser($request);
            $userType = $contact->table == 'clients' ? 'Client' : 'Truck';
            $this->validate($request, [
                'message' => 'required'
            ]);

            $title = "A new message from $userType";
            $text = $request->input('message');

            $messaging = $this->factory->createMessaging();

            $newMessage = CloudMessage::withTarget('token', $deviceToken)
                ->withNotification(Notification::create($title, $text))
                ->withDefaultSounds();

            $res = $messaging->send($newMessage);
            $name = $res['name'] ?? '';

            // notification log
            $this->firebaseNotificationLog($name, $deviceToken, $title, $text, [
                'table_name' => $contact->table,
                'table_id'   => $contact->table_id,
            ]);

            return response()->json([
                'status' => 'ok',
                'res'    => $res,
            ], 201);

        } catch (\ValidationException $exception) {
            return response()->json($exception->errors(), 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()
            ], $th->getCode() && $th->getCode() > 0 && $th->getCode() < 500 ? $th->getCode() : 500);
        }
    }
    public function requestUserClient(Request $request)
    {
        $usr = auth('api_auth_client')->setToken($request->access_token)->user();
        throw_unless($usr, new \Exception('Please login to continue..', 401));
        return $usr;
    }
    public function requestUserVendor(Request $request)
    {
        $usr = auth('contact')->setToken($request->access_token)->user();
        throw_unless($usr, new \Exception('Please login to continue..', 401));
        return $usr;
    }

    public function notifyOffline(Request $request): JsonResponse
    {
        // return response()->json(["test"=>$request->all()],200);
        try {
            if($request->table_to =='clients'){
                $contact = $this->requestUserVendor($request);
            }else if($request->table_to == 'vendors'){
                $contact = $this->requestUserClient($request);
            }else{
                throw_unless($usr, new \Exception('Invalid request', 401));
            }
            // return response()->json(["contact"=>$contact],200);
            // $contact = $this->getCurrentUser($request);
            
            $userType = $contact->table == 'clients' ? 'Client' : 'Vendor';
            $this->validate($request, [
                'message' => 'required',
                'table_to' => 'required',
                'table_to_id' => 'required'
            ]);

            $targetUser = $this->getTargetUser($request);

            throw_unless($targetUser, new \Exception("Target device not found"));
            throw_unless($targetUser->deviceToken, new \Exception("Target FCM Token not found"));

            $title = "A new message from $userType";
            $text = $request->input('message');

            $messaging = $this->factory->createMessaging();

            $newMessage = CloudMessage::withTarget('token', $targetUser->deviceToken)
                ->withNotification(Notification::create($title, $text));
                

            // $newMessage>withDefaultSounds();
            
            $res = $messaging->send($newMessage);
            $name = $res['name'] ?? '';

            // notification log
            $this->firebaseNotificationLog($name, $targetUser->deviceToken, $title, $text, [
                'table_name' => $contact->table,
                'table_id'   => $contact->table_id,
            ]);

            return response()->json([
                'status' => 'ok',
                'res'    => $res,
            ], 201);

        } catch (ValidationException $exception) {
            return response()->json($exception->errors(), 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()
            ], $th->getCode() && $th->getCode() > 0 && $th->getCode() < 500 ? $th->getCode() : 500);
        }
    }

    public function sendNotification(Contact $target, Contact $originator, string $title, string $text, $bulk_id = null): bool
    {
        if (!$target->deviceToken) return false;
        $messaging = $this->factory->createMessaging();
        $newMessage = CloudMessage::withTarget('token', $target->deviceToken)
            ->withNotification(Notification::create($title, $text))
            ->withDefaultSounds();
        $res = $messaging->send($newMessage);
        $name = $res['name'] ?? '';
        // notification log
        $this->firebaseNotificationLog($name, $target->deviceToken, $title, $text, [
            'table_name' => $originator->table,
            'table_id'   => $originator->table_id,
            'bulk_id' => $bulk_id
        ]);
        return true;
    }

    /**
     * @throws \Kreait\Firebase\Exception\MessagingException
     * @throws \Kreait\Firebase\Exception\FirebaseException
     */
    public function newLocationNotification(VendorLocation $location): bool
    {
        $topic = $location->city;
        if (empty($topic)) return false;

        try {
            $title = "Truck available";
            $text = "A truck showing up in your area at " . (format_date($location->start_date, 'h:i A'));

            $messaging = $this->factory->createMessaging();

            $newMessage = CloudMessage::withTarget('topic', $topic)
                ->withNotification(Notification::create($title, $text))
                ->withDefaultSounds();

            $res = $messaging->send($newMessage);
            $name = $res['name'] ?? '';

            // notification log
            $this->firebaseNotificationLogTopic($name, $topic, $title, $text, [
                'table_id'   => $location->vendor_id,
                'table_name' => 'vendors'
            ]);
            return true;
        } catch (\Exception $exception) {
            return false;
        }
    }

    public function subscribeTopic($topic, $token)
    {
        if (empty($token)) return false;

        try {
            $messaging = $this->factory->createMessaging();
            return $messaging->subscribeToTopic($topic, $token);
        } catch (\Exception $exception) {
            return false;
        }
    }


    /**
     * Create firebase notification log
     * @param string $name
     * @param string $deviceToken
     * @param string $title
     * @param string $text
     * @param array $contact
     * @return void
     */
    private function firebaseNotificationLog(string $name, string $deviceToken, string $title, string $text, array $contact): void
    {
        $notification = new FirebaseNotification();
        $notification->message_id = substr($name, strrpos($name, '/') + 1);
        $notification->name = $name;
        $notification->deviceToken = $deviceToken;
        $notification->title = $title;
        $notification->body = $text;
        $notification->config = [
            'withDefaultSounds' => true
        ];
        $notification->table_id = $contact['table_id'];
        $notification->table_name = $contact['table_name'];
        $notification->bulk_id = $contact['bulk_id'] ?? null;
        $notification->save();
    }

    /**
     * Create firebase notification log
     * @param string $name
     * @param string $topic
     * @param string $title
     * @param string $text
     * @param array $contact
     * @return void
     */
    private function firebaseNotificationLogTopic(string $name, string $topic, string $title, string $text, array $contact): void
    {
        $notification = new FirebaseNotification();
        $notification->message_id = substr($name, strrpos($name, '/') + 1);
        $notification->name = $name;
        $notification->topic = $topic;
        $notification->title = $title;
        $notification->body = $text;
        $notification->config = [
            'withDefaultSounds' => true
        ];
        $notification->table_id = $contact['table_id'];
        $notification->table_name = $contact['table_name'];
        $notification->save();
    }

    /**
     * @param Request $request
     * @return \Illuminate\Database\Eloquent\Builder|Contact|Model|null
     */
    private function getTargetUser(Request $request)
    {
        return Contact::query()->where([
            'table' => $request->input('table_to'),
            'table_id' => $request->input('table_to_id'),
        ])->where('is_deleted', 0)->first();
    }

    /**
     * Sends bulk notifications to nearby location clients
     * @param Request $request
     */
    public function blastNearby(Request $request) {
        try {
            $loggedUser = $this->getCurrentUser($request);
            $activeLocation = $loggedUser->activeLocation();
            $this->validateRequest($request, $loggedUser, $activeLocation);
            // get exact coordinates of active location
            $vendorZip = $activeLocation->zip_code ?: $this->getLocationZip($activeLocation);
            throw_unless($vendorZip, new \Exception("Unable to locate your current location."));
            // get all the clients within the radius 30 miles
            $clients = $this->getAvailableClients($vendorZip);
            // create bulk
            $bulk = $this->createBulk($loggedUser, $activeLocation, $request);
            // get notification channels sms/firebase/email
            foreach ($clients as $client) {
                // send notification
                $this->sendNotification($client, $loggedUser, '', TemplateMerge::makeTempTemplate($request->message, [
                    'truck_name' => $loggedUser->user()->name
                ]), $bulk->id);
            }
            $bulk->withCount('notifications');
            return response(['message' => 'Notification sent successfully.', 'bulk' => $bulk], 201);
        } catch (TokenInvalidException $exception) {
            return response(['message' => 'login to continue...'], 401);
        } catch (\Throwable $throwable) {
            return response(['message' => $throwable->getMessage()], 500);
        }
    }

    /**
     * @throws \Throwable
     */
    private function validateRequest(Request $request, Contact $loggedUser, $activeLocation = null)
    {
        $this->validate($request, [
            'is_sms' => 'nullable|boolean',
            'is_firebase' => 'nullable|boolean',
            'is_email' => 'nullable|boolean',
            'message' => 'required',
        ]);
        $bulk = FirebaseBulk::query()
            ->where('vendor_id', $loggedUser->table_id)
            ->where('created_at', '>', now()->subMinutes( 30)->format('Y-m-d H:i:s'))
            ->first();
        $min_left = now()->diffInMinutes($bulk->created_at ?? null);
        throw_if($bulk, new \Exception("You have to wait for $min_left minute(s) before sending another notification."));
        throw_unless($activeLocation, new \Exception("Unable to locate your current location."));
    }

    private function getLocationZip(LocationLog $activeLocation)
    {
        $client = new Client(['base_uri' => 'https://maps.googleapis.com/']);
        $response = $client->get('maps/api/geocode/json', [
            'query' => [
                'address' => "$activeLocation->add1, $activeLocation->city, $activeLocation->state",
                'key' => google_api_key()
            ]
        ]);
        $decoded = json_decode((string) $response->getBody(), true);
        if (isset($decoded['results'])) {
            foreach ($decoded['results'] as $result) {
                if (!isset($result['address_components'])) continue;
                foreach ($result['address_components'] as $component) {
                    if(!isset($component['types'])) continue;
                    if (!in_array('postal_code', $component['types'])) continue;
                    return $component['long_name'];
                }
            }
        }
        return false;
    }

    private function getAvailableClients($vendorZip): array
    {
        $client = new Client(['base_uri' => 'https://www.zipcodeapi.com/']);
        $key = zipcode_api_key();
        $response = $client->get("rest/$key/radius.json/$vendorZip/30/miles");
        $decoded = json_decode((string) $response->getBody(), true);
        if (!isset($decoded['zip_codes'])) {
            return [];
        }
        $zips = array_column($decoded['zip_codes'], 'zip_code');
        $locations = LocationLog::query()->distinct()
            ->select('table_name', 'table_id')
            ->where('table_name', 'clients')
            ->whereIn('zip_code', $zips)
            ->with('client:id', 'client.contact:table_id,table,deviceToken')
            ->get();
        $contacts = $locations->pluck('client.contact');
//        dd($contacts);
        return $contacts->all();
    }

    private function createBulk(Contact $loggedUser, LocationLog $activeLocation, Request $request)
    {
        return FirebaseBulk::query()->create([
            'vendor_id' => $loggedUser->table_id,
            'is_sms' => $request->is_sms,
            'is_firebase' => $request->is_firebase,
            'is_email' => $request->is_email,
            'radius' => 30,
            'lat' => $activeLocation->lat,
            'lng' => $activeLocation->lng,
            'add1' => $activeLocation->add1,
            'add2' => $activeLocation->add2,
            'city' => $activeLocation->city,
            'state' => $activeLocation->state,
            'zip' => $activeLocation->zip_code,
        ]);
    }
}
