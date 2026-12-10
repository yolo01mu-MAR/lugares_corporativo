<?php
declare(strict_types=1);
namespace App\Config;
use PDO;
final class Database {
 public static function connect(): PDO {
  $e=$_ENV;
  $db=new PDO('mysql:host='.$e['DB_HOST'].';port='.$e['DB_PORT'].';dbname='.$e['DB_NAME'].';charset=utf8mb4',$e['DB_USER'],$e['DB_PASSWORD'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $db->exec("SET time_zone = '+00:00'");
  $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
  return $db;
 }
}
