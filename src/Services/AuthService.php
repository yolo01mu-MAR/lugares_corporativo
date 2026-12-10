<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\AuthRepository;use App\Http\HttpError;
final class AuthService {
 public function __construct(private AuthRepository $repo,private ReglasNegocioService $rules,private ?RegistroOtpService $otp=null){}
 private function rol(array $u):array{return ['id'=>(int)$u['id'],'nombre'=>$u['nombre'],'email'=>$u['email'],'rol'=>$u['rol'],'esAdmin'=>$u['rol']==='SISTEMAS_ADMIN'];}
 public function actual():?array{$t=$_COOKIE['sesion']??'';if(!is_string($t)||!preg_match('/^[a-f0-9]{64}$/D',$t))return null;$u=$this->repo->actual(hash('sha256',$t));return $u?$this->rol($u):null;}
 public function exigir():array{return $this->actual()??throw new HttpError(401,'SIN_SESION','Tu sesión expiró.');}
 private function cookie(string $t,int $exp):void{setcookie('sesion',$t,['expires'=>$exp,'path'=>'/','secure'=>($_ENV['COOKIE_SECURE']??'true')==='true','httponly'=>true,'samesite'=>'Lax']);}
 private function iniciar(int $id):array{$this->salir();$t=bin2hex(random_bytes(32));$this->repo->sesion(hash('sha256',$t),$id);$this->cookie($t,time()+2592000);return ['usuario'=>$this->rol($this->repo->usuario($id))];}
 public function salir():array{$t=$_COOKIE['sesion']??'';if(is_string($t)&&$t!=='')$this->repo->salir(hash('sha256',$t));$this->cookie('',1);return ['ok'=>true];}
 public function acceso(array $d,bool $registro):array{
  $email=strtolower($this->rules->texto($d,'email',254));$pw=$d['password']??null;if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($pw)||strlen($pw)>800||str_contains($pw,"\0"))throw new HttpError(422,'VALIDACION','Correo o contraseña inválidos.');
  if($registro){$n=$this->rules->texto($d,'nombre',80,2);if(mb_strlen($pw)<8||mb_strlen($pw)>200)throw new HttpError(422,'PASSWORD_INVALIDO','Contraseña de 8 a 200 caracteres.');try{$id=($this->otp??throw new HttpError(503,'REGISTRO_NO_DISPONIBLE','Registro no disponible.'))->verificar($email,$n,$pw,$d['codigo']??null);}catch(\PDOException $e){if(($e->errorInfo[1]??0)==1062)throw new HttpError(409,'EMAIL_REGISTRADO','Correo registrado.');throw $e;}return $this->iniciar($id);}
  $u=$this->repo->email($email);$hash=$u['hash']??'$argon2id$v=19$m=65536,t=4,p=1$Ym9ndXNkdW1teXNhbHQxMjM$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';$valid=password_verify($pw,$hash);if(!$u||!$valid)throw new HttpError(401,'CREDENCIALES','Correo o contraseña incorrectos.');if(password_needs_rehash($hash,PASSWORD_ARGON2ID))$this->repo->rehash((int)$u['id'],password_hash($pw,PASSWORD_ARGON2ID));return $this->iniciar((int)$u['id']);
 }
}
