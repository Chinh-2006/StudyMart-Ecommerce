<?php
require_once __DIR__.'/config/db.php';
header('Content-Type: application/json; charset=utf-8');
$q=strval_input($_GET['q']??'');$q=substr($q,0,200);
$category=filter_input(INPUT_GET,'category_id',FILTER_VALIDATE_INT);
$min=filter_input(INPUT_GET,'min_price',FILTER_VALIDATE_FLOAT);$max=filter_input(INPUT_GET,'max_price',FILTER_VALIDATE_FLOAT);
$sort=strval_input($_GET['sort']??'new');$page=max(1,min(100000,(int)($_GET['page']??1)));$limit=12;
$priceExpr=(($_SESSION['user']['role']??'')==='member')?'COALESCE(p.member_price,p.price)':'p.price';
$where=['1=1'];$params=[];
if($q!==''){$where[]='p.name LIKE ?';$params[]='%'.$q.'%';}
if($category&&$category>0){$where[]='p.category_id=?';$params[]=$category;}
if(is_float($min)&&$min>=0){$where[]="$priceExpr >= ?";$params[]=$min;}
if(is_float($max)&&$max>=0){$where[]="$priceExpr <= ?";$params[]=$max;}
$filter=implode(' AND ',$where);
$orders=['new'=>'p.id DESC','price_asc'=>"$priceExpr ASC,p.id DESC",'price_desc'=>"$priceExpr DESC,p.id DESC",'name'=>'p.name ASC,p.id DESC'];
$order=$orders[$sort]??$orders['new'];
$st=$pdo->prepare("SELECT COUNT(*) FROM products p WHERE $filter");$st->execute($params);$total=(int)$st->fetchColumn();
$pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$offset=($page-1)*$limit;
$st=$pdo->prepare("SELECT p.* FROM products p WHERE $filter ORDER BY $order LIMIT $limit OFFSET $offset");$st->execute($params);
$data=array_map(fn($p)=>['id'=>(int)$p['id'],'name'=>$p['name'],'price'=>getEffectivePrice($p),'stock'=>(int)$p['stock'],'image'=>sm_image($p['image'])],$st->fetchAll());
echo json_encode(['products'=>$data,'total'=>$total,'page'=>$page,'pages'=>$pages],JSON_INVALID_UTF8_SUBSTITUTE);
