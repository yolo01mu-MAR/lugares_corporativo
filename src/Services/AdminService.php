<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\{AdminRepository,ReservaRepository,AuthRepository};
use App\Http\HttpError;
final class AdminService {
 public function __construct(private AdminRepository $r,private ReservaRepository $reservas,private AuthRepository $auth,private AuditService $audit,private ReglasNegocioService $rules){}
 private function fail(string $m,int $s=422):never{throw new HttpError($s,'ADMIN_ERROR',$m);}
 private function row(string $table,string $id):?array{return $this->r->query("SELECT * FROM $table WHERE id=? FOR UPDATE",[$id])->fetch()?:null;}
 private function actor(int $id):void{if(!$this->r->query("SELECT id FROM usuarios WHERE id=? AND rol='SISTEMAS_ADMIN' AND deleted_at IS NULL FOR UPDATE",[$id])->fetch())$this->fail('Permiso revocado',403);}
 public function login(array $d):array{$email=$this->rules->texto($d,'email',254);$pw=$d['password']??null;$u=$this->auth->email($email);if(!is_string($pw)||strlen($pw)>800||!$u||!password_verify($pw,$u['hash']))$this->fail('Credenciales inválidas',401);if($u['rol']!=='SISTEMAS_ADMIN')$this->fail('Solo Sistemas',403);$t=bin2hex(random_bytes(32));$this->r->query('INSERT INTO sesiones(token_hash,usuario_id,expira_en) VALUES(?,?,UTC_TIMESTAMP(6)+INTERVAL 1 HOUR)',[hash('sha256',$t),$u['id']]);return ['token'=>$t,'expires_in'=>3600];}
 public function listar(string $e):array{return ['items'=>$this->r->query(match($e){'lugares'=>'SELECT * FROM lugares ORDER BY id','usuarios'=>'SELECT id,email,nombre,rol,created_at,updated_at,deleted_at FROM usuarios ORDER BY id','reservas'=>'SELECT * FROM reservas ORDER BY id DESC LIMIT 500','audit'=>'SELECT * FROM audit_logs ORDER BY id DESC LIMIT 200',default=>throw new HttpError(404,'RUTA','Entidad inválida')})->fetchAll()];}
 public function abc(int $actor,string $e,string $method,?string $id,array $d):array {
 if(!in_array($e,['lugares','usuarios'],true))$this->fail('Entidad inválida',404);
 return $this->r->atomic(function()use($actor,$e,$method,$id,$d){$this->actor($actor);$create=$method==='POST';$delete=$method==='DELETE';if(!$create&&!$id)$this->fail('ID obligatorio');$old=$create?null:$this->row($e,$id);if(!$create&&(!$old||$old['deleted_at']))$this->fail('Registro inexistente',404);
 if($e==='lugares'){
  if($create){$id=$this->rules->texto($d,'id',20);if(!preg_match('/^[A-Z]{1,2}[0-9]{2,3}$/D',$id))$this->fail('ID inválido');}
  if($delete||(($d['habilitado']??1)===0)){if($this->r->query('SELECT id FROM reservas WHERE lugar=? AND deleted_at IS NULL AND fecha>=? LIMIT 1',[$id,(new \DateTimeImmutable('now',new \DateTimeZone($_ENV['ZONA_HORARIA']??'America/Mexico_City')))->format('Y-m-d')])->fetch())$this->fail('Existen reservas vigentes o futuras',409);}
  if(!$delete){$v=array_replace($old??['habilitado'=>1],$d);foreach(['x','y','w','h','habilitado'] as $k){if(!isset($v[$k])||!is_int($v[$k])||$v[$k]<0)$this->fail('Campo inválido: '.$k);}if((!is_string($v['zona']??null)||!preg_match('/^[A-Z]{1,2}$/D',$v['zona']))||$v['w']<1||$v['h']<1||$v['x']+$v['w']>2360||$v['y']+$v['h']>2910||$v['habilitado']>1)$this->fail('Geometría o estado inválido');$args=[$v['zona'],$v['x'],$v['y'],$v['w'],$v['h'],$v['habilitado'],$id];$this->r->query($create?'INSERT INTO lugares(zona,x,y,w,h,habilitado,id) VALUES(?,?,?,?,?,?,?)':'UPDATE lugares SET zona=?,x=?,y=?,w=?,h=?,habilitado=? WHERE id=?',$args);}
 }else{
  if(!$create&&(int)$id===$actor&&($delete||isset($d['rol'])))$this->fail('No puedes eliminar o cambiar tu propio rol',409);
  if($delete&&$this->r->query('SELECT id FROM reservas WHERE usuario_id=? AND deleted_at IS NULL AND fecha>=? LIMIT 1',[$id,$this->rules->ventana()['hoy']])->fetch())$this->fail('Usuario con reservas vigentes',409);
  if(!$delete){$v=array_replace($old??['rol'=>'USUARIO'],$d);$n=$this->rules->texto($v,'nombre',80,2);$email=$this->rules->texto($v,'email',254);if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($v['rol'],['USUARIO','SISTEMAS_ADMIN'],true))$this->fail('Email o rol inválido');$hash=$old['hash']??null;if($create||isset($d['password'])){$pw=$d['password']??null;if(!is_string($pw)||strlen($pw)<12||strlen($pw)>800||str_contains($pw,"\0"))$this->fail('Contraseña de 12 a 800 bytes');$hash=password_hash($pw,PASSWORD_ARGON2ID);}if($create){$this->r->query('INSERT INTO usuarios(nombre,email,rol,hash) VALUES(?,?,?,?)',[$n,$email,$v['rol'],$hash]);$id=(string)$this->r->query('SELECT LAST_INSERT_ID()')->fetchColumn();}else{$this->r->query('UPDATE usuarios SET nombre=?,email=?,rol=?,hash=? WHERE id=?',[$n,$email,$v['rol'],$hash,$id]);}}
  if(!$create)$this->r->query('UPDATE sesiones SET deleted_at=UTC_TIMESTAMP(6) WHERE usuario_id=? AND deleted_at IS NULL',[$id]);
 }
 if($delete)$this->r->query("UPDATE $e SET deleted_at=UTC_TIMESTAMP(6) WHERE id=?",[$id]);$new=$this->row($e,$id);$this->audit->registrar($actor,$create?'CREATE':($delete?'DELETE':'UPDATE'),$e,$id,$old,$new);unset($new['hash']);return ['item'=>$new];});}
 public function reserva(int $actor,string $method,array $d):array{
 $f=$this->rules->texto($d,'fecha',10);if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$f)||!checkdate((int)substr($f,5,2),(int)substr($f,8,2),(int)substr($f,0,4)))$this->fail('Fecha inválida');$u=$d['usuario_id']??null;if(!is_int($u)||$u<1)$this->fail('Usuario inválido');
 return $this->reservas->transaccion($f,fn()=>null,function()use($actor,$method,$d,$f,$u){$this->actor($actor);$old=$this->r->query('SELECT * FROM reservas WHERE fecha=? AND usuario_activo=? FOR UPDATE',[$f,$u])->fetch()?:null;if($method==='DELETE'){$out=$this->reservas->cancelar($f,$u,null);$new=$this->row('reservas',(string)$old['id']);}else{$out=$this->reservas->reservar($f,$u,$this->rules->texto($d,'lugar',20));$new=$this->r->query('SELECT * FROM reservas WHERE fecha=? AND usuario_activo=?',[$f,$u])->fetch();}$this->audit->registrar($actor,$method==='DELETE'?'DELETE':($old?'UPDATE':'CREATE'),'reservas',(string)$new['id'],$old,$new);return $out;});}
}
