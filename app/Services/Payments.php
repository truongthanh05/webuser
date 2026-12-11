<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use NroPayments\PaymentService;
use NroPayments\SepayClient;

final class Payments {
    public function service(): PaymentService {
        require_once base_path('payments/bootstrap.php');
        return new PaymentService(DB::connection()->getPdo(),config('payments'));
    }
    public function client(): SepayClient {
        require_once base_path('payments/bootstrap.php');
        return new SepayClient(config('payments'));
    }
}
