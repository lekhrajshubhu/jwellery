<?php

namespace Systha\Jwellery\Domains\Shared\Controllers\Firstimpression\Contract;

use File;
use Jenssegers\Agent\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Support\TemplateRenderTrait;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Systha\Jwellery\Domains\Shared\Models\Contract;
use Systha\Jwellery\Domains\Shared\Models\ContractTemplate;
use Systha\Jwellery\Domains\Shared\Models\EcommFile;
use Systha\systhaecommerce\Lib\Exporter\Exporter;
use Systha\vendorstore\Models\GlobalSignatureLog;
use Systha\systhaecommerce\Lib\Exporter\CSVExporter;
use Systha\systhaecommerce\Lib\Exporter\PDFExporter;
use Systha\vendorclient\Http\Controllers\Api\V2\Controller;
use Systha\vendorstore\Models\ContractTemplate as ModelsContractTemplate;

class FirstimpressionContractApiController extends Controller
{
    protected $client;
    use TemplateRenderTrait;
    public function getContract(Request $request) {
        $this->client = auth('api_auth_client')->setToken($request->access_token)->userOrFail();
        // return response(["data"=>$this->client],200);
        // $client = $user->user();
        // $this->client = $client;
        // $contract = ModelsContractTemplate::find($this->client->contract_template_id);
        $contract = ModelsContractTemplate::with('headers','footer')->where("is_active", 1)->first();
        return response(["data"=>$contract],200);
    }
    public function setupProfile(Request $request)
    {
        // 1. find client 
        // $user = auth()->setToken($request->access_token)->userOrFail();
        // $client = $user->user();
        // $this->client = $client;
        $client = auth('api_auth_client')->setToken($request->access_token)->userOrFail();

        $this->client = $client;
        $request =  json_decode($request->data);
        // return response(["data"=>$request],200);

        // 2. update client password
        $client->fname = $request->first_name ??'';
        $client->lname = $request->last_name ??'';
        $client->email = $request->email ??'';
        $client->phone_no = $request->phone_no ??'';
        // $client->mobile = $request->phone_no ??'';
        $client->password = Hash::make(base64_decode($request->password));
        $client->is_setup = 1;

        $client->update();

        // 3. update contact password
        $client->contact()->update([
            "fname" => $request->first_name,
            "lname" => $request->last_name,
            "email" => $request->email,
            "phone_no" => $request->phone_no,
            "mobile_no" => $request->phone_no,
            "password" => Hash::make(base64_decode($request->password)),
        ]);

        // 4. update address 
        $client->address()->update([
            "add1" => $request->add1??'',
            "add2" => $request->add2??'',
            "city" => $request->city??'',
            "state" => $request->state??'',
            "zip" => $request->zip??'',
            "country" => $request->country??'',
            "lat" => $request->lat??'',
            "lon" => $request->lng??'',
        ]);

        $signature_by = "applicant";
        // $contract = $request->contract_id;
        // $contract = Contract::with('contractTemplate.headers','contractTemplate.footer')->find($contract);

        DB::beginTransaction();
        try {
            $agent = new Agent();

            if ($signature_by == 'applicant') {

                // $contract->user_signature = $request->signature;
                // $contract->user_id= $client->id;
                // $contract->update();

                $file = new GlobalSignatureLog();
                $file->signature = $request->signature;
                $file->type = $signature_by;
                $file->table = 'contract_template';
                $file->table_id = $request->contract_id;
                $file->fingerprint = request()->fingerprint();
                $file->ip = request()->ip();
                $file->operating_system = $agent->platform();
                $file->browser = $agent->browser();
                $file->device = $agent->device();
                $file->signature_by = $client->id;
                $file->userc_id = $client->id;
                $file->save();

                $this->saveContractFile($request,$client, 'client');

            } 
            // $pdf = $this->saveContractPdf($client, $contract);

            DB::commit();
            return response()->json([
                "message" => "Signature Added Successfully.",
                // "data" => $contract,
                // "pdf"=>$pdf
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response(["message" => $e->getMessage()." ".$e->getLine()], 500);
        }
    }

    public function saveContractFile($request,$client, $tablename) {
        // $user = auth()->setToken($request->access_token)->user();
        // $client = $user->user();

        $fileLocation = '/vendorclient/attachments/';
        $image = $request->signature;  // your base64 encoded
        $image = str_replace('data:image/png;base64,', '', $image);
        $image = str_replace(' ', '+', $image);
        $imageName =  uniqid().'.'.'png';

        $path = storage_path(). $fileLocation;
        // if(!$path) {
        // File::makeDirectory($path, $mode = 0777, true, true);
        // }

        if (! \File::exists($path)) {
            \File::makeDirectory($path,0777, true, true);
        }

        File::put(storage_path().$fileLocation.$imageName, base64_decode($image));

        EcommFile::create([
            'type' => 'contract',
            'table_name' => $tablename,
            'table_id' => $client->id,
            'file_name' => $imageName,
            "userc_id" => $client->id,
            "created_at" => date('Y-m-d H:i:s'),
        ]);
    }

    public function saveContractPdf($client, $contract) {
        // $user = auth()->setToken($request->access_token)->user();
        // $client = $user->user();
        $pdf = $this->export($contract, 'pdf');

        EcommFile::updateOrCreate([
            'type' => 'contract',
            'table_name' => 'clients',
            'table_id' => $client->id,
        ],[
            'file_name' => basename($pdf),
            "userc_id" => $client->id,
            "reference" => 'contracts',
            "reference_id" => $contract->id,
            "created_at" => date('Y-m-d H:i:s'),
        ]);
        return basename($pdf);
    }
    public function export($contract, $type)
    {
        $fields = [];

        $exporterInstance = $this->reportType($type, $fields, $contract);
        $exporter = new Exporter($exporterInstance);
        $filename = $exporter->export();
        return $filename;
    }

    public function reportType($type, $fields, $data, $filename = false, $mode = false){
        // dd($data);
        $folder="documents";
        switch($type){
            case "pdf" :
                return new PDFExporter($data, $fields, $this->getPrintBlade($data),$filename, $this->client ?:"",$mode,$folder);
                break;
            case "csv":
                return new CSVExporter($data, $fields, "csv");
                break;
            default :
                return new CSVExporter($data, $fields, 'csv');
                break;
        }

    }
    public function getPrintBlade() : string
    {
        return "firstimpression::auth.components.setupClient.print-client-contract";
    }

}
