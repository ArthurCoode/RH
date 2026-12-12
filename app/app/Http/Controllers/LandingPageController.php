<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Landing page pública: calculadora 5x2 (Livewire) + apresentação do produto.
 *
 * O conteúdo fixo fica fora do componente Livewire para não ser redesenhado a
 * cada tecla digitada na calculadora. Os dados estruturados (JSON-LD) saem do
 * mesmo conteúdo que aparece na página: Google e buscadores com IA penalizam
 * marcação que não bate com o texto visível.
 */
class LandingPageController extends Controller
{
    public const string TITLE = 'Diagnóstico 5x2: calculadora grátis de funcionários | RH na Mão';

    public const string DESCRIPTION = 'Diagnóstico 5x2 grátis: calcule quantos funcionários faltam e quanto custa contratar, pagar hora extra ou mudar o horário. Depois, gere a escala pronta.';

    /** Última revisão do conteúdo (aparece na página e em dateModified). */
    public const string REVIEWED_AT = '2026-12-11';

    public const string OG_IMAGE = '/og/diagnostico-5x2.png';

    /**
     * Recursos do produto. "soon" = fora do corte de lançamento (docs/plano.md, seção 17).
     *
     * @var list<array{icon: string, title: string, text: string}>
     */
    public const array FEATURES = [
        ['icon' => 'sparkles', 'title' => 'Escala automática', 'text' => 'Informe o horário, a cobertura e a equipe. A escala sai em segundos, com duas folgas para cada pessoa e sem buracos no atendimento.'],
        ['icon' => 'shield-check', 'title' => 'Dentro das regras', 'text' => 'Cada turno é conferido contra a jornada diária e semanal, o descanso de 11 horas entre turnos e o limite de horas extras.'],
        ['icon' => 'arrows-right-left', 'title' => 'Edição com alerta na hora', 'text' => 'Arraste um turno para outro dia. Se a mudança quebrar uma regra, o aviso aparece antes de você publicar.'],
        ['icon' => 'user-plus', 'title' => 'Faltas cobertas em minutos', 'text' => 'Alguém faltou? O sistema sugere quem pode cobrir sem estourar a jornada, do mais barato ao mais caro.'],
        ['icon' => 'arrow-path', 'title' => 'Troca de folga sem bagunça', 'text' => 'O funcionário pede a troca, o colega aceita e o sistema confere as regras antes de chegar até você.'],
        ['icon' => 'device-phone-mobile', 'title' => 'Escala no celular da equipe', 'text' => 'Cada pessoa recebe um link e vê a própria escala no celular, sem criar senha nem instalar nada.'],
    ];

    /**
     * @var list<array{icon: string, title: string, text: string}>
     */
    public const array COMING_SOON = [
        ['icon' => 'document-check', 'title' => 'Documentos da mudança de jornada', 'text' => 'Aditivo e comunicado gerados por funcionário, com assinatura pelo celular.'],
        ['icon' => 'chart-bar', 'title' => 'Plano de transição 42h → 40h', 'text' => 'As duas etapas da lei simuladas com escala e custo.'],
        ['icon' => 'clock', 'title' => 'Ponto e banco de horas', 'text' => 'Importação do arquivo do relógio de ponto e comparação com a escala.'],
        ['icon' => 'briefcase', 'title' => 'Painel do contador', 'text' => 'Todos os clientes do escritório e o fechamento do mês em um lugar.'],
    ];

