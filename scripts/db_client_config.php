<?php

/**
 * Uso interno de scripts/backup_db.sh.
 *
 * Grava no arquivo indicado um bloco [client] com as credenciais da conexão padrão da
 * aplicação, para o mysqldump ler com --defaults-extra-file. A senha vai só para esse
 * arquivo (o chamador cria com permissão 0600 e apaga ao final); nunca para a saída.
 *
 * Saída padrão: apenas o nome do banco.
 * Código de saída: 0 = arquivo gravado | 3 = conexão não é MySQL/MariaDB | 1 = erro.
 *
 *   php scripts/db_client_config.php /caminho/do/arquivo-temporario
 */

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\ConfigurationUrlParser;

$target = $argv[1] ?? '';

if ($target === '' || ! is_file($target) || ! is_writable($target)) {
    fwrite(STDERR, "Informe um arquivo temporário já criado (0600) para receber as credenciais.\n");
    exit(1);
}

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

$connectionName = (string) config('database.default');
$connection = config("database.connections.{$connectionName}");

if (! is_array($connection)) {
    fwrite(STDERR, "Conexão de banco {$connectionName} não está configurada.\n");
    exit(1);
}

// DB_URL (quando usada) tem prioridade sobre host, usuário e senha avulsos — mesma regra do Laravel.
$connection = (new ConfigurationUrlParser)->parseConfiguration($connection);

$driver = (string) ($connection['driver'] ?? '');
if (! in_array($driver, ['mysql', 'mariadb'], true)) {
    fwrite(STDERR, "Conexão {$connectionName} usa o driver {$driver}; backup por mysqldump não se aplica.\n");
    exit(3);
}

$database = trim((string) ($connection['database'] ?? ''));
if ($database === '') {
    fwrite(STDERR, "Nome do banco vazio na conexão {$connectionName}.\n");
    exit(1);
}

/**
 * Valor entre aspas para arquivo de opções do MySQL (escapa barra invertida e aspas).
 */
$quote = static fn (string $value): string => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';

$lines = [
    '[client]',
    'user='.$quote((string) ($connection['username'] ?? '')),
    'password='.$quote((string) ($connection['password'] ?? '')),
];

$socket = trim((string) ($connection['unix_socket'] ?? ''));
if ($socket !== '') {
    $lines[] = 'socket='.$quote($socket);
} else {
    $lines[] = 'host='.$quote((string) ($connection['host'] ?? '127.0.0.1'));
    $lines[] = 'port='.(int) ($connection['port'] ?? 3306);
}

$charset = trim((string) ($connection['charset'] ?? ''));
if ($charset !== '') {
    $lines[] = 'default-character-set='.$charset;
}

if (file_put_contents($target, implode("\n", $lines)."\n", LOCK_EX) === false) {
    fwrite(STDERR, "Não foi possível gravar o arquivo de credenciais.\n");
    exit(1);
}

@chmod($target, 0600);

echo $database;

exit(0);
