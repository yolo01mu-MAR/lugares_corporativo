<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\AdminRepository;
use App\Http\HttpError;
final class PlanoSyncService {
 public function __construct(private AdminRepository $repo,private AuditService $audit){}
 public function sincronizar(int $actor,array $data):array {
  $png=base64_decode($data['imagen']??'',true);
  $info=is_string($png)?@getimagesizefromstring($png):false;
  if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]!==2360||$info[1]!==2910||strlen($png)>6000000)throw new HttpError(422,'IMAGEN','PNG de plano inválido.');
  $items=$data['lugares']??null;
  if(!is_array($items)||count($items)<1||count($items)>2000) throw new HttpError(422,'PLANO','Se requieren 1 a 2000 etiquetas.');
  $map=[];
  foreach($items as $raw){
   if(!$raw instanceof \stdClass)throw new HttpError(422,'PLANO','Objeto requerido.');
   $v=(array)$raw;$id=$v['codigo']??null;
   if(!is_string($id)||!preg_match('/^[A-Z]{1,2}[0-9]{2,3}$/D',$id)||isset($map[$id]))throw new HttpError(422,'PLANO','Código inválido o duplicado.');
   $zone=preg_replace('/[0-9]+$/','',$id);
   if(($v['zona']??null)!==$zone)throw new HttpError(422,'PLANO','Zona inválida.');
   foreach(['x','y','width','height'] as $k)if(!isset($v[$k])||!is_int($v[$k])||$v[$k]<0)throw new HttpError(422,'PLANO','Geometría inválida.');
   if($v['width']<1||$v['height']<1||$v['x']+$v['width']>2360||$v['y']+$v['height']>2910)throw new HttpError(422,'PLANO','Geometría fuera del lienzo.');
   $map[$id]=[$zone,$v['x'],$v['y'],$v['width'],$v['height']];
  }
  return $this->repo->atomic(function()use($actor,$map,$data,$png){
   if(!$this->repo->query("SELECT id FROM usuarios WHERE id=? AND rol='SISTEMAS_ADMIN' AND deleted_at IS NULL FOR UPDATE",[$actor])->fetch())throw new HttpError(403,'ROL','Permiso revocado');
   $old=[];foreach($this->repo->query('SELECT * FROM lugares ORDER BY id FOR UPDATE')->fetchAll() as $r)$old[$r['id']]=$r;
   $missing=array_keys(array_filter(array_diff_key($old,$map),fn($r)=>!$r['deleted_at']&&$r['x']!==null));
   $out=['nuevos'=>0,'actualizados'=>0,'pendientes'=>0,'sin_cambios'=>0,'desaparecidos'=>$missing];
   if($missing&&($data['confirmar_desaparecidos']??false)!==true)throw new HttpError(409,'CONFIRMAR_PLANO','Códigos desaparecidos: '.implode(', ',$missing));
   foreach($missing as $id){if($this->repo->query('SELECT id FROM reservas WHERE lugar=? AND fecha>=CURRENT_DATE AND deleted_at IS NULL FOR UPDATE',[$id])->fetch())throw new HttpError(409,'RESERVA_VIGENTE','Reserva vigente en '.$id);}
   foreach($map as $id=>$v){$before=$old[$id]??null;
    if($before&&$before['deleted_at'])throw new HttpError(409,'BAJA_LOGICA','Código retirado: '.$id);
    if($before&&[$before['zona'],(int)$before['x'],(int)$before['y'],(int)$before['w'],(int)$before['h']]===$v&&!(int)$before['pendiente_revision']){$out['sin_cambios']++;continue;}
    $this->repo->query($before?'UPDATE lugares SET zona=?,x=?,y=?,w=?,h=?,pendiente_revision=0 WHERE id=?':'INSERT INTO lugares(zona,x,y,w,h,id) VALUES(?,?,?,?,?,?)',[...$v,$id]);
    $after=$this->repo->query('SELECT * FROM lugares WHERE id=?',[$id])->fetch();$this->audit->registrar($actor,$before?'UPDATE':'CREATE','lugares',$id,$before,$after);$out[$before?'actualizados':'nuevos']++;
   }
   foreach($missing as $id){$this->repo->query('UPDATE lugares SET pendiente_revision=1,x=NULL,y=NULL,w=NULL,h=NULL WHERE id=?',[$id]);$this->audit->registrar($actor,'UPDATE','lugares',$id,$old[$id],$this->repo->query('SELECT * FROM lugares WHERE id=?',[$id])->fetch());$out['pendientes']++;}
   $this->repo->query('INSERT INTO planos(imagen,manifiesto,actor) VALUES(?,?,?)',[$png,json_encode($data['lugares'],JSON_THROW_ON_ERROR),$actor]);
   $this->audit->registrar($actor,'UPDATE','plano','catalogo',null,$out);return $out;
  });
 }
}
