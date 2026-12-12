@php
    $reviewed = \Illuminate\Support\Carbon::parse($reviewedAt)->locale('pt_BR');

    $section = 'mx-auto max-w-6xl scroll-mt-24 px-4 sm:px-6';
    $eyebrow = 'text-sm font-semibold uppercase tracking-wide text-forest-600';
    $h2 = 'mt-2 font-display text-3xl font-extrabold leading-tight tracking-tight text-forest-900 sm:text-4xl';
    $lead = 'mt-4 text-lg text-ink-muted';
    $ctaPrimary = 'rh-press inline-flex items-center justify-center gap-2 rounded-xl bg-cta px-6 py-3.5 font-semibold text-ink shadow-sm hover:bg-cta-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest-700';

    $comparison = [
        ['Montar a escala', 'Horas na planilha, toda semana', 'Pronta em segundos'],
        ['Conferir as regras', 'Na memória de quem monta', 'Alerta antes de publicar'],
        ['Alguém faltou', 'Ligações e grupo de WhatsApp', 'Sugestão de quem pode cobrir'],
        ['Troca de folga', 'Combinada no corredor', 'Pedido, aceite e conferência no app'],
        ['Equipe saber a escala', 'Foto da planilha no grupo', 'Link no celular de cada um'],
    ];

    $audiences = [
        ['icon' => 'building-storefront', 'title' => 'Donos e gerentes', 'text' => 'Lojas, padarias, mercados, restaurantes, farmácias e clínicas com 5 a 100 funcionários. Escala pronta, custo sob controle e menos tempo resolvendo furos.'],
        ['icon' => 'user-group', 'title' => 'Funcionários', 'text' => 'Sabem a escala com antecedência, recebem aviso quando ela muda e pedem troca de folga pelo celular.'],
        ['icon' => 'calculator', 'title' => 'Contadores', 'text' => 'Mandem a calculadora para os clientes que estão perguntando sobre a 5x2. Em breve, um painel com todos eles.'],
    ];

    $facts = [
        ['value' => '2', 'label' => 'folgas remuneradas por semana para cada funcionário'],
        ['value' => '42h', 'label' => 'de jornada semanal na vigência, contra 44h antes'],
        ['value' => '40h', 'label' => 'de jornada semanal na etapa final da transição'],
        ['value' => 'R$ 0', 'label' => 'de redução no salário por causa da jornada menor'],
    ];
@endphp

