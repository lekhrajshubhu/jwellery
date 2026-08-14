<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck;

use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Controllers\Vendorpackage\Truck\AbstractProfileController;
// use Systha\Jwellery\Domains\Shared\Models\Vendor;
// use Systha\Jwellery\Domains\Shared\Models\Company;

class ServiceProviderProfileController implements AbstractProfileController {
    protected $user;

    public function __construct($user)
    {
        $this->user = $user;
    }
    
    public function General()
    {
        // $general = $this->user->only('name', 'url', 'description', 'profile_pic');
        $profile = $this->user->thumbnail->file_name ?? null;
        $general = [
            'id' => $this->user->id,
            'table' => 'clients',
            'name' => $this->user->fname . ' ' . $this->user->lname,
            'fname' => $this->user->fname,
            'lname' => $this->user->lname,
            'company' => $this->user->company->c_name ?? '',
            'vendor' => $this->user->vendor->name ?? '',
            'profile_pic' => $this->user->contact->profile_pic ?? $profile,
        ];
        return $general;
    }

    public function Contact()
    {
        if(!$this->user->contact) return null;
        return $this->user->contact->only('mobile_no','profile_pic', 'phone_no', 'email', 'other_email');
    }
    public function Menus(){
        return null;
    }
    public function Address()
    {
        if(!$this->user->address) return null;
        return $this->user->address->only('id','add1', 'add2', 'city', 'zip', 'state', 'country');
    }

    public function Others()
    {
        return null;
    }

    public function WorkingHours()
    {
        return null;
    }

    public function Locations()
    {
        return null;
    }

    public function Attachment()
    {
        return $this->user->attachments->map->only('title', 'file_name', 'type');
    }

    public function updateGeneral(Request $request)
    {
        $data = $request->validate([
            "fname" => "required",
            "lname" => "required",
            "company" => "nullable",
            "vendor" => "nullable",
        ], ['required' => 'required']);

        if(array_key_exists('company', $data)) {
            $data['company_id'] = Company::query()->where('c_name', $data['company'])->where('is_deleted', 0)->value('id');
        }
        if(array_key_exists('vendor', $data)) {
            $data['vendor_id'] = Vendor::query()->where('name', $data['vendor'])->where('is_deleted', 0)->value('id');
        }
        unset($data['vendor'], $data['company']);
        save_update($this->user, $data);
    }

    public function updateContact(Request $request)
    {
        $data = $request->validate([
            'fname' => 'required',
            'lname' => 'required',
            'mobile_no' => 'required',
            'phone_no' => 'nullable',
            'profile_pic' => 'nullable',
            'email' => 'required|email',
            'other_email' => 'nullable|email'
        ], ['required' => 'required', 'email' => 'invalid email address']);
        if(empty($request->profile_pic)){
            unset($data['profile_pic']);
        }
        save_update($this->user->contact, $data);
    }

    public function updateAddress(Request $request)
    {
        $data = $request->validate([
            'add1' => 'required',
            'add2' => 'nullable',
            'city' => 'required',
            'zip' => 'required',
            'state' => 'required',
            'country' => 'nullable',
        ], ['required' => 'required']);

        if(!isset($data['country'])) {
            $data['country'] = 'United States';
        }
        if(is_null($this->user->address)){
            $this->user->address()->create($data);
        }else{
            save_update($this->user->address, $data);
        }
    }

    public function updateOthers(Request $request)
    {
        return null;
    }

    public function updateWorkinghours(Request $request)
    {
        return null;
    }

    public function updateAttachments(Request $request)
    {
        $data = $request->validate([
            '*.title' => 'required',
            '*.file_name' => 'required'
        ], ['required' => 'required']);

        foreach($data as $d) {
            $d['type'] = 'attachment';
            if($file = $this->user->files()->where('file_name', $d['file_name'])->first()) {
                $file->update($d);
                continue;
            }
            $this->user->files()->save(new File($d));
        }
    }
}