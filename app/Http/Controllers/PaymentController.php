<?php
namespace App\Http\Controllers;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use NroPayments\PaymentError;

final class PaymentController extends Controller {
    public function page(Request $r,Payments $payments) {
        $input=$r->validate(['history_page'=>'nullable|integer|min:1|max:10000']);
        try {$s=$payments->service();$data=$s->account((int)$r->user()->id,(int)($input['history_page']??1));$top=$s->top();}
        catch(\PDOException|PaymentError){return response()->view('account.payment-unavailable',[],503);}
        return view('account.payments',['data'=>$data,'top'=>$top,'requestKey'=>(string)Str::uuid()]);
    }
    public function top(Payments $payments) {
        try {$top=$payments->service()->top();}catch(\PDOException|PaymentError){$top=[];}
        return view('account.top',compact('top'));
    }
    public function create(Request $r,Payments $payments) {
        $v=$r->validate(['amount'=>'required|integer|min:1000|max:100000000','request_key'=>'required|uuid']);
        try {$o=$payments->service()->create((int)$r->user()->id,(int)$v['amount'],$v['request_key']);}
        catch(PaymentError $e){return back()->withErrors(['payment'=>$e->getMessage()]);}
        return redirect()->route('account.donate',['order'=>$o['id']]);
    }
    public function order(Request $r,Payments $payments,int $id) {
        try {$s=$payments->service();$s->expire();return response()->json($s->getOrder((int)$r->user()->id,$id));}
        catch(PaymentError){abort(404);}
    }
    public function cancel(Request $r,Payments $payments,int $id) {
        try {$payments->service()->cancel((int)$r->user()->id,$id);}
        catch(PaymentError $e){return back()->withErrors(['payment'=>$e->getMessage()]);}
        return redirect()->route('account.donate')->with('status','Đã hủy đơn. Không dùng lại QR cũ.');
    }
    public function exchange(Request $r,Payments $payments) {
        $v=$r->validate(['sku'=>'required|string|max:60','request_key'=>'required|uuid',
            'expected_cost'=>'required_if:sku,svip-30d|nullable|integer|min:1|max:1000000000000',
            'expected_days'=>'required_if:sku,svip-30d|nullable|integer|min:1|max:3650']);
        $quote=$v['sku']==='svip-30d'?['cost'=>(int)$v['expected_cost'],'days'=>(int)$v['expected_days']]:null;
        try {$o=$payments->service()->exchange((int)$r->user()->id,$v['sku'],$v['request_key'],$quote);}
        catch(PaymentError $e){return back()->withErrors(['payment'=>$e->getMessage()]);}
        return redirect()->route('account.donate',['order'=>$o['id']])->with('status',isset($o['svip'])
            ?'Đã cộng '.$o['svip']['days'].' ngày SVIP. Hết hạn lúc 00:00 ngày '.$o['svip']['expires_on'].' (giờ Việt Nam). Về nhà gặp NPC để điểm danh.'
            :'Đã ghi yêu cầu đổi Coin. Quà tự vào game khi nhân vật online và túi đủ chỗ.');
    }
    public function webhook(Request $r,Payments $payments) {
        if(!config('payments.enabled'))return response()->json(['success'=>false],503);
        $key=(string)config('payments.webhook_key');$header=(string)$r->header('Authorization');
        if(strlen($key)<32||!hash_equals('Apikey '.$key,$header))return response()->json(['success'=>false],401);
        if(!$r->isJson()||strlen($r->getContent())>65536)return response()->json(['success'=>false],413);
        $body=json_decode($r->getContent(),true);
        if(!is_array($body)||array_is_list($body))return response()->json(['success'=>false],422);
        try {$payments->service()->ingest($body,'webhook');}
        catch(PaymentError){return response()->json(['success'=>false],422);}
        catch(\PDOException){return response()->json(['success'=>false],503);}
        return response()->json(['success'=>true]);
    }
}
