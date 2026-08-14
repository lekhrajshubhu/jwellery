<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Truck;

use Illuminate\Http\Request;

interface AbstractProfileController {
    // read methods
    public function General();
    public function Contact();
    public function Address();
    public function Others();
    public function Menus();
    public function Locations();
    public function WorkingHours();
    public function Attachment();
    // update methods
    public function updateGeneral(Request $request);
    public function updateContact(Request $request);
    public function updateAddress(Request $request);
    public function updateOthers(Request $request);
    public function updateWorkinghours(Request $request);
    public function updateAttachments(Request $request);
}
