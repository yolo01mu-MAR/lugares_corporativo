<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\AuthService;use App\Http\Response;
final class AuthController {public function __construct(private AuthService $s){}public function registro():array{$r=$this->s->acceso(Response::body(),true);Response::$status=201;return $r;}public function login():array{return $this->s->acceso(Response::body(),false);}public function logout():array{return $this->s->salir();}}
