<?php

/**
 * As telas de entrada vêm logo depois da landing: nada de inglês do starter kit.
 */
dataset('auth screens', [
    'login' => ['login', 'Entrar', ['Log in', 'Password', 'Remember me', 'Forgot your password']],
    'cadastro' => ['register', 'Nome do negócio', ['Create an account', 'Business name', 'Full name', 'Confirm password']],
    'esqueci a senha' => ['password.request', 'senha', ['Forgot password', 'Email password reset link']],
]);

it('renders the auth screens in Portuguese', function (string $route, string $expected, array $english) {
    $response = $this->get(route($route))->assertOk()->assertSeeText($expected);

    foreach ($english as $text) {
        $response->assertDontSeeText($text);
    }
})->with('auth screens');

it('answers validation errors in Portuguese', function () {
    $this->post(route('login.store'), ['email' => 'nao-e-email', 'password' => ''])
        ->assertSessionHasErrors(['password' => 'Preencha o campo senha.']);
});
