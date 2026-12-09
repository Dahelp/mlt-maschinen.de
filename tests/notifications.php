<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
use Mlt\{Config,Database,Schema};
use Mlt\Services\NotificationService;
$path=sys_get_temp_dir().'/mlt-mail-'.bin2hex(random_bytes(8));mkdir($path,0700);
Config::load(['storage_path'=>$path,'base_url'=>'https://example.test','contact_delivery'=>'inbox']);
$db=Database::connection();$db->exec(file_get_contents(ROOT_PATH.'/database/schema.sql'));Schema::migrate();
$assert=static function(bool $value,string $label):void{if(!$value)throw new RuntimeException($label);echo 'PASS '.$label."\n";};
try{
    Database::execute("INSERT INTO inquiries(name,email,phone,message,created_at) VALUES (?,?,?,?,?)",['Client','client@example.test','','A machine enquiry',date('c')]);$id=Database::id();
    $calls=0;$fake=static function()use(&$calls){$calls++;return true;};$service=new NotificationService();
    $assert(!$service->deliver($id,$fake)&&$calls===0,'Local inbox never invokes mail');
    Config::load(['storage_path'=>$path,'base_url'=>'https://example.test','contact_delivery'=>'mail','mail_from'=>'info@example.test','mail_to'=>'info@example.test']);
    $assert(!$service->deliver($id,static fn()=>false),'Mail failure does not throw');
    $assert(Database::one('SELECT notification_state FROM inquiries WHERE id=?',[$id])['notification_state']==='failed','Failure is visible in the inbox');
    $assert((int)Database::one('SELECT count(*) AS n FROM inquiries')['n']===1,'Enquiry remains stored after mail failure');
    $transport=static function($to,$subject,$body,$headers,$from)use($assert){$assert($to==='info@example.test'&&$from==='info@example.test','Envelope uses configured addresses');$assert($headers['Reply-To']==='client@example.test','Reply-to uses validated client address');$assert(str_contains(base64_decode($body),'A machine enquiry'),'Message content preserved');return true;};
    $assert($service->deliver($id,$transport),'Failed notification can be retried');
    $assert(!$service->deliver($id,$fake)&&$calls===0,'Submitted notification is not sent twice');
    Database::execute("INSERT INTO inquiries(name,email,phone,message,created_at) VALUES (?,?,?,?,?)",['Client',"bad@example.test\r\nBcc: other@example.test",'','A machine enquiry',date('c')]);
    $assert(!$service->deliver(Database::id(),$fake)&&$calls===0,'Header injection is rejected');
    $assert($service->sendTest(static function($to,$subject,$body)use($assert){$assert(str_contains(base64_decode(explode('?', $subject)[3]),'Проверка сайта'),'Owner test has the agreed subject');return true;}),'Owner mail check can use a fake transport');
}finally{
    $connection=new ReflectionProperty(Database::class,'connection');$connection->setValue(null,null);$db=null;
    foreach(glob($path.'/*')?:[] as $file)if(is_file($file))unlink($file);
    if(is_dir($path.'/videos'))rmdir($path.'/videos');
    @rmdir($path);
}
