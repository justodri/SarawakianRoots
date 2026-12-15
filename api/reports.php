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

$r=$conn->query("SELECT COUNT(*) AS o, COALESCE(SUM(CASE WHEN order_status IN ('shipped','delivered','completed') THEN total ELSE 0 END),0) AS rev FROM orders")->fetch_assoc();
$orders=(int)$r['o']; $revenue=(float)$r['rev']; $avg=$orders>0?$revenue/$orders:0;

$out=[];
$res=$conn->query("SELECT order_status AS status, COUNT(*) AS count, COALESCE(SUM(total),0) AS amount FROM orders GROUP BY order_status ORDER BY count DESC");
while($row=$res->fetch_assoc()){ $out[]=['status'=>$row['status'],'count'=>(int)$row['count'],'amount'=>(float)$row['amount']]; }

echo json_encode(['totals'=>['orders'=>$orders,'revenue'=>$revenue,'avg'=>$avg],'statusBreakdown'=>$out]);