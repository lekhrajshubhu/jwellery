<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck;

use Exception;
use Illuminate\Http\Request;

class ProfileController implements AbstractProfileController
{
    /**
     * @var AbstractProfileController
     */
    protected $controller;

    public function __construct($user)
    {
        switch ($user->getTable()) {
            case 'clients':
                $this->controller = new ClientProfileController($user);
                break;
            case 'vendors':
                $this->controller = new TruckProfileController($user);
                break;
            case 'service_providers':
                $this->controller = new ServiceProviderProfileController($user);
                break;
            default:
                throw new Exception("ProfileController not found for {$user->getTable()}");
        }
    }
    public function Menus(){
        return $this->controller->Menus();
    }
    public function General()
    {
        return $this->controller->General();
    }

    public function Contact()
    {
        return $this->controller->Contact();
    }

    public function Address()
    {
        return $this->controller->Address();
    }

    public function Others()
    {
        return $this->controller->Others();
    }
    public function Locations()
    {
        return $this->controller->Locations();
    }

    public function WorkingHours()
    {
        return $this->controller->WorkingHours();
    }

    public function Attachment()
    {
        return $this->controller->Attachment();
    }

    
    public function updateGeneral(Request $request)
    {
        return $this->controller->updateGeneral($request);
    }

    public function updateContact(Request $request)
    {
        return $this->controller->updateContact($request);
    }

    public function updateAddress(Request $request)
    {
        return $this->controller->updateAddress($request);
    }

    public function updateOthers(Request $request)
    {
        return $this->controller->updateOthers($request);
    }

    public function updateWorkinghours(Request $request)
    {
        return $this->controller->updateWorkinghours($request);
    }

    public function updateAttachments(Request $request)
    {
        return $this->controller->updateAttachments($request);
    }

}
