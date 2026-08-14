<?php
namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Truck;

use Systha\Jwellery\Domains\Shared\Models\File;
use Systha\Jwellery\Domains\Shared\Models\Lookup;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Company;
use Systha\Jwellery\Domains\Shared\Models\VendorSchedule;

class TruckProfileController implements AbstractProfileController{
    protected $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function General()
    {
        $general = $this->user->only('id','name', 'url', 'description', 'profile_pic','model_no');
        $general['company'] = $this->user->company->c_name ?? '';
        $general['ref_no'] = $this->user->vechicle_no;
        return $general;
    }

    public function Contact()
    {
        if(!$this->user->contact) return null;
        return $this->user->contact->only('fname', 'lname', 'mobile_no', 'phone_no','profile_pic','email', 'other_email');
    }

    public function Address()
    {
        if(!$this->user->address) return null;
        return $this->user->address->only('add1', 'add2', 'city', 'zip', 'state', 'country');
    }
    public function Menus()
    {
        if(!$this->user->menus) return null;
        return $this->user->menus;
    }
    public function Locations()
    {
        if(!$this->user->locations) return null;
        return $this->user->locations;
    }

    public function Others()
    {
        $other = $this->user->only('food_served', 'show_in_website', 'order_ahead');
        $other['truck_type'] = $this->user->truck_type->value ?? '';
        $other['area_of_city_located'] = $this->user->area_located;
        $other['miles_travel_for_work'] = $this->user->distance;
        return $other;
    }

    public function WorkingHours()
    {
        if(!$this->user->schedules) return null;
        return $this->user->schedules->map->only('day', 'open', 'close', 'is_open');
    }

    public function Attachment()
    {
        if(!$this->user->files) return;
        return $this->user->files->map->only('title', 'file_name', 'type');
    }


    public function updateGeneral(Request $request)
    {
        $data = $request->validate([
            "name" => "required",
            "url" => "nullable",
            "description" => "nullable",
            "profile_pic" => "nullable",
            "company" => "nullable",
            "ref_no" => "nullable",
            "model_no" => "nullable",
        ], ['required' => 'required']);

        if(array_key_exists('ref_no', $data)) {
            $data['vechicle_no'] = $data['ref_no'];
        }
        if(array_key_exists('company', $data)) {
            $data['company_id'] = Company::query()->where('c_name', $data['company'])->where('is_deleted', 0)->value('id');
        }
        unset($data['ref_no'], $data['company']);
        save_update($this->user, $data);
    }

    public function updateContact(Request $request)
    {
        $data = $request->validate([
            'fname' => 'required',
            'lname' => 'required',
            'mobile_no' => 'required',
            'phone_no' => 'nullable',
            "profile_pic" => "nullable",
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
        // save_update($this->user->address, $data);
    }

    public function updateOthers(Request $request)
    {
        $data = $request->validate([
            'food_served' => 'nullable',
            'show_in_website' => 'nullable|boolean',
            'order_ahead' => 'nullable|boolean',
            'truck_type' => 'nullable',
            'area_of_city_located' => 'nullable',
            'miles_travel_for_work' => 'nullable|integer'
        ], ['boolean' => 'value should be boolean']);

        if(array_key_exists('area_of_city_located', $data)) {
            $data['area_located'] = $data['area_of_city_located'];
        }
        if(array_key_exists('miles_travel_for_work', $data)) {
            $data['distance'] = $data['miles_travel_for_work'];
        }
        if(array_key_exists('truck_type', $data)) {
            $data['truck_type_id'] = Lookup::query()->where('code', 'truck_type')->where('value', $data['truck_type'])->where('is_deleted', 0)->value('id');
        }
        unset($data['truck_type'], $data['area_of_city_located'], $data['miles_travel_for_work']);
        save_update($this->user, $data);
    }

    public function updateWorkinghours(Request $request)
    {
        $data = $request->validate([
            '*.day' => 'required',
            '*.open' => 'required',
            '*.close' => 'required',
            '*.is_open' => 'required|boolean',
        ], ['required' => 'required']);

        if($this->user->schedules->isEmpty()) {
            foreach($data as $d) {
                $this->user->schedules()->save(new VendorSchedule($d));
            }
        } else {
            if($this->user->schedules->count() < count($data)) {
                foreach($data as $idx => $d) {
                    if($sche = $this->user->schedules->get($idx)) {
                        $sche->update($d);
                        continue;
                    }
                    $this->user->schedules()->save(new VendorSchedule($d));
                }
            } else {
                foreach($this->user->schedules as $index => $schedule) {
                    if(!isset($data[$index])) {
                        $schedule->delete();
                        continue;
                    }
                    $schedule->update($data[$index]);
                }
            }
        }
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

    public function truckLocation(Request $request) {
        return response(['data'=>$request->all()],200);
    }
}
