<?php
declare(strict_types=1);
namespace App\Repositories;
final class AdminRepository extends BaseRepository {
 public function atomic(callable $fn):mixed {
  $this->db->beginTransaction();try{$this->query('SELECT id FROM admin_mutex WHERE id=1 FOR UPDATE')->fetch();$r=$fn();$this->db->commit();return $r;}catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
}
