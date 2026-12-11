<?php
declare(strict_types=1);
namespace App\Services;
use PDO;
final class AuditService {
 public function __construct(private PDO $db){}
 public function registrar(int $u,string $accion,string $entidad,string $id,?array $antes,?array $despues):void {
  if(!$this->db->inTransaction())throw new \LogicException('Auditoría requiere transacción');
  foreach(['hash','token_hash','password'] as $k){unset($antes[$k],$despues[$k]);}
  $s=$this->db->prepare('INSERT INTO audit_logs(usuario_id,accion,entidad,registro_id,datos_anteriores,datos_nuevos,ip_address) VALUES(?,?,?,?,?,?,?)');
  $s->execute([$u,$accion,$entidad,$id,$antes===null?null:json_encode($antes,JSON_THROW_ON_ERROR),$despues===null?null:json_encode($despues,JSON_THROW_ON_ERROR),$_SERVER['REMOTE_ADDR']??'']);
 }
}
