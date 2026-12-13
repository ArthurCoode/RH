<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoFilesController extends Controller
{
    private const array PRIVATE_PATHS = ['/painel', '/configuracoes', '/unidades', '/equipe', '/escala', '/webhooks', '/login', '/register', '/forgot-password'];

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
