<?php

use App\Actions\Tenants\CreateTenant;
use App\Models\Tenant;
use App\Models\Tenant\Location;
use App\Models\Tenant\PrivacyPolicy;
use App\Models\Tenant\User;
use App\Models\UserIndex;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Stancl\Tenancy\Events\CreatingDatabase;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

test('cria schema, usuário MySQL, domínio, dono, garagem desligada e política v1', function () {
    $tenant = createTenant('lojaz', 'Z@X.com');

    expect(schemaExists('lojaz'))->toBeTrue()
        ->and(DB::connection('migrator')->select("SELECT 1 FROM mysql.user WHERE User = 'x_lojaz'"))->toHaveCount(1)
        ->and($tenant->domains()->pluck('domain')->all())->toBe(['lojaz.localhost'])
        ->and(UserIndex::findOrFail('z@x.com')->tenant_id)->toBe('lojaz');

    Tenant::findOrFail('lojaz')->run(function () {
        expect(User::sole()->role)->toBe('owner')
            ->and(Location::where('type', 'garage')->where('active', false)->count())->toBe(1)
            ->and(PrivacyPolicy::current()->version)->toBe(1)
            ->and(PrivacyPolicy::current()->body)->toContain('Loja lojaz')
            ->toContain('Versão 1, de '.now()->format('d/m/Y'))
            ->not->toContain('{{');
    });
});

test('a senha do usuário MySQL fica cifrada no banco central', function () {
    createTenant('lojaz');
    $password = Tenant::findOrFail('lojaz')->database()->getPassword();

    expect($password)->toHaveLength(40)
        ->and((string) DB::table('tenants')->where('id', 'lojaz')->value('data'))->not->toContain($password);
});

test('falha no meio desfaz tudo e dá para rodar de novo', function () {
    brokenMigrations();

    expect(fn () => createTenant('ruimloja'))->toThrow(Exception::class, 'tabela_que_nao_existe');

    expect(schemaExists('ruimloja'))->toBeFalse()
        ->and(DB::connection('migrator')->select("SELECT 1 FROM mysql.user WHERE User = 'x_ruimloja'"))->toBeEmpty()
        ->and(Tenant::find('ruimloja'))->toBeNull()
        ->and(UserIndex::count())->toBe(0);

    config(['tenancy.migration_parameters.--path' => [database_path('migrations/tenant')]]);
    createTenant('ruimloja');
    expect(schemaExists('ruimloja'))->toBeTrue();
});

test('falha antes de existir o schema remove a matriz', function () {
    Event::listen(CreatingDatabase::class, fn () => throw new RuntimeException('sem schema'));

    expect(fn () => createTenant('lojaz'))->toThrow(RuntimeException::class, 'sem schema')
        ->and(Tenant::count())->toBe(0);
});

test('falha ao indexar o e-mail apaga schema e matriz', function () {
    UserIndex::creating(fn () => throw new RuntimeException('sem índice'));

    expect(fn () => createTenant('lojaz'))->toThrow(RuntimeException::class, 'sem índice')
        ->and(schemaExists('lojaz'))->toBeFalse()
        ->and(Tenant::count())->toBe(0);
});

test('se o próprio desfazer falhar, o erro original é o que sobe', function () {
    brokenMigrations();
    Tenant::deleting(fn () => throw new RuntimeException('falha ao desfazer'));

    expect(fn () => createTenant('ruimloja'))->toThrow(Exception::class, 'tabela_que_nao_existe');
});

test('não toca num schema que já existe com o mesmo nome', function () {
    $old = new Tenant(['tenancy_db_name' => 'testing_tenant_antiga']);
    $old->database()->manager()->createDatabase(new Tenant(['tenancy_db_name' => 'testing_tenant_antiga', 'tenancy_db_username' => 'x_antiga', 'tenancy_db_password' => 'senhaDeTeste123']));

    expect(fn () => createTenant('antiga'))->toThrow(InvalidArgumentException::class, 'já existe')
        ->and(schemaExists('antiga'))->toBeTrue();
});

test('recusa entrada inválida sem criar nada', function (array $args, string $message) {
    createTenant('lojaa', 'usado@x.com');

    expect(fn () => app(CreateTenant::class)->handle(...$args))
        ->toThrow(InvalidArgumentException::class, $message);

    expect(Tenant::count())->toBe(1);
})->with([
    'slug com símbolo' => [['loja-b', 'B', 'b@x.com', 'B', 'senha-forte-123'], 'slug'],
    'slug repetido' => [['lojaa', 'B', 'b@x.com', 'B', 'senha-forte-123'], 'já existe'],
    'e-mail já usado' => [['lojab', 'B', 'USADO@x.com', 'B', 'senha-forte-123'], 'e-mail'],
    'e-mail inválido' => [['lojab', 'B', 'nada', 'B', 'senha-forte-123'], 'e-mail'],
    'senha curta' => [['lojab', 'B', 'b@x.com', 'B', 'curta'], '12'],
    'senha que o bcrypt cortaria' => [['lojab', 'B', 'b@x.com', 'B', str_repeat('a', 73)], '72'],
]);
