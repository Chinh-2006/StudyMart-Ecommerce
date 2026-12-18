<?php
// Run only from command line: C:\xampp\php\php.exe tools\check_setup.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/../config/settings.php';
$errors=[];
if (version_compare(PHP_VERSION,'8.1','<')) $errors[]='PHP 8.1+ required';
foreach(['pdo_mysql','mysqli','fileinfo'] as $ext) if(!extension_loaded($ext)) $errors[]="Missing extension: $ext";
if($errors){echo implode(PHP_EOL,$errors).PHP_EOL;exit(1);}
try {
 $db=new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=$charset",$username,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
 $expected=['users'=>['id','full_name','email','password','phone','address','role','created_at'],'categories'=>['id','name','description'],'products'=>['id','category_id','name','price','member_price','stock','image','description'],'orders'=>['id','user_id','customer_name','phone','address','subtotal','shipping_fee','discount','total','payment_method','order_status','payment_status','created_at'],'order_items'=>['id','order_id','product_id','quantity','price','subtotal'],'coupons'=>['id','code','discount_type','discount_value','min_order','expires_at','is_active'],'favorites'=>['user_id','product_id'],'reviews'=>['id','user_id','product_id','rating','comment','created_at']];
 foreach($expected as $table=>$columns){
   $st=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$st->execute([$table]);$missing=array_diff($columns,$st->fetchAll(PDO::FETCH_COLUMN));
   echo $table.': '.(!$missing?'OK':'MISSING '.implode(',',$missing)).PHP_EOL;
   if($missing)$errors[]=$table;
 }
 if(!$errors){$count=(int)$db->query('SELECT COUNT(*) FROM products')->fetchColumn();$admins=(int)$db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();echo "Products: $count; admin accounts: $admins".PHP_EOL;}
} catch(Throwable $ex){echo "FAIL: Check DB name, port and connection settings.".PHP_EOL;exit(1);}
echo $errors?"FAIL: Finish database import.\n":"PASS: Database schema present (not an end-to-end test).\n";
exit($errors?1:0);
