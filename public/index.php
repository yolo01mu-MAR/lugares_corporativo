<?php
declare(strict_types=1);
use App\Config\Database;use App\Http\{Response,HttpError};use App\Services\{AuthService,ReglasNegocioService,ReservaService};use App\Repositories\{AuthRepository,ReservaRepository};use App\Controllers\{AuthController,ReservaController};
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Cache-Control: no-store');header('Referrer-Policy: same-origin');
try {
 require dirname(__DIR__).'/bootstrap.php';
 $method=$_SERVER['REQUEST_METHOD'];$path=rtrim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
 
 $base=rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME']??'/index.php')),'/');
 if($base!==''&&($path===$base||str_starts_with($path,$base.'/'))) $path=substr($path,strlen($base));
 if($path==='/index.php') $path='';
 if($path===''&&$method==='GET'){header('Content-Type: text/html; charset=utf-8');readfile(__DIR__.'/index.html');exit;}
 $origin=$_SERVER['HTTP_ORIGIN']??'';$allowed=array_filter(array_map('trim',explode(',',($_ENV['APP_ORIGIN']??'').','.($_ENV['CORS_ORIGINS']??''))));
 if($origin!==''&&in_array($origin,$allowed,true)){header('Access-Control-Allow-Origin: '.$origin);header('Access-Control-Allow-Credentials: true');header('Vary: Origin');}
 if(!in_array($method,['GET','HEAD'],true)){if(($origin!==''&&!in_array($origin,$allowed,true))||($origin===''&&isset($_SERVER['HTTP_SEC_FETCH_SITE'])&&!in_array($_SERVER['HTTP_SEC_FETCH_SITE'],['same-origin','none'],true)))throw new HttpError(403,'ORIGEN_NO_PERMITIDO','Origen no permitido.');}
 if($method==='OPTIONS'){header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');header('Access-Control-Allow-Headers: Content-Type, Authorization');http_response_code(204);exit;}
 $db=Database::connect();$rules=new ReglasNegocioService();$otp=new \App\Services\RegistroOtpService($db,new \App\Services\MailService());$auth=new AuthService(new AuthRepository($db),$rules,$otp);$a=new AuthController($auth);$r=new ReservaController(new ReservaService(new ReservaRepository($db),$rules,$auth));
 if($method==='GET'&&$path==='/api/plano'){ $p=$db->query('SELECT imagen FROM planos WHERE id='.(int)($_GET['v']??0).'')->fetchColumn();header('Content-Type: image/png');echo $p===false?file_get_contents(__DIR__.'/img/plano.png'):$p;exit;}
 if($method==='GET'&&$path==='/api/lugares'){ $db->beginTransaction();$version=$db->query('SELECT MAX(id) FROM planos')->fetchColumn();$items=$db->query('SELECT id,codigo,zona,x,y,w,h,estado FROM lugares WHERE deleted_at IS NULL AND x IS NOT NULL ORDER BY id')->fetchAll();$db->commit();Response::send(['items'=>$items,'version'=>$version]);}
 if($method==='GET'&&$path==='/api/lugares')exit;
 if($method==='POST'&&$path==='/api/admin/plano/sincronizar'){ $u=(new \App\Middlewares\AdminAuthMiddleware(new AuthRepository($db)))->exigir(); Response::send((new \App\Services\PlanoSyncService(new \App\Repositories\AdminRepository($db),new \App\Services\AuditService($db)))->sincronizar((int)$u['id'],Response::body(9000000)));exit;}
 if(str_starts_with($path,'/api/admin/')){ $ar=new \App\Repositories\AuthRepository($db);$admin=new \App\Controllers\AdminLugarController(new \App\Services\AdminService(new \App\Repositories\AdminRepository($db),new ReservaRepository($db),$ar,new \App\Services\AuditService($db),$rules),new \App\Middlewares\AdminAuthMiddleware($ar));$result=$admin->dispatch($method,$path);Response::send($result,Response::$status);exit;}
 $out=match($method.' '.$path){'GET /api/estado'=>$r->estado(),'POST /api/registro/codigo'=>$otp->solicitar(Response::body()),'POST /api/registro'=>$a->registro(),'POST /api/login'=>$a->login(),'POST /api/logout'=>$a->logout(),'GET /api/reservas'=>$r->ocupacion(),default=>null};
 if($out===null&&preg_match('~^/api/reservas/([^/]+)(?:/([^/]+))?$~D',$path,$m)){$f=rawurldecode($m[1]);$l=isset($m[2])?rawurldecode($m[2]):null;$out=match(true){$method==='PUT'&&$l===null=>$r->reservar($f),$method==='DELETE'=>$r->cancelar($f,$l),default=>null};}
 if($out===null)throw new HttpError(404,'NO_ENCONTRADO','Ruta no encontrada.');Response::send($out,Response::$status);
}catch(Throwable $e){if($e instanceof PDOException && ($e->errorInfo[1]??0)===1062){Response::send(['error'=>'Registro duplicado','codigo'=>'DUPLICADO'],409);}elseif($e instanceof PDOException && in_array(($e->errorInfo[1]??0),[1205,1213],true)){Response::send(['error'=>'Reintenta la operación','codigo'=>'REINTENTAR'],503);}elseif($e instanceof HttpError){Response::send(['codigo'=>$e->codigo,'error'=>$e->getMessage()],$e->status);}else{error_log('Reserva: '.get_class($e).' '.$e->getCode().' '.$e->getMessage());http_response_code(500);header('Content-Type: application/json; charset=utf-8');echo '{"codigo":"ERROR_INTERNO","error":"Ocurrió un error en el servidor."}';}}
