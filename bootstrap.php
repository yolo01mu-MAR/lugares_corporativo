<?php
declare(strict_types=1);
spl_autoload_register(static function(string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = __DIR__.'/src/'.str_replace('\\','/',substr($class,4)).'.php';
    if (is_file($file)) require $file;
});
foreach (require __DIR__.'/config/local.php' as $key=>$value) {
    $_ENV[$key] = (string)$value;
}
