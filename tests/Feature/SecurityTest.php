<?php

use App\Models\Categoria;
use App\Models\User;
use App\Services\R2StorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('includes security headers on API responses', function () {
    $response = $this->getJson('/api/cardapio/categorias');

    $response->assertSuccessful()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('requires current_password when updating user password', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);
    $token = $user->createToken('current')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/user/edit', [
            'password' => 'new-password-456',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password']);
});

it('rejects wrong current_password when updating user password', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);
    $token = $user->createToken('current')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/user/edit', [
            'current_password' => 'wrong-password',
            'password' => 'new-password-456',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password']);
});

it('updates password with valid current_password and revokes other tokens', function () {
    $user = User::factory()->create(['password' => Hash::make('old-password-123')]);
    $currentToken = $user->createToken('current');
    $otherToken = $user->createToken('other');

    $this->withToken($currentToken->plainTextToken)
        ->putJson('/api/user/edit', [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
        ])
        ->assertSuccessful();

    $user->refresh();
    expect(Hash::check('new-password-456', $user->password))->toBeTrue();
    expect($user->tokens()->whereKey($currentToken->accessToken->getKey())->exists())->toBeTrue();
    expect($user->tokens()->whereKey($otherToken->accessToken->getKey())->exists())->toBeFalse();
});

it('allows updating name without requiring current_password', function () {
    $user = User::factory()->create(['name' => 'Old Name']);
    $token = $user->createToken('current')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/user/edit', [
            'name' => 'New Name',
        ])
        ->assertSuccessful();

    expect($user->fresh()->name)->toBe('New Name');
});

it('rate limits login attempts', function () {
    User::factory()->create([
        'email' => 'rate-limit@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/auth/login', [
            'email' => 'rate-limit@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $this->postJson('/api/auth/login', [
        'email' => 'rate-limit@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

it('rejects non-image uploads in R2StorageService', function () {
    Storage::fake('r2');

    $file = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
    $service = app(R2StorageService::class);

    expect(fn () => $service->upload($file, 'test-file', 'dev/produtos', 'public'))
        ->toThrow(InvalidArgumentException::class);

    expect(Storage::disk('r2')->allFiles())->toBeEmpty();
});

it('rejects non-image uploads when creating a product', function () {
    Storage::fake('r2');
    $user = User::factory()->create();
    $categoria = Categoria::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/cardapio/produtos/cria', [
            'id_categoria' => $categoria->id_categoria,
            'nome' => 'Produto Invalido',
            'descricao' => 'Teste upload invalido.',
            'imagem' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            'preco' => 15.00,
            'eh_vegano' => false,
            'eh_sem_gluten' => false,
            'em_estoque' => true,
            'porcoes' => 1,
        ])
        ->assertUnprocessable()
        ->assertJsonPath('result.imagem.0', 'A imagem deve ser do tipo: jpeg, jpg, png, webp ou gif');
});
