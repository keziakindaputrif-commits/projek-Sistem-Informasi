<?php
date_default_timezone_set('Asia/Jakarta');
function env($k,$d=''){ $v=getenv($k); return $v===false?$d:$v; }
$opt=[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
if(env('DB_SSL')==='1') $opt[PDO::MYSQL_ATTR_SSL_CA]=env('DB_CA','/etc/ssl/certs/ca-certificates.crt');
$db=new PDO('mysql:host='.env('DB_HOST','127.0.0.1').';port='.env('DB_PORT','3306').';dbname='.env('DB_NAME','kedai_sentosa').';charset=utf8mb4',env('DB_USER','root'),env('DB_PASS'),$opt);
$db->exec("SET time_zone='+07:00'");
function q($sql,$p=[]){ global $db; $s=$db->prepare($sql); $s->execute($p); return $s; }
// Session disimpan di MySQL agar tetap ada walau container berganti
class DbSession implements SessionHandlerInterface{
  function open($p,$n):bool{return true;} function close():bool{return true;}
  function read($id):string{return (string)q('SELECT data FROM sessions WHERE id=? AND updated>?',[$id,time()-36000])->fetchColumn();}
  function write($id,$d):bool{q('REPLACE INTO sessions VALUES(?,?,?)',[$id,$d,time()]);return true;}
  function destroy($id):bool{q('DELETE FROM sessions WHERE id=?',[$id]);return true;}
  function gc($m):int|false{return q('DELETE FROM sessions WHERE updated<?',[time()-36000])->rowCount();}
}
session_set_save_handler(new DbSession,true);
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https']);
session_start();
$_SESSION['csrf']??=bin2hex(random_bytes(16));
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function rp($n){return 'Rp'.number_format((float)$n,0,',','.');}
function go($u){header("Location: $u");exit;}
function csrf(){return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';}
function need(...$r){ if(empty($_SESSION['u']))go('?p=login'); if(!in_array($_SESSION['u']['role'],$r,true)){http_response_code(403);exit('Akses ditolak');} }
