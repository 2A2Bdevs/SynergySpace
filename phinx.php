<?php
declare(strict_types=1);
// Local XAMPP defaults. Set environment variables for other development machines.
// Never commit a real password or deploy this root account configuration publicly.
$environmentValue=static function(string $name,string $default):string {
    $value=getenv($name);
    return $value===false?$default:$value;
};
$local=[
    'adapter'=>'mysql',
    'host'=>$environmentValue('DB_HOST','127.0.0.1'),
    'user'=>$environmentValue('DB_USER','root'),
    'pass'=>$environmentValue('DB_PASSWORD',''),
    'port'=>(int)$environmentValue('DB_PORT','3306'),
    'charset'=>'utf8mb4',
    'collation'=>'utf8mb4_unicode_ci'
];
return [
    'paths'=>[
        'migrations'=>__DIR__.'/database/migrations',
        'seeds'=>__DIR__.'/database/seeds',
    ],
    'environments'=>[
        'default_migration_table'=>'phinxlog',
        'default_environment'=>'development',
        'development'=>$local+['name'=>$environmentValue('DB_NAME','synergyspace')],
        'baseline_test'=>$local+['name'=>$environmentValue('DB_BASELINE_NAME','synergyspace_baseline_test')],
    ],
    'version_order'=>'creation',
];
