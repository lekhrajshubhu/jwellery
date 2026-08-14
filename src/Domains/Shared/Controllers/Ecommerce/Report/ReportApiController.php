<?php


namespace Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Report;

use Systha\Jwellery\Domains\Shared\Models\ReportLog;
use Illuminate\Http\Request;
use Systha\Jwellery\Domains\Shared\Models\Order;
use Illuminate\Support\Facades\DB;
use Systha\Jwellery\Domains\Shared\Models\Vendor;
use Systha\Jwellery\Domains\Shared\Models\Address;
use Illuminate\Support\Facades\Mail;
use Systha\FoodTruck\Mail\SendReportMail;
use Systha\Jwellery\Domains\Shared\Models\EmailTemplate;
use Systha\Jwellery\Domains\Shared\Models\CommissionReport;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use App\Http\Controllers\Report\BaseReportController;
use Tymon\JWTAuth\Exceptions\UserNotDefinedException;
use Systha\Jwellery\Domains\Shared\Controllers\Ecommerce\Controller;

class ReportApiController extends BaseReportController
{
    protected $file;
    public function getReport(Vendor $vendor, $type){
        try {
            $data = ReportLog::where(['report_type'=>$type,'is_deleted'=>0])
            ->orderByDesc('created_at')
            ->get();
            return response(['data'=>$data, 'message'=>'Success'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to fetch report'],422);
            //throw $th;
        }
    }

    public function reportCreate(Request $request) {
        try {

            switch ($request->type) {
                case 'report_sales':
                    $file = $this->reportSales($request);
                    break;
                case 'report_commission':
                    $file = $this->reportCommission($request);
                    break;

                default:
                    return response(['message'=>'Unknown type of report'],422);
                    break;
            }

            $template = EmailTemplate::where(['code'=>'report_template', 'is_deleted' =>0])->first();
            $subject = $request->report_name;
            $mailable = new SendReportMail($template, ['name'=>'Demo name']);
            // $mailable->subject($subject)->attach(storage_path("reports/".$file), ['as'=>$request->report_name.".csv"]);
            $mailable->subject($subject)->attach(storage_path("reports/".$file));

            Mail::to($request->email)->send($mailable);
            // ->subject($subject));

            ReportLog::create([
                'report_type' => $request->type,
                'report_name' => $request->report_name,
                'file_name' => $file,
                'target_email' => $request->email,
                'query' => '',
            ]);
            return response(['message'=>'Report send to your email','data' => $file],200);
        } catch (\Throwable $th) {
            return response(['message' => 'Sorry, Failed to send report'.$th->getMessage()],422);
        }
    }

    public function reportCommission(Request $request) {
        $report = CommissionReport::where(['vendor_id'=>$request->vendor_id, 'is_deleted'=>0])
        ->whereBetween('created_at',[$request->start_date, $request->end_date])
        ->get();
        $fields = ['commission_date','success_amount','commission_rate','commission_amount','is_paid'];
        $headers = ['Commisson Date','Success Amount','Rate (%)','Commission Amount','Paid'];
        $data = $this->cleaner($fields, $report);
        $reportName = implode("_",explode(" ",$request->report_name));
        $file = $this->generate("csv",$headers,$data,$reportName);
        return $file;
    }
    public function reportSales(Request $request) {
        $report = Order::leftJoin('clients','orders.client_id','clients.id')
                // ->leftJoin('addresses','orders.billing_addr_id','addresses.id')
        ->select('orders.order_no','orders.status',
            DB::raw('CONCAT(clients.fname," ", clients.lname) as client_name'),
        'clients.email','clients.phone_no','orders.created_at as order_date',
        DB::raw("DATE_FORMAT(orders.pickup_date, '%m-%d-%Y') as pickupdate"),
        DB::raw("DATE_FORMAT(orders.pickup_time, '%h:%i %p') as pickuptime"))
        ->where('orders.vendor_id',$request->vendor_id)
        ->whereBetween('orders.created_at',[$request->start_date, $request->end_date])
        ->get();

        $fields = ['client_name','email','order_date','order_no','phone_no','pickupdate','pickuptime','status'];
        $headers = ['Client Name','Email','Order Date','Order#','Phone No.','Pickup Date','Pickup Time','Status'];
        $data = $this->cleaner($fields, $report);

        $reportName = implode("_",explode(" ",$request->report_name));
        $file = $this->generate("csv",$headers,$data,$reportName);
        return $file;
    }

    public function resendReport(Request $request){
        try {
            //code...
            // $log = $request->all();
            $template = EmailTemplate::where(['code'=>'report_template', 'is_deleted' =>0])->first();
            $subject = $request->report_type;
            $mailable = new SendReportMail($template, ['name'=>'']);
            // $mailable->subject($subject)->attach(storage_path("reports/".$file), ['as'=>$request->report_name.".csv"]);
            $mailable->subject($subject)->attach(storage_path("reports/".$request->file_name));
            Mail::to($request->target_email)->send($mailable);
            return response(['message'=>'Resend successfully'],200);
        } catch (\Throwable $th) {
            return response(['message'=>'Failed to resend'.$th->getMessage()],422);
        }
    }

}
