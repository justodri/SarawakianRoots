<?php
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

$config = require __DIR__ . '/../includes/config.php';
$conn = new mysqli($config['db_host']??'127.0.0.1',$config['db_user']??'root',$config['db_pass']??'',$config['db_name']??'sarawakian_roots',$config['db_port']??3306);
if ($conn->connect_error){
    header('Content-Type: application/json'); http_response_code(500);
    echo json_encode(['error'=>'DB connection failed']); exit;
}
header('Content-Type: application/json');

$start = $_GET['start']  ?? '';
$end   = $_GET['end']    ?? '';
$status= $_GET['status'] ?? '';
$REAL  = ['confirmed','processing','completed'];
$statusList = in_array($status,$REAL,true) ? [$status] : $REAL;

$condD=""; $tD=""; $pD=[];
if ($start!==""){ $condD.=" AND o.order_created >= ?"; $tD.="s"; $pD[]=$start; }
if ($end!==""){   $condD.=" AND o.order_created <= ?"; $tD.="s"; $pD[]=$end; }

$inS=implode(",",array_fill(0,count($statusList),"?"));
$condS=" AND o.order_status IN ($inS)";
$tS=str_repeat("s",count($statusList));

function q($conn,$sql,$types,$params){
    if($types==="") return $conn->query($sql);
    $stmt=$conn->prepare($sql);
    if(!$stmt) throw new Exception($conn->error);
    if($params) $stmt->bind_param($types,...$params);
    $stmt->execute(); return $stmt->get_result();
}

try {
    $r=q($conn,"SELECT COUNT(DISTINCT o.order_id) AS o, COALESCE(SUM(o.total),0) AS rev
                FROM orders o WHERE 1=1 $condD $condS",$tD.$tS,array_merge($pD,$statusList))->fetch_assoc();
    $orders=(int)$r['o']; $revenue=(float)$r['rev']; $avg=$orders>0?$revenue/$orders:0;

    $brk=[]; $res=q($conn,"SELECT o.order_status AS status, COUNT(*) AS count, COALESCE(SUM(o.total),0) AS amount
                FROM orders o WHERE 1=1 $condD GROUP BY o.order_status ORDER BY count DESC",$tD,$pD);
    while($row=$res->fetch_assoc()) $brk[]=['status'=>$row['status'],'count'=>(int)$row['count'],'amount'=>(float)$row['amount']];

    // SALES BY CATEGORY  ->  c.name  +  oi.unit_price
    $cat=[]; $res=q($conn,"SELECT c.name AS name, COALESCE(SUM(oi.unit_price*oi.quantity),0) AS amount
                FROM orders o JOIN order_items oi ON oi.order_id=o.order_id
                JOIN products p ON p.product_id=oi.product_id
                JOIN categories c ON c.category_id=p.category_id
                WHERE 1=1 $condD $condS GROUP BY c.name ORDER BY amount DESC",$tD.$tS,array_merge($pD,$statusList));
    while($row=$res->fetch_assoc()) $cat[]=['name'=>$row['name'],'amount'=>(float)$row['amount']];

    // SALES OVER TIME (unchanged, uses orders.total)
    $time=[]; $res=q($conn,"SELECT DATE(o.order_created) AS d, COALESCE(SUM(o.total),0) AS amount
                FROM orders o WHERE 1=1 $condD $condS GROUP BY DATE(o.order_created) ORDER BY d ASC",$tD.$tS,array_merge($pD,$statusList));
    while($row=$res->fetch_assoc()) $time[]=['date'=>$row['d'],'amount'=>(float)$row['amount']];

    echo json_encode([
        'totals'=>['orders'=>$orders,'revenue'=>$revenue,'avg'=>$avg],
        'statusBreakdown'=>$brk,'salesByCategory'=>$cat,'salesOverTime'=>$time,
        'filters'=>['start'=>$start,'end'=>$end,'status'=>$status]
    ]);
} catch (Exception $e){
    echo json_encode(['error'=>$e->getMessage()]);
}