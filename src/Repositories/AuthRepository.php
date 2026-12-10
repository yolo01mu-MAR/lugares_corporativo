<?php
declare(strict_types=1);
namespace App\Repositories;
final class AuthRepository extends BaseRepository {
 public function email(string $e):array|false{return $this->query('SELECT * FROM usuarios WHERE email=? AND deleted_at IS NULL',[$e])->fetch();}
 public function crear(string $e,string $n,string $h):int{$this->query('INSERT INTO usuarios(email,nombre,hash) VALUES(?,?,?)',[$e,$n,$h]);return (int)$this->db->lastInsertId();}
 public function usuario(int $id):array|false{return $this->query('SELECT id,email,nombre,rol FROM usuarios WHERE id=? AND deleted_at IS NULL',[$id])->fetch();}
 public function sesion(string $h,int $id):void{$this->query('INSERT INTO sesiones(token_hash,usuario_id,expira_en) VALUES(?,?,UTC_TIMESTAMP(6)+INTERVAL 30 DAY)',[$h,$id]);}
 public function actual(string $h):array|false{return $this->query('SELECT u.id,u.email,u.nombre,u.rol FROM sesiones s JOIN usuarios u ON u.id=s.usuario_id WHERE s.token_hash=? AND s.expira_en>UTC_TIMESTAMP(6) AND s.deleted_at IS NULL AND u.deleted_at IS NULL',[$h])->fetch();}
 public function salir(string $h):void{$this->query('UPDATE sesiones SET deleted_at=UTC_TIMESTAMP(6) WHERE token_hash=? AND deleted_at IS NULL',[$h]);}
 public function rehash(int $id,string $hash):void{$this->query('UPDATE usuarios SET hash=? WHERE id=?',[$hash,$id]);}
}