    /**
     * Perguntas frequentes: aparecem na página e no FAQPage.
     *
     * @var list<array{q: string, a: string}>
     */
    public const array FAQ = [
        [
            'q' => 'O que é a escala 5x2?',
            'a' => 'É a organização em que cada funcionário trabalha 5 dias e tem 2 folgas remuneradas por semana. A Emenda Constitucional 141/2026 encerra a escala 6x1 e torna a 5x2 a regra.',
        ],
        [
            'q' => 'Quando a escala 5x2 começa a valer?',
            'a' => 'A emenda foi promulgada em 16 de outubro de 2026 e entra em vigor em meados de dezembro de 2026. A jornada semanal cai de 44 para 42 horas na vigência e depois para 40 horas, sem redução de salário.',
        ],
        [
            'q' => 'Meu negócio abre 6 ou 7 dias por semana. Preciso contratar?',
            'a' => 'Nem sempre. Como cada pessoa passa a trabalhar 5 dias, quem abre 6 ou 7 dias precisa redistribuir as folgas. Às vezes a equipe atual dá conta; às vezes faltam pessoas. O Diagnóstico 5x2 mostra quantas faltam e compara o custo de contratar, pagar hora extra ou mudar o horário.',
        ],
        [
            'q' => 'Como o Diagnóstico 5x2 chega ao número de funcionários?',
            'a' => 'Para cada dia, ela soma as horas de cobertura necessárias e divide pela jornada diária, sem deixar faltar gente no horário mais movimentado. Depois, como cada pessoa trabalha no máximo 5 dias por semana, divide o total da semana por 5. O resultado é um mínimo: a escala real pode precisar de um pouco mais por causa do encaixe dos turnos.',
        ],
        [
            'q' => 'O salário diminui com a redução da jornada?',
            'a' => 'Não. A redução de 44 para 42 horas e depois para 40 horas acontece sem redução de salário.',
        ],
        [
            'q' => 'A convenção coletiva da minha categoria pode ser diferente?',
            'a' => 'Pode. Convenção ou acordo coletivo pode prever regime compensatório com escala diferente da 5x2. Confira a convenção da sua categoria com seu contador.',
        ],
        [
            'q' => 'O que o RH na Mão faz além do Diagnóstico 5x2?',
            'a' => 'Monta a escala 5x2 automaticamente, confere as regras de jornada, sugere quem cobre uma falta, organiza trocas de folga e mostra a escala no celular de cada funcionário.',
        ],
        [
            'q' => 'Quanto custa?',
            'a' => 'O Diagnóstico 5x2 é grátis e não pede cadastro. Para gerar a escala, você cria uma conta grátis e começa sem cartão de crédito.',
        ],
        [
            'q' => 'O resultado vale como orientação jurídica?',
            'a' => 'Não. É uma estimativa para planejamento. Confirme as regras e os custos com seu contador e verifique a convenção coletiva da sua categoria.',
        ],
        [
            'q' => 'Os dados que eu digito ficam guardados?',
            'a' => 'Só se você pedir para guardar o diagnóstico informando seu e-mail. Nesse caso guardamos o e-mail e os números do diagnóstico, sem nome de funcionário. Você pode pedir a exclusão quando quiser.',
        ],
    ];

    public function __invoke(): View
    {
        $canonical = route('diagnostic');

        return view('pages.landing', [
            'title' => self::TITLE,
            'description' => self::DESCRIPTION,
            'canonical' => $canonical,
            'ogImage' => url(self::OG_IMAGE),
            'jsonLd' => $this->jsonLd($canonical),
            'features' => self::FEATURES,
            'comingSoon' => self::COMING_SOON,
            'faq' => self::FAQ,
            'reviewedAt' => self::REVIEWED_AT,
        ]);
    }

    private function jsonLd(string $canonical): string
    {
        $home = url('/');
        $organization = ['@id' => $home.'#organizacao'];

        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $home.'#organizacao',
                'name' => 'RH na Mão',
                'url' => $home,
                'logo' => url('/icon-512.png'),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home.'#site',
                'name' => 'RH na Mão',
                'url' => $home,
                'inLanguage' => 'pt-BR',
                'publisher' => $organization,
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonical.'#pagina',
                'url' => $canonical,
                'name' => self::TITLE,
                'description' => self::DESCRIPTION,
                'inLanguage' => 'pt-BR',
                'isPartOf' => ['@id' => $home.'#site'],
                'about' => ['@type' => 'Thing', 'name' => 'Escala 5x2'],
                'dateModified' => self::REVIEWED_AT,
                'primaryImageOfPage' => url(self::OG_IMAGE),
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $canonical.'#diagnostico',
                'name' => 'Diagnóstico 5x2',
                'alternateName' => 'Calculadora da escala 5x2',
                'url' => $canonical,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'inLanguage' => 'pt-BR',
                'isAccessibleForFree' => true,
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BRL'],
                'publisher' => $organization,
            ],
            [
                '@type' => 'SoftwareApplication',
                '@id' => $home.'#produto',
                'name' => 'RH na Mão',
                'url' => $home,
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web, Android, iOS',
                'inLanguage' => 'pt-BR',
                'description' => 'Escala 5x2 automática para pequenos negócios: monta a escala, confere as regras de jornada, cobre faltas e mostra a escala no celular da equipe.',
                'featureList' => array_column(self::FEATURES, 'title'),
                'publisher' => $organization,
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonical.'#perguntas',
                'mainEntity' => array_map(fn (array $item) => [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
                ], self::FAQ),
            ],
        ];

        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG,
        );
    }
}
