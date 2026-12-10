<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\AdminService;
use App\Middlewares\AdminAuthMiddleware;
use App\Http\{Response,HttpError};
final class AdminLugarController {
 public function __construct(private AdminService $s,private AdminAuthMiddleware $auth){}
 public function dispatch(string $method,string $path):array {
  if($path==='/api/admin/login'&&$method==='POST')return $this->s->login(Response::body());
  $u=$this->auth->exigir();
  if($path==='/api/admin/logout'&&$method==='POST')return $this->auth->salir();
  if(!preg_match('~^/api/admin/(lugares|usuarios|reservas|audit)(?:/([^/]+))?$~D',$path,$m))throw new HttpError(404,'RUTA','Ruta inválida');
  $e=$m[1];$id=$m[2]??null;
  if($method==='GET'&&$id===null)return $this->s->listar($e);
  if($e==='reservas'&&$id===null&&in_array($method,['PUT','DELETE'],true))return $this->s->reserva((int)$u['id'],$method,Response::body());
  if(in_array($e,['lugares','usuarios'],true)&&(($method==='POST'&&$id===null)||(in_array($method,['PUT','DELETE'],true)&&$id!==null))){if($method==='POST')Response::$status=201;return $this->s->abc((int)$u['id'],$e,$method,$id,$method==='DELETE'?[]:Response::body());}
  throw new HttpError(404,'RUTA','Ruta inválida');
 }
}
