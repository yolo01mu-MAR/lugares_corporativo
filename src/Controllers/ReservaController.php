<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\ReservaService;use App\Http\Response;
final class ReservaController {public function __construct(private ReservaService $s){}public function estado():array{return $this->s->estado();}public function ocupacion():array{$f=$_GET['fecha']??'';return $this->s->ocupacion(is_string($f)?$f:'');}public function reservar(string $f):array{return $this->s->reservar($f,Response::body());}public function cancelar(string $f,?string $l):array{return $this->s->cancelar($f,$l);}}
