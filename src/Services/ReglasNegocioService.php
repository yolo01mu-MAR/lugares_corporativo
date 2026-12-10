<?php
declare(strict_types=1);
namespace App\Services;
use App\Http\HttpError;
use DateTimeImmutable; use DateTimeZone;
final class ReglasNegocioService {
 public string $zonaHoraria; public int $horaLiberacion; public bool $reservarMananaAntes;
 public function __construct(){ $this->zonaHoraria=$_ENV['ZONA_HORARIA']??'America/Mexico_City';$this->horaLiberacion=max(1,min(23,(int)($_ENV['HORA_LIBERACION']??19)));$this->reservarMananaAntes=($_ENV['RESERVAR_MANANA_ANTES_DE_LIBERACION']??'true')!=='false'; }
 public function ventana(?DateTimeImmutable $now=null): array {
  $z=new DateTimeZone($this->zonaHoraria);$n=($now??new DateTimeImmutable())->setTimezone($z);$h=$n->format('Y-m-d');$m=$n->modify('+1 day')->format('Y-m-d');$antes=(int)$n->format('G')<$this->horaLiberacion;$dias=[];if($antes)$dias[]=$h;if(!$antes||$this->reservarMananaAntes)$dias[]=$m;
  return ['ahora'=>$this->iso($n),'zonaHoraria'=>$this->zonaHoraria,'horaLiberacion'=>$this->horaLiberacion,'reservarMananaAntes'=>$this->reservarMananaAntes,'hoy'=>$h,'fechas'=>array_map(fn($d)=>['fecha'=>$d,'seLibera'=>$this->iso(new DateTimeImmutable(sprintf('%s %02d:00:00',$d,$this->horaLiberacion),$z))],$dias)];
 }
 private function iso(DateTimeImmutable $d):string{return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');}
 public function exigirFecha(string $f):void {if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$f)||!checkdate((int)substr($f,5,2),(int)substr($f,8,2),(int)substr($f,0,4)))throw new HttpError(400,'FECHA_INVALIDA','Fecha inválida.');if(!in_array($f,array_column($this->ventana()['fechas'],'fecha'),true))throw new HttpError(409,'FECHA_CERRADA','Fecha no disponible.');}
 public function texto(array $d,string $k,int $max,int $min=1):string{$v=$d[$k]??null;if(!is_string($v)||mb_strlen(trim($v))<$min||mb_strlen(trim($v))>$max||preg_match('/[\x00-\x1f\x7f]/',$v))throw new HttpError(422,'VALIDACION','Campo inválido: '.$k);return trim($v);}
}
