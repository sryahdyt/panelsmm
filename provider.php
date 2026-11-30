<?php
class SMMProvider {
    private $api_url;
    private $api_key;
    public function __construct(){
        $this->api_url = "https://GANTI_URL_PROVIDER.com/api/v2"; // GANTI
        $this->api_key = "GANTI_API_KEY_PROVIDER"; // GANTI
    }
    private function call($data){
        $ch=curl_init();
        curl_setopt($ch,CURLOPT_URL,$this->api_url);
        curl_setopt($ch,CURLOPT_POST,1);
        curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($data));
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
        curl_setopt($ch,CURLOPT_TIMEOUT,30);
        $res=curl_exec($ch); curl_close($ch);
        return json_decode($res,true);
    }
    public function cekSaldo(){ return $this->call(['key'=>$this->api_key,'action'=>'balance']); }
    public function buatOrder($sid,$link,$qty){ return $this->call(['key'=>$this->api_key,'action'=>'add','service'=>$sid,'link'=>$link,'quantity'=>$qty]); }
    public function cekStatus($oid){ return $this->call(['key'=>$this->api_key,'action'=>'status','order'=>$oid]); }
    public function mintaRefill($oid){ return $this->call(['key'=>$this->api_key,'action'=>'refill','order'=>$oid]); }
}
?>
