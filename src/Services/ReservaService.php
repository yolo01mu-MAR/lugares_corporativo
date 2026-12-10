<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\ReservaRepository;use App\Http\HttpError;
final class ReservaService {
 public function __construct(private ReservaRepository $repo,private ReglasNegocioService $rules,private AuthService $auth){}
 public function estado():array{$v=$this->rules->ventana();$u=$this->auth->actual();return $v+['registroConCodigo'=>($_ENV['CODIGO_REGISTRO']??'')!=='','usuario'=>$u,'misReservas'=>$u?$this->repo->mias($u['id'],array_column($v['fechas'],'fecha')):[]];}
 public function ocupacion(string $f):array{$this->auth->exigir();$this->rules->exigirFecha($f);return ['fecha'=>$f,'reservas'=>array_map(fn($r)=>['lugar'=>$r['lugar'],'usuarioId'=>(int)$r['usuarioId'],'nombre'=>$r['nombre']],$this->repo->ocupacion($f))];}
 public function reservar(string $f,array $d):array{$u=$this->auth->exigir();$this->rules->exigirFecha($f);$l=$this->rules->texto($d,'lugar',20);return $this->repo->transaccion($f,fn()=>$this->rules->exigirFecha($f),fn()=>$this->repo->reservar($f,$u['id'],$l));}
 public function cancelar(string $f,?string $l):array{$u=$this->auth->exigir();if($l!==null)throw new HttpError(403,'SOLO_ADMIN','Solo administradores.');$this->rules->exigirFecha($f);return $this->repo->transaccion($f,fn()=>$this->rules->exigirFecha($f),fn()=>$this->repo->cancelar($f,$u['id'],$l));}
}
