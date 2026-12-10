<?php
declare(strict_types=1);
namespace App\Middlewares;
use App\Repositories\AuthRepository;
use App\Http\HttpError;
final class AdminAuthMiddleware {
 public function __construct(private AuthRepository $repo){}
 public function salir():array { $this->repo->salir(hash('sha256',substr($_SERVER['HTTP_AUTHORIZATION'],7)));return ['ok'=>true]; }
 public function exigir(): array {
  if(!preg_match('/^Bearer ([a-f0-9]{64})$/D',$_SERVER['HTTP_AUTHORIZATION']??'', $m))throw new HttpError(401,'TOKEN','Token requerido.');
  $u=$this->repo->actual(hash('sha256',$m[1]));
  if(!$u)throw new HttpError(401,'TOKEN','Token inválido.');
  if($u['rol']!=='SISTEMAS_ADMIN')throw new HttpError(403,'ROL','Solo Sistemas.');
  return $u;
 }
}
