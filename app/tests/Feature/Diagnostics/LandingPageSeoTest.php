<?php

use App\Http\Controllers\LandingPageController;

/**
 * Landing page pública: conteúdo de venda, metadados para o Google e arquivos
 * para buscadores e assistentes de IA.
 */
it('renders the landing page without login, with the calculator and product sections', function () {
    $this->get(route('diagnostic'))
        ->assertOk()
        ->assertSee('Quantos funcionários você precisa na escala 5x2?')
        ->assertSeeLivewire('diagnostic.calculator')
        ->assertSee('O que muda com a escala 5x2')
        ->assertSee('Como calcular quantos funcionários a 5x2 exige')
        ->assertSee('Tudo o que a escala do dia a dia pede')
        ->assertSee('Em breve')
        ->assertSee('Não é orientação jurídica');
});

it('has search and social metadata pointing to the canonical URL', function () {
    $canonical = route('diagnostic');

    $this->get($canonical)
        ->assertSee('<title>'.e(LandingPageController::TITLE).'</title>', false)
        ->assertSee('<meta name="description" content="'.e(LandingPageController::DESCRIPTION).'"', false)
        ->assertSee('<link rel="canonical" href="'.$canonical.'"', false)
        ->assertSee('<meta property="og:image" content="'.url(LandingPageController::OG_IMAGE).'"', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image"', false)
        ->assertSee('max-image-preview:large', false);

    expect(mb_strlen(LandingPageController::DESCRIPTION))->toBeLessThanOrEqual(160);
    expect(public_path(ltrim(LandingPageController::OG_IMAGE, '/')))->toBeFile();
});

it('publishes structured data that matches the visible content', function () {
    $html = $this->get(route('diagnostic'))->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', (string) $html, $match);
    $data = json_decode($match[1] ?? '', true, flags: JSON_THROW_ON_ERROR);
    $types = array_column($data['@graph'], '@type');

    expect($types)->toContain('Organization', 'WebSite', 'WebPage', 'WebApplication', 'SoftwareApplication', 'FAQPage');

    $faq = collect($data['@graph'])->firstWhere('@type', 'FAQPage');
    expect($faq['mainEntity'])->toHaveCount(count(LandingPageController::FAQ));

    // Toda pergunta marcada também precisa estar visível na página.
    foreach (LandingPageController::FAQ as $item) {
        expect($html)->toContain(e($item['q']));
    }
});

it('serves robots.txt with the sitemap on the app domain and private areas blocked', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Sitemap: '.route('sitemap'), false)
        ->assertSee('Disallow: /dashboard', false)
        ->assertSee('User-agent: GPTBot', false)
        ->assertSee('User-agent: ClaudeBot', false);
});

it('serves llms.txt summarizing the product for AI assistants', function () {
    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('# RH na Mão', false)
        ->assertSee(route('diagnostic'), false)
        ->assertSee('Como calcular quantos funcionários a escala 5x2 exige', false)
        ->assertSee(LandingPageController::FAQ[0]['q'], false);
});

it('publishes a sitemap with the landing page and its last review date', function () {
    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('<loc>'.route('diagnostic').'</loc>', false)
        ->assertSee('<lastmod>'.LandingPageController::REVIEWED_AT.'</lastmod>', false);
});
