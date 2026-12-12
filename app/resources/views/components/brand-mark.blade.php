{{-- Marca: uma grade de escala (7 colunas) com duas folgas destacadas — a 5x2. --}}
<svg {{ $attributes }} viewBox="0 0 32 32" fill="none" aria-hidden="true">
    <rect width="32" height="32" rx="8" fill="#0f5c4d" />
    @foreach (range(0, 6) as $i)
        <rect x="{{ 4 + $i * 3.6 }}" y="9" width="2.4" height="14" rx="1.2" fill="{{ $i >= 5 ? '#f2a541' : '#d9eee5' }}" />
    @endforeach
</svg>
