<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Arquivos para buscadores e assistentes de IA, gerados com o domínio do APP_URL
 * (assim nada precisa ser editado à mão no lançamento).
 */
class SeoFilesController extends Controller
{
    /** Áreas logadas: não interessam a buscadores. */
    private const array PRIVATE_PATHS = ['/painel', '/configuracoes', '/unidades', '/equipe', '/escala', '/webhooks', '/login', '/register', '/forgot-password'];

    /**
     * Robôs de IA liberados explicitamente. O "User-agent: *" já libera todos;
     * a lista deixa a intenção clara e facilita bloquear um deles no futuro.
     */
    private const array AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended'];

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        foreach (self::PRIVATE_PATHS as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        foreach (self::AI_CRAWLERS as $bot) {
            $lines[] = '';
            $lines[] = 'User-agent: '.$bot;
            $lines[] = 'Allow: /';

            foreach (self::PRIVATE_PATHS as $path) {
                $lines[] = 'Disallow: '.$path;
            }
        }

        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * llms.txt: resumo em Markdown para assistentes de IA (proposta llmstxt.org).
     */
    public function llms(): Response
    {
        return response()
            ->view('seo.llms', [
                'faq' => LandingPageController::FAQ,
                'features' => LandingPageController::FEATURES,
                'reviewedAt' => LandingPageController::REVIEWED_AT,
            ])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', ['urls' => [
                ['loc' => route('diagnostic'), 'lastmod' => LandingPageController::REVIEWED_AT],
            ]])
            ->header('Content-Type', 'application/xml');
    }
}
