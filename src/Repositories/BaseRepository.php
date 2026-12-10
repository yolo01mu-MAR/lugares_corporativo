<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
abstract class BaseRepository {public function __construct(protected PDO $db){} public function query(string $sql,array $args=[]): \PDOStatement {$s=$this->db->prepare($sql);$s->execute($args);return $s;}}
