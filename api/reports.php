<?php
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
header('Content-Type: application/json');
try { $pdo = db(); } catch (Throwable $e){ http_response_code(500); echo json_encode(['error'=>'Service unavailable']); exit; }

$start=$_GET['start']??''; $end=$_GET['end']??''; $status=$_GET['status']??'';
$REAL=['confirmed','processing','completed'];
$statusList = in_array($status,$REAL,true)?[$status]:$REAL;

$condD=""; $pD=[];
if($start!==""){ $condD.=" AND o.order_created >= ?"; $pD[]=$start; }
if($end!==""){   $condD.=" AND o.order_created <= ?"; $pD[]=$end; }
$inS=implode(',',array_fill(0,count($statusList),'?'));
$condS=" AND o.order_status IN ($inS)";
$pS=$statusList;

try{
  $st=$pdo->prepare("SELECT COUNT(DISTINCT o.order_id) AS o, COALESCE(SUM(o.total),0) AS rev FROM orders o WHERE 1=1 $condD $condS");
  $st->execute(array_merge($pD,$pS)); $r=$st->fetch(PDO::FETCH_ASSOC);
  $orders=(int)$r['o']; $revenue=(float)$r['rev']; $avg=$orders>0?$revenue/$orders:0;

  $st=$pdo->prepare("SELECT o.order_status AS status, COUNT(*) AS count, COALESCE(SUM(o.total),0) AS amount FROM orders o WHERE 1=1 $condD GROUP BY o.order_status ORDER BY count DESC");
  $st->execute($pD); $brk=[]; while($row=$st->fetch(PDO::FETCH_ASSOC)) $brk[]=['status'=>$row['status'],'count'=>(int)$row['count'],'amount'=>(float)$row['amount']];

  $st=$pdo->prepare("SELECT c.name AS name, COALESCE(SUM(oi.unit_price*oi.quantity),0) AS amount FROM orders o JOIN order_items oi ON oi.order_id=o.order_id JOIN products p ON p.product_id=oi.product_id JOIN categories c ON c.category_id=p.category_id WHERE 1=1 $condD $condS GROUP BY c.name ORDER BY amount DESC");
  $st->execute(array_merge($pD,$pS)); $cat=[]; while($row=$st->fetch(PDO::FETCH_ASSOC)) $cat[]=['name'=>$row['name'],'amount'=>(float)$row['amount']];

  $st=$pdo->prepare("SELECT DATE(o.order_created) AS d, COALESCE(SUM(o.total),0) AS amount FROM orders o WHERE 1=1 $condD $condS GROUP BY DATE(o.order_created) ORDER BY d ASC");
  $st->execute(array_merge($pD,$pS)); $time=[]; while($row=$st->fetch(PDO::FETCH_ASSOC)) $time[]=['date'=>$row['d'],'amount'=>(float)$row['amount']];

  echo json_encode(['totals'=>['orders'=>$orders,'revenue'=>$revenue,'avg'=>$avg],'statusBreakdown'=>$brk,'salesByCategory'=>$cat,'salesOverTime'=>$time,'filters'=>['start'=>$start,'end'=>$end,'status'=>$status]]);
}catch(Throwable $e){ error_log($e->getMessage()); echo json_encode(['error'=>'Report data unavailable']); }