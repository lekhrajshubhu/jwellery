<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Firebase;

use Illuminate\Http\Request;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Model;
use Systha\Jwellery\Domains\Shared\Models\Contact;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
// use Systha\Jwellery\Domains\Shared\Controllers\Payment\PaymentController;
use Illuminate\Validation\ValidationException;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\FirebaseNotification\Model\FirebaseNotification;
use Systha\vendorpackage\Controllers\Api\V2\FoodtruckBaseController;
// use Systha\Jwellery\Domains\Shared\Models\Contact;
// use Systha\Jwellery\Domains\Shared\Models\FirebaseNotification;
// use Systha\Jwellery\Domains\Shared\Models\LocationLog;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;
// use Systha\Jwellery\Domains\Shared\Models\VendorLocation;

class FirebaseNotificationApiController extends FoodtruckBaseController
{
    protected $factory;

    public function __construct()
    {
        if (file_exists(config('firebase.credentials.file')))
            $this->factory = (new Factory())->withServiceAccount(config('firebase.credentials.file'));
        else $this->factory = (new Factory());
    }

    /**
     * @throws \Throwable
     */
    private function getCurrentUser(Request $request): Contact
    {
        $user = auth('contact')->setToken($request->input('access_token'))->user();
        throw_unless($user, new \Exception("Please login to continue...", 401));
        return $user;
    }

    public function saveDeviceToken(Request $request): JsonResponse
    {
        try {
            $this->validate($request, [
                'deviceToken' => 'required'
            ]);

            $userContact = $this->getCurrentUser($request);
            $userContact->deviceToken = $request->input('deviceToken');
            $userContact->save();

            // location city
            $location = $userContact->activeLocation();
            // subscribe
            if ($location) {
                $this->subscribeTopic($location->city, $userContact->deviceToken);
            }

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

        } catch (ValidationException $exception) {
            return response()->json($exception->errors(), 422);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage()
            ], $th->getCode() && $th->getCode() > 0 && $th->getCode() < 500 ? $th->getCode() : 500);
        }
    }

    public function notifyOffline(Request $request): JsonResponse
    {
        try {
            $contact = $this->getCurrentUser($request);
            $userType = $contact->table == 'clients' ? 'Client' : 'Truck';
            $this->validate($request, [
                'message' => 'required',
                'table_to' => 'required',
                'table_to_id' => 'required'
            ]);

            $targetUser = $this->getTargetUser($request);

            throw_unless($targetUser, new \Exception("Target device not found"));
            throw_unless($targetUser->deviceToken, new \Exception("Target device not found"));
            throw_if($targetUser->activeLocation(), new \Exception("Target device is online"));

            $title = "A new message from $userType";
            $text = $request->input('message');

            $messaging = $this->factory->createMessaging();

            $newMessage = CloudMessage::withTarget('token', $targetUser->deviceToken)
                ->withNotification(Notification::create($title, $text))
                ->withDefaultSounds();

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

    public function sendNotification(Contact $target, Contact $originator, string $title, string $text): bool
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
}
