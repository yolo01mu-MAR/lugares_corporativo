<?php
declare(strict_types=1);
namespace App\Http;
final class HttpError extends \RuntimeException {
 public function __construct(public int $status,public string $codigo,string $mensaje){parent::__construct($mensaje);}
}
