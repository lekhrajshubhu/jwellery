<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce;

use Stripe\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Config;
use Systha\Jwellery\Domains\Auth\Models\Client;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Systha\Jwellery\Domains\Shared\Models\EcommFile;
use Systha\Jwellery\Domains\Shared\Models\VendorLocation;
use Systha\Jwellery\Domains\Shared\Models\Inventory;
use Systha\Jwellery\Domains\Shared\Models\InvoiceHead;
use Systha\Jwellery\Domains\Shared\Models\VendorTemplate;
use Systha\Jwellery\Domains\Shared\Models\ShipToAddress;
use Systha\Jwellery\Domains\Shared\Models\ShipFromAddress;
use Systha\Jwellery\Domains\Shared\Models\ShippingPackage;
use Systha\Jwellery\Domains\Shared\Models\EcommerceShipping;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\Usps;
use Systha\systhaecommerce\Mail\ShippingRequestSentMail;
use Systha\Jwellery\Domains\Shared\Services\ShippingAPI\USPS\TrackConfirm;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\Rating\Rating;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\Tracking\Tracking;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Address\Address;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\ShipTo;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Package;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Service;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Shipper;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\Shipping\ShipAccept;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\ShipFrom;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Shipment;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\UnitOfMeasurement;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\Shipping\ShipConfirm;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\Shipping\VoidShipment;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\PackageWeight;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\PackagingType;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Payment\RateInformation;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\ReferenceNumber;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Payment\PaymentInformation;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Apis\AddressValidation\AddressValidation;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Label\LabelSpecification;
use Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\ShipmentServiceOptions\LabelDelivery;

class ApiShippingController extends Controller
{

    /**
     * Current Active Template
     *
     * @var VendorTemplate $template
     */
    protected $template;

    /**
     * Owner vendor of current active template3
     *
     * @var Vendor $vendor
     */
    protected $vendor;



    public function __construct()
    {
        $h = request()->getHttpHost();
        $host = $h;
        if (strpos($h, 'www.') !== false) {
            $indexof = strpos($h, 'www.') + 4;
            $host = substr($h, $indexof, strlen($h) - 1);
        }
        $temp = VendorTemplate::where('host', $host)->where('is_active', 1)->where('is_deleted', 0)->first();
        $this->template = $temp;
        $this->vendor = $temp->vendor;
    }

    protected function upsShipperNumber(): string
    {
        return default_company('ups_shipper_number');
    }

    protected function uspsShipperNumber(): string
    {
        return default_company('usps_username');
    }

    // protected function uspsShipper(Type $var = null)
    // {
    //     # code...
    // }

    public function createShipping(Client $client, Vendor $vendor = null, Order $order, $items, string $provider)
    {
        $vendor = null;
        if (strtolower($provider) === 'ups') {
            return $this->createUpsShipping($client, $vendor, $order, $items);
        }

        if (strtolower($provider) === 'usps') {
            return $this->createUspsShipping($client, $vendor, $order, $items);
        }

        if (strtolower($provider) === 'fedex') {
            return $this->createFedexShipping($client, $vendor, $order, $items);
        }
    }


    protected function createUpsShipping(Client $client, Vendor $vendor = null, Order $order, $items)
    {
        // DB::beginTransaction();
        // try {
            $deliveryaddress = $this->verifyUpsAddress($order);
            // save shipment data in database
            $shipment = $this->createUpsShipment($client, $deliveryaddress, $vendor, $items);
            if (isset($shipment['errors'])) {
                return response([$shipment['errors']], 500);
            }
            return $shipment;
            // dd($shipment);
        //     DB::commit();
        // } catch (\Throwable $th) {
        //     DB::rollBack();
        //     return response(['message' => $th->getMessage(), 'line' => $th->getLine(), 'file' => $th->getFile(), 'all' => $th], 200);
        // }
    }



