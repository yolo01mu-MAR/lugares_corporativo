<?php
declare(strict_types=1);
namespace App\Http;
final class Response {
 public static int $status=200;
 public static function send(array $data,int $status=200): void {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
 public static function body(int $limit=16384): array {
  if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json') throw new HttpError(415,'TIPO_CONTENIDO','Se esperaba JSON.');
  $raw=file_get_contents('php://input',false,null,0,$limit+1);
  if(strlen($raw)>$limit) throw new HttpError(413,'CUERPO_GRANDE','Cuerpo demasiado grande.');
  try {$v=json_decode($raw,false,32,JSON_THROW_ON_ERROR);} catch(\JsonException){throw new HttpError(400,'JSON_INVALIDO','JSON inválido.');}
  if(!$v instanceof \stdClass) throw new HttpError(400,'JSON_INVALIDO','Se esperaba un objeto.');return (array)$v;
 }
}
