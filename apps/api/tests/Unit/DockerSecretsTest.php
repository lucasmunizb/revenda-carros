<?php

use App\Support\DockerSecrets;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/secrets-'.bin2hex(random_bytes(4));
    mkdir($this->dir);
});

afterEach(function () {
    foreach (['T_SECRET', 'T_SECRET_FILE'] as $k) {
        putenv($k);
        unset($_ENV[$k], $_SERVER[$k]);
    }
    array_map('unlink', glob($this->dir.'/*'));
    rmdir($this->dir);
});

function secretFile(string $dir, string $content): string
{
    file_put_contents($path = $dir.'/s', $content);

    return $path;
}

it('exposes the content of X_FILE as X, without the trailing newline', function () {
    putenv('T_SECRET_FILE='.secretFile($this->dir, "s3 cr3t\n"));

    DockerSecrets::load();

    expect(getenv('T_SECRET'))->toBe('s3 cr3t')
        ->and($_ENV['T_SECRET'])->toBe('s3 cr3t')
        ->and($_SERVER['T_SECRET'])->toBe('s3 cr3t');
});

it('refuses X and X_FILE set together', function () {
    putenv('T_SECRET=plain');
    putenv('T_SECRET_FILE='.secretFile($this->dir, 'x'));

    DockerSecrets::load();
})->throws(RuntimeException::class, 'T_SECRET and T_SECRET_FILE');

it('can run again in the same process (artisan config:cache re-reads bootstrap/app.php)', function () {
    putenv('T_SECRET_FILE='.secretFile($this->dir, 's3cr3t'));

    DockerSecrets::load();
    DockerSecrets::load();

    expect(getenv('T_SECRET'))->toBe('s3cr3t');
});

it('fails when the secret file is missing, without leaking anything but the path', function () {
    putenv('T_SECRET_FILE=/run/secrets/nao-existe');

    DockerSecrets::load();
})->throws(RuntimeException::class, '/run/secrets/nao-existe');

it('does nothing when no X_FILE is set', function () {
    DockerSecrets::load();

    expect(getenv('T_SECRET'))->toBeFalse();
});
