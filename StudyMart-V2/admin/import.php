<?php
require __DIR__.'/includes/auth.php';
$message='';$errors=[];
if(isset($_GET['template'])){
 header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="studymart-template.csv"');
 $fp=fopen('php://output','w');fwrite($fp,"\xEF\xBB\xBF");fputcsv($fp,['category','name','price','member_price','stock','description','image']);fputcsv($fp,['Bút viết','Bút mẫu',10000,9000,30,'Mô tả sản phẩm','']);fclose($fp);exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $f=$_FILES['csv']??null;
 if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>2*1024*1024||!is_uploaded_file($f['tmp_name']))$errors[]='Chọn CSV tối đa 2 MB.';
 else{
  $fh=fopen($f['tmp_name'],'r');$head=fgetcsv($fh,0,',','"','');if($head)$head[0]=preg_replace('/^\xEF\xBB\xBF/','',$head[0]);
  if($head!==['category','name','price','member_price','stock','description','image'])$errors[]='Cột CSV không đúng mẫu.';
  $rows=[];$line=1;$seen=[];
  while(!$errors&&($data=fgetcsv($fh,0,',','"',''))!==false){
   $line++;if($data===[null])continue;if(count($data)!==7||$line>1001){$errors[]="Dòng $line: sai số cột hoặc vượt 1000 dòng.";break;}
   [$category,$name,$price,$member,$stock,$desc,$image]=array_map('trim',$data);
   if(!$category||text_length($category)>100||!$name||text_length($name)>200||!preg_match('/^\d{1,8}(\.\d{1,2})?$/',$price)||$price<=0||($member!==''&&(!preg_match('/^\d{1,8}(\.\d{1,2})?$/',$member)||$member>$price))||!preg_match('/^\d{1,7}$/',$stock)||text_length($desc)>5000||($image!==''&&(!preg_match('/^[A-Za-z0-9_.-]+\.(jpg|jpeg|png|gif|webp)$/i',$image)||!is_file(__DIR__.'/../uploads/products/'.$image)))){$errors[]="Dòng $line: dữ liệu hoặc tên ảnh không hợp lệ.";break;}
   $key=(function_exists('mb_strtolower')?mb_strtolower($name,'UTF-8'):strtolower($name));if(isset($seen[$key])){$errors[]="Dòng $line: trùng tên trong CSV.";break;}$seen[$key]=true;$rows[]=[$category,$name,(float)$price,$member===''?null:(float)$member,(int)$stock,$desc,$image?:null];
  }fclose($fh);
  if(!$errors&&!$rows)$errors[]='File không có dữ liệu.';
  if(!$errors){
   try{$pdo->beginTransaction();$cats=$pdo->prepare('SELECT MIN(id) FROM categories WHERE name=?');$newCat=$pdo->prepare('INSERT INTO categories(name) VALUES(?)');$check=$pdo->prepare('SELECT id FROM products WHERE name=? LIMIT 1');$ins=$pdo->prepare('INSERT INTO products(category_id,name,price,member_price,stock,description,image) VALUES(?,?,?,?,?,?,?)');$added=0;$skipped=0;
    foreach($rows as [$cat,$name,$price,$member,$stock,$desc,$image]){
     $check->execute([$name]);if($check->fetchColumn()){$skipped++;continue;}
     $cats->execute([$cat]);$cid=$cats->fetchColumn();if(!$cid){$newCat->execute([$cat]);$cid=$pdo->lastInsertId();}
     $ins->execute([$cid,$name,$price,$member,$stock,$desc,$image]);$added++;
    }$pdo->commit();$message="Đã thêm $added sản phẩm, bỏ qua $skipped sản phẩm trùng tên.";
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());$errors[]='Dữ liệu không được nhập. Kiểm tra database.';}
  }
 }
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nhập sản phẩm CSV</title><link rel="stylesheet" href="<?= sm_url('assets/admin.css') ?>?v=2"></head><body><?php require __DIR__.'/includes/layout.php';?><h1>Nhập sản phẩm hàng loạt</h1>
<?php if($message):?><div class="msg" style="background:#e1f2e4"><?= e($message) ?></div><?php endif;?><?php foreach($errors as $err):?><div class="msg" style="background:#fae8e9"><?= e($err) ?></div><?php endforeach;?>
<div class="box"><p>Tải mẫu CSV, mở bằng Excel, thêm sản phẩm rồi lưu CSV UTF-8 (dấu phẩy). File tối đa 1000 sản phẩm. Sản phẩm trùng tên được bỏ qua. Danh mục mới được tạo tự động.</p><p>Nếu có ảnh, đặt ảnh trong uploads/products và nhập tên file chính xác vào cột image.</p><a href="?template=1">Tải CSV mẫu</a></div>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><label>File CSV: <input type="file" name="csv" accept=".csv,text/csv" required></label><button>Nhập dữ liệu</button></form></main></body></html>
