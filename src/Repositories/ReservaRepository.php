<?php
declare(strict_types=1);
namespace App\Repositories;
use App\Http\HttpError;
final class ReservaRepository extends BaseRepository {
 public function ocupacion(string $f):array{return $this->query('SELECT r.lugar,r.usuario_id AS usuarioId,u.nombre FROM reservas r JOIN usuarios u ON u.id=r.usuario_id WHERE r.fecha=? AND r.deleted_at IS NULL',[$f])->fetchAll();}
 public function mias(int $id,array $fechas):array{if(!$fechas)return [];return $this->query('SELECT fecha,lugar FROM reservas WHERE usuario_id=? AND deleted_at IS NULL AND fecha IN ('.implode(',',array_fill(0,count($fechas),'?')).') ORDER BY fecha',[$id,...$fechas])->fetchAll();}
 // Una fila existente por fecha evita depender de bloquear una reserva que aún no existe.
 public function transaccion(string $f,callable $validar,callable $operacion):array {
  for($i=0;;$i++){try{$this->db->beginTransaction();$this->query('INSERT INTO dias_reserva(fecha) VALUES(?) ON DUPLICATE KEY UPDATE fecha=fecha',[$f]);$this->query('SELECT fecha FROM dias_reserva WHERE fecha=? FOR UPDATE',[$f])->fetch();$validar();$r=$operacion();$validar();$this->db->commit();return $r;}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();$code=$e instanceof \PDOException?($e->errorInfo[1]??0):0;if(in_array($code,[1205,1213],true)&&$i<2){usleep(random_int(10000,50000));continue;}if($code===1062)throw new HttpError(409,'LUGAR_OCUPADO','Conflicto de reserva.');if(in_array($code,[1205,1213],true))throw new HttpError(503,'REINTENTAR','Servidor ocupado, reintenta.');throw $e;}}
 }
 public function reservar(string $f,int $u,string $l):array {
  if(!$this->query('SELECT id FROM lugares WHERE id=? AND deleted_at IS NULL AND habilitado=1 AND pendiente_revision=0 FOR UPDATE',[$l])->fetch())throw new HttpError(404,'LUGAR_INEXISTENTE','Lugar inexistente.');
  if(!$this->query('SELECT id FROM usuarios WHERE id=? AND deleted_at IS NULL FOR UPDATE',[$u])->fetch())throw new HttpError(404,'USUARIO_INEXISTENTE','Usuario inexistente.');
  $old=$this->query('SELECT id,lugar FROM reservas WHERE fecha=? AND usuario_activo=? FOR UPDATE',[$f,$u])->fetch();$target=$this->query('SELECT usuario_id FROM reservas WHERE fecha=? AND lugar_activo=? FOR UPDATE',[$f,$l])->fetch();
  if($target&&(int)$target['usuario_id']!==$u)throw new HttpError(409,'LUGAR_OCUPADO','El lugar '.$l.' ya está ocupado.');
  if($old&&$old['lugar']===$l)return ['fecha'=>$f,'lugar'=>$l,'anterior'=>null];
  if($old)$this->query('UPDATE reservas SET deleted_at=UTC_TIMESTAMP(6) WHERE id=?',[$old['id']]);
  $this->query('INSERT INTO reservas(fecha,lugar,usuario_id) VALUES(?,?,?)',[$f,$l,$u]);return ['fecha'=>$f,'lugar'=>$l,'anterior'=>$old['lugar']??null];
 }
 public function cancelar(string $f,int $u,?string $l):array{$r=$l===null?$this->query('SELECT id,lugar FROM reservas WHERE fecha=? AND usuario_activo=? FOR UPDATE',[$f,$u])->fetch():$this->query('SELECT id,lugar FROM reservas WHERE fecha=? AND lugar_activo=? FOR UPDATE',[$f,$l])->fetch();if(!$r)throw new HttpError(404,'SIN_RESERVA','No existe reserva.');$this->query('UPDATE reservas SET deleted_at=UTC_TIMESTAMP(6) WHERE id=?',[$r['id']]);return ['fecha'=>$f,'lugar'=>$r['lugar']];}
}