<x-layouts::public :title="$title" :description="$description" :canonical="$canonical" :og-image="$ogImage" :json-ld="$jsonLd">
    {{-- Abertura --}}
    <section class="mx-auto max-w-6xl px-4 pb-8 pt-10 sm:px-6 sm:pt-14">
        <p class="rh-rise inline-flex items-center gap-2 rounded-full border border-forest-200 bg-forest-50 px-3 py-1 text-sm font-medium text-forest-800">
            <span class="size-1.5 rounded-full bg-cta" aria-hidden="true"></span>
            A escala 5x2 começa em dezembro de 2026
        </p>
        <h1 class="rh-rise mt-5 max-w-3xl font-display text-4xl font-extrabold leading-[1.05] tracking-tight text-forest-900 sm:text-5xl" style="animation-delay: 60ms">
            Quantos funcionários você precisa na escala 5x2?
        </h1>
        <p class="rh-rise mt-4 max-w-2xl text-lg text-ink-muted" style="animation-delay: 120ms">
            Responda 4 perguntas e veja na hora quantas pessoas faltam e quanto custa resolver.
            Depois, o RH na Mão monta a escala pronta para você.
        </p>
        <ul class="rh-rise mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-ink" style="animation-delay: 180ms">
            @foreach (['Grátis e sem cadastro', 'Resultado na hora', 'Feito para pequenos negócios'] as $promise)
                <li class="flex items-center gap-1.5">
                    <flux:icon.check-circle variant="mini" class="text-success" />
                    {{ $promise }}
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Calculadora (único trecho interativo) --}}
    <section id="diagnostico" class="scroll-mt-24" aria-label="Calculadora da escala 5x2">
        <livewire:diagnostic.calculator />
    </section>

    {{-- O que muda: resposta direta, fácil de citar por buscadores e assistentes de IA --}}
    <section class="{{ $section }} mt-24" aria-labelledby="o-que-muda">
        <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
            <div class="rh-reveal">
                <p class="{{ $eyebrow }}">Emenda Constitucional 141/2026</p>
                <h2 id="o-que-muda" class="{{ $h2 }}">O que muda com a escala 5x2</h2>
                <p class="{{ $lead }}">
                    A escala 5x2 é a organização em que cada funcionário trabalha <strong class="text-ink">5 dias</strong> e tem
                    <strong class="text-ink">2 folgas remuneradas</strong> por semana. A Emenda Constitucional 141/2026 encerra a escala 6x1
                    e reduz a jornada semanal de 44 para 42 horas, e depois para 40 horas, sem redução de salário.
                </p>
                <p class="mt-4 text-ink-muted">
                    Para quem abre 6 ou 7 dias por semana, isso muda a conta: as mesmas horas de atendimento passam a ser cobertas
                    por pessoas que trabalham menos dias. Convenção ou acordo coletivo pode prever regime diferente.
                </p>
            </div>
            <dl class="grid grid-cols-2 gap-3">
                @foreach ($facts as $fact)
                    <div class="rh-reveal rounded-2xl border border-line bg-surface p-5">
                        <dt class="sr-only">{{ $fact['label'] }}</dt>
                        <dd>
                            <span class="block font-display text-4xl font-extrabold text-forest-700">{{ $fact['value'] }}</span>
                            <span class="mt-1 block text-sm text-ink-muted">{{ $fact['label'] }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Como calcular: método e exemplo resolvido --}}
    <section class="{{ $section }} mt-24" aria-labelledby="como-calcular">
        <div class="rh-reveal max-w-3xl">
            <p class="{{ $eyebrow }}">Passo a passo</p>
            <h2 id="como-calcular" class="{{ $h2 }}">Como calcular quantos funcionários a 5x2 exige</h2>
        </div>
        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <ol class="rh-reveal space-y-4">
                @foreach ([
                    'Para cada dia aberto, some as horas de cobertura: pessoas trabalhando ao mesmo tempo × horas abertas.',
                    'Divida pela jornada diária (8h24 na etapa de 42 horas, 8h na de 40 horas) e arredonde para cima. Nunca fique abaixo do número de pessoas do horário mais movimentado.',
                    'Some os dias da semana e divida por 5, porque cada pessoa trabalha 5 dias. Arredonde para cima.',
                ] as $i => $stepText)
                    <li class="flex gap-4">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-forest-700 text-sm font-semibold text-white">{{ $i + 1 }}</span>
                        <p class="pt-1 text-ink">{{ $stepText }}</p>
                    </li>
                @endforeach
            </ol>
            <figure class="rh-reveal rounded-2xl border border-dashed border-forest-200 bg-forest-50 p-6">
                <figcaption class="font-semibold text-forest-900">Exemplo: padaria de bairro</figcaption>
                <p class="mt-1 text-sm text-ink-muted">Aberta de segunda a sábado, das 8h às 18h, com 3 pessoas ao mesmo tempo, na etapa de 42 horas.</p>
                <dl class="mt-4 space-y-2 text-sm tabular-nums">
                    <div class="flex justify-between gap-4 border-b border-forest-200/70 pb-2"><dt>Cobertura por dia</dt><dd class="font-semibold">3 × 10 h = 30 h</dd></div>
                    <div class="flex justify-between gap-4 border-b border-forest-200/70 pb-2"><dt>Pessoas por dia</dt><dd class="font-semibold">30 ÷ 8,4 = 3,6 → 4</dd></div>
                    <div class="flex justify-between gap-4 border-b border-forest-200/70 pb-2"><dt>Turnos na semana</dt><dd class="font-semibold">6 × 4 = 24</dd></div>
                    <div class="flex justify-between gap-4"><dt>Funcionários</dt><dd class="font-semibold">24 ÷ 5 = 4,8 → 5</dd></div>
                </dl>
                <p class="mt-4 text-sm text-ink">Com 4 funcionários hoje, falta 1. <a href="#diagnostico" class="font-semibold text-forest-700 underline underline-offset-4 hover:text-forest-900">Faça a conta do seu negócio</a>.</p>
            </figure>
        </div>
    </section>

    {{-- Como funciona o produto --}}
    <section id="como-funciona" class="{{ $section }} mt-24" aria-labelledby="como-funciona-titulo">
        <div class="rh-reveal max-w-3xl">
            <p class="{{ $eyebrow }}">Do diagnóstico à escala pronta</p>
            <h2 id="como-funciona-titulo" class="{{ $h2 }}">Sua escala 5x2 pronta em minutos, não em fins de semana</h2>
            <p class="{{ $lead }}">Sem planilha, sem grupo de WhatsApp e sem refazer tudo quando alguém falta.</p>
        </div>
        <ol class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['Cadastre o horário e a equipe', 'Dias e horários de funcionamento, quantas pessoas cada faixa precisa e quem trabalha com você. Dá para importar de uma planilha.'],
                ['Gere a escala', 'Você vê a grade se montando: duas folgas para cada um, cobertura nos horários de movimento e as regras de jornada conferidas.'],
                ['Publique para a equipe', 'Cada funcionário recebe um link e vê a própria escala no celular. Mudou algo? Eles são avisados.'],
            ] as $i => [$stepTitle, $stepText])
                <li class="rh-reveal relative rounded-2xl border border-line bg-surface p-6">
                    <span class="font-display text-5xl font-extrabold text-forest-100" aria-hidden="true">{{ $i + 1 }}</span>
                    <h3 class="mt-2 font-display text-xl font-bold text-ink"><span class="sr-only">Passo {{ $i + 1 }}: </span>{{ $stepTitle }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $stepText }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Recursos --}}
    <section id="recursos" class="{{ $section }} mt-24" aria-labelledby="recursos-titulo">
        <div class="rh-reveal max-w-3xl">
            <p class="{{ $eyebrow }}">Recursos</p>
            <h2 id="recursos-titulo" class="{{ $h2 }}">Tudo o que a escala do dia a dia pede</h2>
        </div>
        <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($features as $feature)
                <li class="rh-reveal group rounded-2xl border border-line bg-surface p-6 transition-colors hover:border-forest-200">
                    <span class="grid size-11 place-items-center rounded-xl bg-forest-50 text-forest-700 transition-colors group-hover:bg-forest-100">
                        <flux:icon :icon="$feature['icon']" variant="outline" class="size-6" />
                    </span>
                    <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $feature['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Comparação --}}
    <section class="{{ $section }} mt-24" aria-labelledby="comparacao">
        <div class="rh-reveal max-w-3xl">
            <p class="{{ $eyebrow }}">Antes e depois</p>
            <h2 id="comparacao" class="{{ $h2 }}">Planilha e WhatsApp ou RH na Mão</h2>
        </div>
        {{-- Celular: cartões empilhados, para a coluna do RH na Mão não ficar escondida numa rolagem lateral. --}}
        <ul class="mt-8 space-y-3 sm:hidden">
            @foreach ($comparison as [$task, $before, $after])
                <li class="rounded-2xl border border-line bg-surface p-4">
                    <p class="font-semibold text-ink">{{ $task }}</p>
                    <p class="mt-2 flex items-start gap-2 text-sm text-ink-muted"><flux:icon.x-mark variant="micro" class="mt-0.5 shrink-0 text-danger" /><span><span class="sr-only">Planilha e WhatsApp: </span>{{ $before }}</span></p>
                    <p class="mt-1 flex items-start gap-2 text-sm font-medium text-ink"><flux:icon.check variant="micro" class="mt-0.5 shrink-0 text-success" /><span><span class="sr-only">RH na Mão: </span>{{ $after }}</span></p>
                </li>
            @endforeach
        </ul>
        <div class="rh-reveal mt-8 hidden overflow-hidden rounded-2xl border border-line bg-surface sm:block">
            <table class="w-full text-left">
                <thead class="border-b border-line text-sm">
                    <tr>
                        <th scope="col" class="px-5 py-4 font-semibold text-ink-muted"><span class="sr-only">Tarefa</span></th>
                        <th scope="col" class="px-5 py-4 font-semibold text-ink-muted">Planilha e WhatsApp</th>
                        <th scope="col" class="bg-forest-50 px-5 py-4 font-semibold text-forest-800">RH na Mão</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($comparison as [$task, $before, $after])
                        <tr>
                            <th scope="row" class="px-5 py-4 font-semibold text-ink">{{ $task }}</th>
                            <td class="px-5 py-4 text-ink-muted">
                                <span class="flex items-start gap-2"><flux:icon.x-mark variant="micro" class="mt-1 shrink-0 text-danger" />{{ $before }}</span>
                            </td>
                            <td class="bg-forest-50/60 px-5 py-4 text-ink">
                                <span class="flex items-start gap-2"><flux:icon.check variant="micro" class="mt-1 shrink-0 text-success" />{{ $after }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Para quem --}}
    <section class="{{ $section }} mt-24" aria-labelledby="para-quem">
        <div class="rh-reveal max-w-3xl">
            <p class="{{ $eyebrow }}">Para quem</p>
            <h2 id="para-quem" class="{{ $h2 }}">Feito para o pequeno negócio e para quem trabalha nele</h2>
        </div>
        <ul class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ($audiences as $audience)
                <li class="rh-reveal rounded-2xl border border-line bg-surface p-6">
                    <flux:icon :icon="$audience['icon']" variant="outline" class="size-7 text-forest-700" />
                    <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $audience['title'] }}</h3>
                    <p class="mt-2 text-ink-muted">{{ $audience['text'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- No roteiro --}}
    <section class="{{ $section }} mt-24" aria-labelledby="em-breve">
        <div class="rh-reveal rounded-3xl border border-line bg-surface p-6 sm:p-10">
            <p class="{{ $eyebrow }}">No roteiro</p>
            <h2 id="em-breve" class="mt-2 font-display text-2xl font-extrabold text-forest-900">O que vem depois</h2>
            <ul class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach ($comingSoon as $item)
                    <li class="flex gap-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-paper text-ink-muted">
                            <flux:icon :icon="$item['icon']" variant="outline" class="size-5" />
                        </span>
                        <div>
                            <h3 class="flex flex-wrap items-center gap-2 font-semibold text-ink">
                                {{ $item['title'] }}
                                <span class="rounded-full bg-warning-soft px-2 py-0.5 text-xs font-semibold text-warning">Em breve</span>
                            </h3>
                            <p class="mt-1 text-sm text-ink-muted">{{ $item['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Perguntas frequentes --}}
    <section id="perguntas" class="mx-auto mt-24 max-w-3xl scroll-mt-24 px-4 sm:px-6" aria-labelledby="faq-titulo">
        <p class="{{ $eyebrow }}">Perguntas frequentes</p>
        <h2 id="faq-titulo" class="{{ $h2 }}">Dúvidas sobre a escala 5x2</h2>
        <div class="mt-8 divide-y divide-line rounded-2xl border border-line bg-surface">
            @foreach ($faq as $item)
                <details class="group p-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-forest-700">
                        <h3>{{ $item['q'] }}</h3>
                        <flux:icon.chevron-down variant="micro" class="shrink-0 text-ink-muted transition-transform group-open:rotate-180 motion-reduce:transition-none" />
                    </summary>
                    <p class="mt-3 text-ink-muted">{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-4 text-sm text-ink-muted">
            Conteúdo revisado em <time datetime="{{ $reviewedAt }}">{{ $reviewed->isoFormat('D [de] MMMM [de] YYYY') }}</time>.
        </p>
    </section>

    {{-- Chamada final --}}
    <section class="{{ $section }} mt-24 mb-24" aria-labelledby="chamada-final">
        <div class="rh-reveal relative overflow-hidden rounded-3xl bg-forest-900 px-6 py-12 text-center sm:px-12 sm:py-16">
            <div class="pointer-events-none absolute inset-x-0 top-0 flex justify-center gap-2 opacity-20" aria-hidden="true">
                @foreach (range(0, 6) as $i)
                    <span class="h-10 w-3 rounded-b-full {{ $i >= 5 ? 'bg-cta' : 'bg-forest-200' }}"></span>
                @endforeach
            </div>
            <h2 id="chamada-final" class="mx-auto max-w-2xl font-display text-3xl font-extrabold leading-tight text-white sm:text-4xl">
                Chegue à 5x2 com a escala pronta, não com a planilha aberta
            </h2>
            <p class="mx-auto mt-4 max-w-xl text-forest-100">Crie sua conta grátis, cadastre o horário e a equipe e gere a primeira escala hoje.</p>
            <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ route('register') }}" class="{{ $ctaPrimary }}">
                    Criar conta grátis <flux:icon.arrow-right variant="micro" />
                </a>
                <a href="#diagnostico" class="rounded-xl px-5 py-3.5 font-semibold text-white hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Refazer o diagnóstico
                </a>
            </div>
        </div>
    </section>
</x-layouts::public>