    public function createShippingTest(Request $request)
    {
        $tracking_number = '1Z12345E0390515214';
        $trackingResponse = (new Tracking)
            ->usingTrackingNumber($tracking_number)
            ->track();


        if ($trackingResponse->noTrackingInformationAvailable()) {
            return response(['message' => 'Sorry! This package cannot be tracked currently due to some reasons.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->invalidTrackingNumber()) {
            return response(['message' => 'Sorry! The tracking number you provided is invalid. Please provide a valid tracking number.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->failed()) {
            return response(['message' => 'Sorry! The tracking failed.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        $shipment = $trackingResponse->shipment;

        $pickupDate = $shipment->pickup_date;

        $isPickedUp = $shipment->isPickedUp();

        $referenceNumber = $shipment->reference_number;

        $referenceCode = $referenceNumber->code;

        // Gives multiple items processed for this shipping request. If only one item is present it will be inside an array.
        $packages = $shipment->packages;

        foreach ($packages as $package) {
            $activities = $package->activities;

            $packageIsDelivered = $package->isDelivered();

            // If delivered
            $signedBy = $package->signedForByName();

            $packageIsPickedUp = $package->isPickedUp();


            foreach ($activities as $activity) {
                $activityDate = $activity->date_time;
                $activityStatus = $activity->status;

                $activityStatusCode = $activity->status->status_type->code; // 'D' => Delivered, 'P' => Picked

                $activitySignedBy = $activity->signed_for_by_name;

                // Convenience method for determining if it is a "pickup" activity.
                $activity->isPickup();

                // Convenience method for determining if it is a "delivered" activity.
                $activity->isDelivered();
            }
        }

        dd($trackingResponse);
    }

    protected function verifyUpsAddress(Order $order)
    {
        $address = new Address([
            'address_line_1' => $order->shippingAddr->add1 ??"",
            'city' => $order->shippingAddr->city??"",
            'state' => $order->shippingAddr->state??"",
            'postal_code' => $order->shippingAddr->zip??"",
            'country_code' => $order->shippingAddr->country ?? 'US',
        ]);

        $response = (new AddressValidation)
            ->usingAddress($address)
            ->validate();
        $sanitizedAddress = $response->candidates;
        if (isset($response->candidates[0])) {
            $sanitizedAddress = $response->candidates[0];
        };

        return [
            'address_line' => (gettype($sanitizedAddress['address_line'])==='array')?$sanitizedAddress['address_line'][0]:$sanitizedAddress['address_line'],
            'region' => $sanitizedAddress['region'],
            'city' => $sanitizedAddress['political_division2'],
            'state' => $sanitizedAddress['political_division1'],
            'zipcode' => $sanitizedAddress['postcode_primary_low'],
            'zip_extended' => $sanitizedAddress['postcode_extended_low'],
            'country_code' => $sanitizedAddress['country_code'],
        ];
    }

    protected function generateShipment($vendor, $items, $client, $deliveryaddress)
    {
        $pt = request()->package_type??'CUSTOMER_SUPPLIED_PACKAGE';
        $pktype = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\PackagingType::$pt");
        $packaging_type = new PackagingType;
        $packaging_type->code = $pktype;
        $ser = request()->service_type??'GROUND';
        $servicetype = new Service;
        $sertypecode = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Service::$ser");
        $servicetype->code = $sertypecode;
        $weight = request()->weight;
        $wt_unit = request()->wt_unit;
        // $location = VendorLocation::find($request->location_id);
        if($vendor) {
            $location = $vendor->address;
            if($location) {
                $shipfromaddress =  new Address([
                    'address_line1' => $location->add1,
                    'city' => $location->city,
                    'state' => $location->state,
                    'postal_code' => $location->zip,
                    'country_code' => $location->country ?? 'US',
                ]);
            }else {
                $shipfromaddress  = new Address([
                    'address_line_1' => '3221 Pale Rider Pass',
                    'city' => 'LEANDER',
                    'state' => 'TX',
                    'postal_code' => '78641',
                    'country_code' => 'US'
                ]);

            }
        }else {
            $shipfromaddress  = new Address([
                'address_line_1' => '3221 Pale Rider Pass',
                'city' => 'LEANDER',
                'state' => 'TX',
                'postal_code' => '78641',
                'country_code' => 'US'
            ]);
        }

        // $weight = 0;
        $reference_no = '';
        // foreach ($items as $item) {
        //     $reference_no = $item->order->order_no;
        //     $weight += $item->inventory->product->weight;
        // }
        if ($wt_unit == 'kg') {
            $weight = $weight*2.20462;
        }
        $shipper = new Shipper([
            'shipper_number' => $this->upsShipperNumber(),
            'name' => !is_null($vendor)?$vendor->name:'Systha Tech',
            'address' => $shipfromaddress
        ]);
        $shipTo = new ShipTo([
                'company_name' => $client->fullName,
                'attention_name' => $client->fullName,
                'address' => new Address([
                    'address_line1' => $deliveryaddress['address_line'],
                    'city' => $deliveryaddress['city'],
                    'state' => $deliveryaddress['state'],
                    'postal_code' => $deliveryaddress['zipcode'],
                    'country_code' => $deliveryaddress['country_code'] ?? 'US',
                ]),
            ]);
        $shipment = new Shipment([
            'shipper' => $shipper,

            'ship_to' => $shipTo,

            'ship_from' => new ShipFrom([
                'company_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'attention_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'address' => $shipfromaddress,
            ]),

            'service' => $servicetype,

            'description' => 'Shipment Description',

            'payment_information' => PaymentInformation::prepaidForAccount($this->upsShipperNumber()),

            'packages' =>  $package = new Package([
                'packaging_type' => $packaging_type,
                'description' => 'Package description', // Required for return shipments
                'reference_number' => new ReferenceNumber([
                    'value' => $reference_no,
                    'barcode' => true,
                ]),
                'package_weight' => new PackageWeight([
                    'weight' => $weight != 0 ? $weight : '10.00', // UOM defaults to LBS
                    'unit_of_measurement' => [
                        'code' => UnitOfMeasurement::LBS
                    ], // UOM defaults to LBS
                ]),
                // 'is_large_package' => true,
            ]),

            'shipment_service_options' => [
                'label_delivery' => new LabelDelivery([
                    'label_links' => true,
                ]),
            ],

        ]);

        return $shipment;
    }

    protected function createUpsShipment( Client $client, array $deliveryaddress, Vendor $vendor = null, array $items) //needs request
    {
        $pt = request()->package_type??'CUSTOMER_SUPPLIED_PACKAGE';
        $pktype = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\PackagingType::$pt");
        $packaging_type = new PackagingType;
        $packaging_type->code = $pktype;
        $ser = request()->service_type??'GROUND';
        $servicetype = new Service;
        $sertypecode = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Service::$ser");
        $servicetype->code = $sertypecode;
        $weight = request()->weight;
        $wt_unit = request()->wt_unit;
        // $location = VendorLocation::find($request->location_id);
        $location = $vendor?$vendor->address:null;
        if(!$location) {
            $shipfromaddress  = new Address([
                'address_line_1' => '3221 Pale Rider Pass',
                'city' => 'LEANDER',
                'state' => 'TX',
                'postal_code' => '78641',
                'country_code' => 'US'
            ]);
        }else {
            $shipfromaddress =  new Address([
                'address_line_1' => $location->add1,
                'city' => $location->city,
                'state' => $location->state,
                'postal_code' => $location->zip,
                'country_code' => $location->country ?? 'US',
            ]);
        }

        // $weight = 0;
        $reference_no = '';
        foreach ($items as $item) {
            $reference_no = $item->order->order_no;
        }
        if ($wt_unit == 'kg') {
            $weight = $weight*2.20462;
        }
        $shipper = new Shipper([
            'shipper_number' => $this->upsShipperNumber(),
            'name' => !is_null($vendor)?$vendor->name:'Systha Tech',
            'phone_number' => !is_null($vendor)?($vendor->contact? $vendor->contact->phone_no:''):'',
            'address' => $shipfromaddress
        ]);
        $shipTo = new ShipTo([
                'company_name' => $client->fullName,
                'attention_name' => $client->fullName,
                'address' => new Address([
                    'address_line1' => $deliveryaddress['address_line'],
                    'city' => $deliveryaddress['city'],
                    'state' => $deliveryaddress['state'],
                    'postal_code' => $deliveryaddress['zipcode'],
                    'country_code' => $deliveryaddress['country_code'] ?? 'US',
                ]),
            ]);
        $shipment = new Shipment([
            'shipper' => $shipper,

            'ship_to' => $shipTo,

            'ship_from' => new ShipFrom([
                'company_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'attention_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'address' => $shipfromaddress,
            ]),

            'service' => $servicetype,

            'description' => 'Shipment Description',

            'payment_information' => PaymentInformation::prepaidForAccount($this->upsShipperNumber()),

            'packages' => new Package([
                'packaging_type' => $packaging_type,
                'description' => 'Package description', // Required for return shipments
                'reference_number' => new ReferenceNumber([
                    'value' => $reference_no,
                    'barcode' => true,
                ]),
                'package_weight' => new PackageWeight([
                    'weight' => ($weight != 0) ? $weight : '10.00', // UOM defaults to LBS
                    'unit_of_measurement' => 'LBS',
                ]),
                // 'is_large_package' => true,
            ]),

            'shipment_service_options' => [
                'label_delivery' => new LabelDelivery([
                    'label_links' => true,
                ]),
            ],

        ]);
        if (default_company('ups_negotiated_rates')) {
            $shipment->rate_information = new RateInformation([
                'negotiated_rates' => true,
            ]);
        }
        try {
            $shipConfirmResponse = (new ShipConfirm)
                ->withShipment($shipment)
                ->withLabelSpecification(LabelSpecification::asGIF())
                ->getDigest();
        } catch (\Systha\systhaecommerce\Lib\ShippingAPI\UPS\Exceptions\RequestFailed $e) {
            return ['errors' => ['message' => $e->getMessage(), 'code' => $e->getCode()]];
        }
        // tracking number
        $identification_number = $shipConfirmResponse->shipment_identification_number;

        $digest = $shipConfirmResponse->shipment_digest;

        try {
            $shipAcceptResponse = (new ShipAccept)
                ->usingShipmentDigest($digest)
                ->createShipment();
        } catch (\Systha\systhaecommerce\Lib\ShippingAPI\UPS\Exceptions\RequestFailed $e) {
            return ['errors' => ['message' => $e->getMessage(), 'code' => $e->getCode()]];
        }

        $dbShippingEntry = $this->createShippingEntry($items, $shipAcceptResponse, 'UPS', $shipper, $shipTo);
        $this->generateShippingInvoice($dbShippingEntry, $items);
        $this->sendShippedMail($dbShippingEntry, $client);

    }

    protected function createShippingEntry($items, $response, $type = 'UPS', $shipper, $shipTo)
    {
        $order = $items[0]->order;
        $client = $order->client;
        $package = $response->packages->first();
        $fileName = date('Y-m-d') . uniqid() . '_shipping_label_' . $order->order_no . '.png';

        $path = storage_path('shipping/labels');
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        \File::put($path . '/'.$fileName, base64_decode($package->label_image->graphic_image));
        $shippingEntry = EcommerceShipping::create([
            'client_id' => $client->id,
            'shipment_provider' => $type,
            'total_weight' => $response->billing_weight->weight,
            'weight_unit_code' => $response->billing_weight->unit_of_measurement['code'],
            'shipment_identification_number' => $response->shipment_identification_number,
            'order_id' => $order->id,
            'total_charge' => $response->shipment_charges->last()->monetary_value,
            'created_at' => date('Y-m-d H:i:s'),
            'base64_label' => $package->label_image->graphic_image,
            'image_format' => $package->label_image->label_image_format->code,
            'tracking_number' => $package->tracking_number,
        ]);

        $from = ShipFromAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $shipper->address->address_line_1,
            'city' => $shipper->address->city,
            'state' => $shipper->address->state,
            'postal_code' => $shipper->address->postal_code,
            'country_code' => $shipper->address->country_code,
            'name' => $shipper->name,
        ]);


        $to = ShipToAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $shipTo->address->address_line1,
            'city' => $shipTo->address->city,
            'state' => $shipTo->address->state,
            'postal_code' => $shipTo->address->postal_code,
            'country_code' => $shipTo->address->country_code,
            'name' => $shipTo->company_name,

        ]);
        foreach ($items as $key =>  $item) {
            $order = $item->order;

            $item->update([
                'is_shipped' => 1,
                'tracking_no' => $package->tracking_number,
            ]);

            $shippedpackage = ShippingPackage::create([
                'ecommerce_shipping_id' => $shippingEntry->id,
                'order_item_id' => $item->id,
                'tracking_number' => $package->tracking_number,
                'image_format' => $package->label_image->label_image_format->code,
                'base64_label' => $package->label_image->graphic_image,
                'html_image' => $package->label_image->html_image, // GIF
                'shipping_status' => 'shipped',
                'storage_file_name' => $fileName,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($order->items()->where(['is_shipped' => 0])->count()) {
                $order->update([
                    'shipping_status' => 'partially_shipped'
                ]);
            }else {
                $order->update([
                    'shipping_status' => 'shipped'
                ]);
            }

        }



        return $shippingEntry;
    }


    protected function sendShippedMail($shipment, $client)
    {
        Mail::to($client->email)->send((new ShippingRequestSentMail($shipment, $shipment))->subject("Thank you for shopping with us."));
        // \Mail::send('Ecommerce::mail.shipment-created', ['shipping' => $shippingEntry], function($message) use ($client, $shipment) {
        //     $message->to($client->email, $client->fullName);
        //     $message->cc('nabin@shubhu.com', 'Nabin Sapkota');
        //     // $message->bcc('john@johndoe.com', 'John Doe');
        //     $message->replyTo('info@systhatech.com', 'Systha Tech Pvt. Ltd.');
        //     $message->subject('Your Shipping has been requested!');
        //     foreach ($shipment->packages as $package) {
        //         if ($package->storage_file_name) {
        //             $attachment = storage_path('shipping/labels/'.$package->storage_file_name);
        //             $message->attach($attachment);
        //         }
        //     }
        // });
    }


    public function getTrackingData(Request $request, Order $order)
    {

        // TEST
        // $tracking_no = "1Z12345E0291980793"; //ups
        $tracking_no = 'EJ958083578US'; //usps

        return $this->trackUspsPackage($tracking_no, $order);

        // LIVE
        // if(! $order->shipping()->count()) {
        //     return response(['message' => 'Order is not shipped!'], 422);
        // }

        // commented for testing
        // $shipping = $order->shipping()->first();
        // $tracking_no = $shipping->tracking_no;
        // switch ($shipping->shipment_provider) {
        //     case 'UPS':
        //         return $this->trackUpsPackage($tracking_no, $order);
        //         break;
        //     case 'USPS':
        //         return $this->trackUspsPackage($tracking_no, $order);
        //         break;
        //     case 'FEDEX':
        //         return $this->trackFedexPackage($tracking_no, $order);
        //         break;
        //     default:
        //         return $this->trackUspsPackage($tracking_no, $order);
        //         break;
        // }

    }

    public function trackUspsPackage(string $tracking_no, Order $order)
    {
        $tracking = new TrackConfirm($this->uspsShipperNumber());

        $tracking->setTestMode(true);

        $tracking->addPackage($tracking_no);

        $tracking->getTracking();
        if ($tracking->isSuccessful()) {
            return response()->json([
                'tracking' => $tracking,
                'order' => $order,
                'shipped_by' => 'usps'
            ]);
        }else {
            return response(['message' => $tracking->getErrorMessage()], 500);
        }
    }

    public function trackUpsPackage(string $tracking_no, Order $order)
    {
        $tr_response = $trackingResponse = (new Tracking)
            ->usingTrackingNumber($tracking_no)
            ->track();

        if ($trackingResponse->noTrackingInformationAvailable()) {
            return response(['message' => 'Sorry! This package cannot be tracked currently due to some reasons.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->invalidTrackingNumber()) {
            return response(['message' => 'Sorry! The tracking number you provided is invalid. Please provide a valid tracking number.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->failed()) {
            return response(['message' => 'Sorry! The tracking failed.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }
        return response()->json([
            'tracking' => $tr_response,
            'order' => $order,
            'shipped_by' => 'ups'
        ], 200);
    }

    protected function trackUpsPackages(string $tracking_number)
    {
        $trackingResponse = (new Tracking)
            ->usingTrackingNumber($tracking_number)
            ->track();

        if ($trackingResponse->noTrackingInformationAvailable()) {
            return response(['message' => 'Sorry! This package cannot be tracked currently due to some reasons.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->invalidTrackingNumber()) {
            return response(['message' => 'Sorry! The tracking number you provided is invalid. Please provide a valid tracking number.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        if ($trackingResponse->failed()) {
            return response(['message' => 'Sorry! The tracking failed.', 'error_code' => $trackingResponse->error_code, 'description' => $trackingResponse->error_description], 500);
        }

        // send information to the client using following data;

        $shipment = $trackingResponse->shipment;

        $pickupDate = $shipment->pickup_date;

        $isPickedUp = $shipment->isPickedUp();

        $referenceNumber = $shipment->reference_number;

        $referenceCode = $referenceNumber->code;

        // Gives multiple items processed for this shipping request. If only one item is present it will be inside an array.
        $packages = $shipment->packages;

        foreach ($packages as $package) {
            $activities = $package->activities;

            $packageIsDelivered = $package->isDelivered();

            // If delivered
            $signedBy = $package->signedForByName();

            $packageIsPickedUp = $package->isPickedUp();


            foreach ($activities as $activity) {
                $activityDate = $activity->date_time;
                $activityStatus = $activity->status;

                $activityStatusCode = $activity->status->status_type->code; // 'D' => Delivered, 'P' => Picked

                $activitySignedBy = $activity->signed_for_by_name;

                // Convenience method for determining if it is a "pickup" activity.
                $activity->isPickup();

                // Convenience method for determining if it is a "delivered" activity.
                $activity->isDelivered();
            }
        }

        return $trackingResponse;
    }


    protected function voidEntireUpsShipment(string $tracking_no)
    {
        $voidResponse = (new VoidShipment)
            ->usingShipmentIdentificationNumber('YOUR TRACKING NUMBER')
            ->void();

        if ($voidResponse->status->successful()) {
            return response(['message' => 'Entire Shipment is voided!'], 200);
        }

        if ($voidResponse->failed()) {
            return response(['message' => 'There was an error while voiding shipment!'], 500);
        }
    }


    protected function voidPackageInUpsShipment(string $tracking_no, array $package_tracking_numbers)
    {
        $responseArray = [];
        foreach ($package_tracking_numbers as $pkg_tracking_no) {
            $packageVoidResponse = (new VoidShipment)
                ->usingShipmentIdentificationNumber($tracking_no)
                ->usingTrackingNumbers([$pkg_tracking_no])
                ->void();

            array_push($responseArray, [$pkg_tracking_no => $packageVoidResponse->status->successful()]);
        }

        return response(['message' => 'Shipment Partially voided!'], 200);
    }



    public function generateShippingInvoice($shippingEntry, $items)
    {
        $invoice = InvoiceHead::create([
            'table_name' => 'ecommerce_shippings',
            'table_id' => $shippingEntry->id,
            'client_id' => $shippingEntry->client_id,
            'invoice_no' => $this->invoiceNo(),
            'vendor_id' => $shippingEntry->vendor_id ?? NULL,
            'amount' => $shippingEntry->total_charge,
            'created_at' => date('Y-m-d H:i:s'),
            'userc_id' => Auth::id() ?: NULL
        ]);

        foreach ($items as $key => $item) {
            $invoice->items()->create([
                'vendor_id' => $invoice->vendor_id,
                'quantity' => $item->quantity,
                'amount' => $item->amount,
                'created_at' => $invoice->created_at,
                'userc_id' => $invoice->userc_id,
            ]);
        }

        return $invoice;
    }


    public function invoiceNo()
    {
        $inv = InvoiceHead::where('is_deleted', 0)->orderByDesc('created_at')->first();
        if (!$inv) {
            $iterate = 1;
        } else {
            $iterate = (int)str_replace('#INV-', "", $inv->invoice_no) + 1;
        }
        return "#INV-" . str_pad($iterate, 5, 0, STR_PAD_LEFT);
    }

    public function calculateUpsShipping(Request $request, $vendor = null)
    {
        $pt = 'CUSTOMER_SUPPLIED_PACKAGE';
        $pktype = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\PackagingType::$pt");
        $packaging_type = new PackagingType;
        $packaging_type->code = $pktype;
        $ser = 'GROUND';
        $servicetype = new Service;
        $sertypecode = constant("Systha\systhaecommerce\Lib\ShippingAPI\UPS\Entity\Shipment\Service::$ser");
        $servicetype->code = $sertypecode;
        $weight = 0;
        $wt_unit = $request->wt_unit??'kg';
        // $location = VendorLocation::find($request->location_id);
        if($vendor) {
            $location = $vendor->address;
            if($location) {
                $shipfromaddress =  new Address([
                    'address_line1' => $location->add1,
                    'city' => $location->city,
                    'state' => $location->state,
                    'postal_code' => $location->zip,
                    'country_code' => $location->country ?? 'US',
                ]);
            }else {
                $shipfromaddress  = new Address([
                    'address_line_1' => '3221 Pale Rider Pass',
                    'city' => 'LEANDER',
                    'state' => 'TX',
                    'postal_code' => '78641',
                    'country_code' => 'US'
                ]);

            }
        }else {
            $shipfromaddress  = new Address([
                'address_line_1' => '3221 Pale Rider Pass',
                'city' => 'LEANDER',
                'state' => 'TX',
                'postal_code' => '78641',
                'country_code' => 'US'
            ]);
        }

        foreach ($request->invs as $item) {
            $inventory = Inventory::find($item);
            $weight += $inventory->product->weight;
        }
        if ($wt_unit == 'kg') {
            $weight = $weight*2.20462;
        }
        $shipper = new Shipper([
            'shipper_number' => $this->upsShipperNumber(),
            'name' => !is_null($vendor)?$vendor->name:'Systha Tech',
            'address' => $shipfromaddress
        ]);
        $shipTo = new ShipTo([
                'company_name' => $request->fname. $request->lname,
                'attention_name' => $request->fname. $request->lname,
                'address' => new Address([
                    'address_line1' => $request->add1,
                    'city' => $request->city,
                    'state' => $request->state,
                    'postal_code' => $request->zip,
                    'country_code' => $request->country ?? 'US',
                ]),
            ]);
        $shipment = new Shipment([
            'shipper' => $shipper,

            'ship_to' => $shipTo,

            'ship_from' => new ShipFrom([
                'company_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'attention_name' => !is_null($vendor)?$vendor->name:'Systha Tech',
                'address' => $shipfromaddress,
            ]),

            'service' => $servicetype,

            'packages' =>  $package = new Package([
                'packaging_type' => $packaging_type,
                'package_weight' => new PackageWeight([
                    'weight' => $weight != 0 ? $weight : '5.00',
                    'unit_of_measurement' => [
                        'code' => UnitOfMeasurement::LBS
                    ],
                ]),
            ]),

        ]);

        try {
            $ratingResponse = (new Rating)
                ->withShipment($shipment)
                ->getRate();
        } catch(\Systha\systhaecommerce\Lib\ShippingAPI\UPS\Exceptions\RequestFailed $e) {
            return ['errors' => ['message' => $e->getMessage(), 'code' => $e->getCode()]];
        }

        return response(['method' => 'UPS', 'price' => $ratingResponse->rated_shipment['total_charges']['monetary_value']], 200);
    }

    public function calculateUspsShipping(Request $request , $vendor = null)
    {
        $weight = 0;
        $wt_unit = $request->wt_unit??'kg';
        foreach ($request->invs as $item) {
            $inventory = Inventory::find($item);
            $weight += $inventory->product->weight;
        }
        if ($wt_unit == 'kg') {
            $weight = ($weight/1000)*2.20462;
        }
        $zip = '78641';
        if ($vendor) {
            $location = $vendor->address;
            if ($location) {
                $zip = $location->zip;
            }
        }
        $pounds = floor($weight);
        $ounces = $weight - $pounds;
        $rates = new Usps();
        $pkg_array = [];
        $pkg_array['pounds'] = $pounds;
        $pkg_array['ounces'] = $ounces;
        $pkg_array['origin'] = $zip;
        $pkg_array['destination'] = $request->zip;
        $rate = $rates->getPkgRate($this->uspsShipperNumber(), $pkg_array);
        if (count($rate) == 1) {
            return response(['method' => 'USPS','price' => (float) $rate['rate']['Package']['Postage']['Rate']], 200);
        }else {
            return response(['method' => 'USPS','price' => (float) $rate[0]['rate']['Package']['Postage']['Rate']], 200);
        }
    }

    public function calculateShippingCost(Request $request)
    {

        $vendor = $this->vendor;
        $shipping_method = default_company('deafult_shipping_provider', 'USPS');
        if ($vendor) {
            $shipping_method = getVendorDefault('default_shipping_provider') ? : 'USPS';
        }
        switch (strtolower($shipping_method)) {
            case 'usps':
                return $this->calculateUspsShipping($request, $vendor);
                break;
            case 'ups':
                return $this->calculateUpsShipping($request, $vendor);
                break;
            case 'fedex':
                return $this->calculateFedexShipping($request, $vendor);
                break;

            default:
                return $this->calculateUspsShipping($request, $vendor);
                break;
        }

    }



    protected function createUspsShipping(Client $client, Vendor $vendor = null, Order $order, $items)
    {
        $destination_address = $this->uspsDestination($order);
        if (array_key_exists('error', $destination_address)) {
            return response(['message' => $destination_address['error']], 422);
        }
        $origin_address = $this->uspsOrigin($order, $vendor);
        if (array_key_exists('error', $origin_address)) {
            return response(['message' => $origin_address['error']], 422);
        }
        $price_array = $this->getUspsShippingRates($order, $origin_address, $destination_address);
        if (array_key_exists('error', $price_array)) {
            return response(['message' => $price_array['error']], 422);
        }
        $label = $this->generateUspsShippingLabel($order, $destination_address, $origin_address);
        if (array_key_exists('error', $label)) {
            return response(['message' => $label['error']], 422);
        }
        $set_shipping_price = $this->createUspsShippingEntries($label, $items, $order, $client, $price_array);
    }

    protected function uspsAddressLookup(Order $order)
    {
        dd('lookup');
        $data = ['Zip5' => $order->shippingAddr->zip];
        $lookup = new Usps();
        $req = $lookup->cityStateLookup($data);
        dd($req);
        return $req;
    }


    protected function uspsDestination(Order $order)
    {
        $data = [
            'Apartment' => $order->shippingAddr->apartment??'',
            'Address' => $order->shippingAddr->add2 . ' ' . $order->shippingAddr->add1,
            'City' => $order->shippingAddr->city,
            'State' => $order->shippingAddr->state,
            'Zip' => $order->shippingAddr->zip,
        ];

        $destination = new Usps();
        $return_add = $destination->validate($data);
        return $return_add;
    }


    protected function uspsOrigin(Order $order, Vendor $vendor = null)
    {
        $or_address = $vendor?$vendor->address:null;

        $data = [
            'Apartment' => $or_address?($or_address->apartment?:''):'',
            'Address' => $or_address?($or_address->add2.' '.$or_address->add1):'3221 Pale Rider Pass',
            'City' => $or_address? $or_address->city : 'LEANDER',
            'State' => $or_address ? $or_address->state: 'TX',
            'Zip' => $or_address ? $or_address->zip: '61197',
        ];
        $origin = new Usps();
        $return_add = $origin->validate($data);
        return $return_add;
    }


    protected function getUspsShippingRates(Order $order, $origin_address, $destination_address)
    {
        $weight = request()->weight;
        $wt_unit = request()->wt_unit;
        if ($wt_unit == 'kg') {
            $weight = $weight*2.20462;
        }
        $pounds = floor($weight);
        $ounces = $weight - $pounds;
        $rates = new Usps();
        $pkg_array = [];
        $pkg_array['pounds'] = $pounds;
        $pkg_array['ounces'] = $ounces;
        $pkg_array['origin'] = $origin_address['address']['Zip5'];
        $pkg_array['destination'] = $destination_address['address']['Zip5'];
        return $rates->getPkgRate($this->uspsShipperNumber(), $pkg_array);
    }

    protected function generateUspsShippingLabel($order, $destination_address, $origin_address)
    {
        $weight = request()->weight;
        $wt_unit = request()->wt_unit;
        $labels = new Usps();
        $fname = "Suman";
        $lname = "Thapa";
        if ($order->vendor) {
            $fullname = explode(' ', $order->vendor->name);
            $fname = $fullname[0];
            $lname = $fullname[count($fullname) -1];
        }
        $from = [
            'fname' => $fname,
            'lname' => $lname,
            'company' => $order->vendor? $order->vendor->name : 'Systha Tech LLC',
            'add2' => $origin_address['address']['Address2'],
            'city' => $origin_address['address']['City'],
            'state' => $origin_address['address']['State'],
            'zip' => $origin_address['address']['Zip5'],
        ];
        $to = [
            'name' => $order->client->fullName,
            'add2' => $destination_address['address']['Address2'],
            'city' => $destination_address['address']['City'],
            'state' => $destination_address['address']['State'],
            'zip' => $destination_address['address']['Zip5'],
            'apt' => isset($destination_address['address']['Address1'])?$destination_address['address']['Address1']:'',
        ];
        if ($wt_unit == 'kg') {
            $weight = $weight*2.20462;
        }
        $pounds = floor($weight);
        $ounces = $pounds * 16;
        $label = $labels->createEvsLabel($this->uspsShipperNumber(), $from, $to, $ounces);
        return $label;
    }


    protected function createUspsShippingEntries($uspslabel, $items, $order, $client, $prices)
    {
        $fileName = date('Y-m-d') . uniqid() . '_shipping_label_' . $order->order_no . '.png';

        $path = storage_path('shipping/labels');
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }

        \File::put($path . '/'.$fileName, $uspslabel->label);

        $shippingEntry = EcommerceShipping::create([
            'client_id' => $client->id,
            'shipment_provider' => 'USPS',
            'total_weight' => request()->weight,
            'weight_unit_code' => request()->wt_unit,
            'shipment_identification_number' => $uspslabel->tracking_no,
            'order_id' => $order->id,
            'total_charge' => isset($uspslabel->charge) ? $uspslabel->charge : $prices['rate']['Package']['Postage']['Rate'],
            'created_at' => date('Y-m-d H:i:s'),
            'base64_label' => $uspslabel->label,
            'image_format' => 'PDF',
            'tracking_number' => $uspslabel->tracking_no,
        ]);


        $from = ShipFromAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $order->shippingAddr->address_line_1,
            'city' => $order->shippingAddr->city,
            'state' => $order->shippingAddr->state,
            'postal_code' => $order->shippingAddr->zip,
            'country_code' => $order->shippingAddr->country_code?:'US',
            'name' => $order->vendor?$order->vendor->name:'Systha Tech',
        ]);


        $to = ShipToAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $order->billingAddr->address_line1,
            'city' => $order->billingAddr->city,
            'state' => $order->billingAddr->state,
            'postal_code' => $order->billingAddr->zip,
            'country_code' => $order->billingAddr->country_code?:'US',
            'name' => $client->fullName,

        ]);

        foreach ($items as $key =>  $item) {
            $order = $item->order;

            $item->update([
                'is_shipped' => 1,
                'tracking_no' => $uspslabel->tracking_no,
            ]);

            $shippedpackage = ShippingPackage::create([
                'ecommerce_shipping_id' => $shippingEntry->id,
                'order_item_id' => $item->id,
                'tracking_number' => $uspslabel->tracking_no,
                'image_format' => 'PDF',
                'base64_label' => $uspslabel->label,
                'html_image' => '',
                'shipping_status' => 'shipped',
                'storage_file_name' => $fileName,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($order->items()->where(['is_shipped' => 0])->count()) {
                $order->update([
                    'shipping_status' => 'partially_shipped'
                ]);
            }else {
                $order->update([
                    'shipping_status' => 'shipped'
                ]);
            }

        }

        return $shippingEntry;
    }



    // manual tracking number


    public function createManualShipping(Client $client, Vendor $vendor = null, Order $order, $items, $trackingNumber)
    {
        $shipAdd = $order->shippingAddr;
        $billAdd = $order->billingAddr;
        if (!$shipAdd) {
            $shipAdd = $client->address;
        }
        if (!$billAdd) {
            $billAdd = $client->address;
        }
        $weight = 0;
        foreach ($items as $key => $item) {
            $weight += $item->inventory->product->weight??0;
        }
        $shippingEntry = EcommerceShipping::create([
            'client_id' => $client->id,
            'shipment_provider' => 'manual',
            'total_weight' => $weight,
            'weight_unit_code' => 'GM',
            'shipment_identification_number' => $trackingNumber,
            'order_id' => $order->id,
            'total_charge' => 0.00,
            'created_at' => date('Y-m-d H:i:s'),
            'base64_label' => NULL,
            'image_format' => NULL,
            'tracking_number' => $trackingNumber,
        ]);


        $from = ShipFromAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $shipAdd->address_line_1,
            'city' => $shipAdd->city,
            'state' => $shipAdd->state,
            'postal_code' => $shipAdd->zip,
            'country_code' => $shipAdd->country_code?:'US',
            'name' => $order->vendor?$order->vendor->name:'Systha Tech',
        ]);


        $to = ShipToAddress::create([
            'ecommerce_shipping_id' => $shippingEntry->id,
            'address_line1' => $billAdd->address_line1,
            'city' => $billAdd->city,
            'state' => $billAdd->state,
            'postal_code' => $billAdd->zip,
            'country_code' => $billAdd->country_code?:'US',
            'name' => $client->fullName,

        ]);

        foreach ($items as $key =>  $item) {
            $order = $item->order;

            $item->update([
                'is_shipped' => 1,
                'tracking_no' => $trackingNumber,
            ]);

            $shippedpackage = ShippingPackage::create([
                'ecommerce_shipping_id' => $shippingEntry->id,
                'order_item_id' => $item->id,
                'tracking_number' => $trackingNumber,
                'image_format' => NULL,
                'base64_label' => NULL,
                'html_image' => '',
                'shipping_status' => 'shipped',
                'storage_file_name' => NULL,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            if ($order->items()->where(['is_shipped' => 0])->count()) {
                $order->update([
                    'shipping_status' => 'partially_shipped'
                ]);
            }else {
                $order->update([
                    'shipping_status' => 'shipped'
                ]);
            }

        }


        $this->generateShippingInvoice($shippingEntry, $items);
        $this->sendShippedMail($shippingEntry, $client);
    }
}
