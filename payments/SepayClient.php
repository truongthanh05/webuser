<?php
declare(strict_types=1);
namespace NroPayments;

final class SepayClient {
    private float $lastRequest=0;
    public function __construct(private array $config,private ?\Closure $transport=null) {}
    public function pages(string $path,array $query=[]): array {
        $all=[];$page=1;
        do {
            $data=$this->get($path,$query+['page'=>$page,'per_page'=>100]);
            if(($data['status']??'')!=='success'||!is_array($data['data']??null)||!array_is_list($data['data']))throw new PaymentError('SePay trả cấu trúc không hợp lệ.');
            $meta=$data['meta']['pagination']??null;
            if(!is_array($meta)||(int)($meta['current_page']??0)!==$page||!isset($meta['last_page']))throw new PaymentError('Thiếu thông tin phân trang SePay.');
            foreach($data['data'] as $row)$all[]=$row;
            $last=(int)$meta['last_page'];if($last<1||$last>10000||($page<$last&&$data['data']===[]))throw new PaymentError('Phân trang SePay không nhất quán.');
            $page++;
        }while($page<=$last);
        return $all;
    }
    private function get(string $path,array $query): array {
        if(!preg_match('~^/(transactions|bank-accounts/[a-zA-Z0-9-]+/va)$~D',$path))throw new PaymentError('Endpoint SePay không được phép.');
        $base=rtrim($this->config['api_base_url'],'/');
        if($base!=='https://userapi.sepay.vn/v2'&&!$this->transport)throw new PaymentError('API production phải dùng host SePay chính thức.');
        if(($this->config['api_token']??'')===''&&!$this->transport)throw new PaymentError('Chưa cấu hình SePay API Token.');
        $url=$base.$path.'?'.http_build_query($query);
        for($attempt=0;$attempt<3;$attempt++) {
            if(!$this->transport) {
                $wait=.4-(microtime(true)-$this->lastRequest);if($wait>0)usleep((int)ceil($wait*1000000));
                $this->lastRequest=microtime(true);
            }
            if($this->transport)[$status,$body]=($this->transport)($url);
            else {
                $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>30,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$this->config['api_token'],'Accept: application/json'],CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
                $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
            }
            if($status===200&&is_string($body)) {
                try{return json_decode($body,true,512,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new PaymentError('SePay trả JSON không hợp lệ.');}
            }
            if(in_array($status,[401,403,429],true))throw new PaymentError('SePay HTTP '.$status.'; kiểm tra quyền hoặc giới hạn API.');
            if($attempt===2||($status>=400&&$status<500))throw new PaymentError('SePay tạm thời không khả dụng (HTTP '.$status.').');
            if(!$this->transport)usleep(250000*(2**$attempt));
        }
        throw new PaymentError('Không kết nối được SePay.');
    }
}
