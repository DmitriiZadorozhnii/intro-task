<?php
return [
    'class'    => \yii\db\Connection::class,
    'dsn'      => sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? 'db',
        $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '3306',
        $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? 'yii2'
    ),
    'username' => $_ENV['DB_USERNAME'] ?? $_SERVER['DB_USERNAME'] ?? 'yii2',
    'password' => $_ENV['DB_PASSWORD'] ?? $_SERVER['DB_PASSWORD'] ?? '',
    'charset'  => 'utf8mb4',

    #'enableSchemaCache'   => true,
    #'schemaCacheDuration' => 3600,
    #'schemaCache'         => 'cache',
];
