@props(['type' => 'car'])
<svg viewBox="0 0 240 100" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round" stroke-linecap="round" {{ $attributes }}>
@if ($type === 'motorcycle')
  {{-- sport / standard motorcycle --}}
  <circle cx="55" cy="68" r="21"/><circle cx="55" cy="68" r="6"/>
  <circle cx="185" cy="68" r="21"/><circle cx="185" cy="68" r="6"/>
  <path d="M55 68 L108 60"/>
  <path d="M60 43 Q66 36 80 36 L120 33"/>
  <path d="M118 33 Q128 21 150 24 L160 33 L122 39 Z"/>
  <path d="M108 42 L140 42 L146 59 L110 62 Z" opacity=".7"/>
  <path d="M110 62 Q88 72 68 61" opacity=".7"/>
  <path d="M159 26 L185 68"/>
  <path d="M152 20 L165 16 L173 19"/>
  <circle cx="167" cy="33" r="4"/>
  <path d="M34 53 Q42 41 58 42"/>
  <path d="M168 51 Q181 42 199 50"/>
  <path d="M8 92 L232 92" stroke-dasharray="10 8" opacity=".5"/>
@elseif ($type === 'scooter')
  {{-- step-through scooter --}}
  <circle cx="62" cy="74" r="15"/><circle cx="62" cy="74" r="5"/>
  <circle cx="182" cy="74" r="15"/><circle cx="182" cy="74" r="5"/>
  <path d="M42 66 Q40 44 66 40 L120 36 Q130 48 128 62 L98 62"/>
  <path d="M64 34 L118 30" stroke-width="5"/>
  <path d="M98 62 L148 62"/>
  <path d="M148 62 Q142 40 158 22"/>
  <path d="M158 22 L166 12"/><path d="M156 12 L178 9"/>
  <circle cx="163" cy="25" r="3.5"/>
  <path d="M164 28 L182 74"/>
  <path d="M167 64 Q182 52 197 63"/>
  <path d="M77 74 L98 64" opacity=".6"/>
  <path d="M8 92 L232 92" stroke-dasharray="10 8" opacity=".5"/>
@else
  {{-- car --}}
  <path d="M14 70 L14 58 Q16 50 30 47 L66 42 Q84 24 110 20 L150 20 Q170 21 188 40 L214 46 Q226 49 227 60 L227 70"/>
  <path d="M74 42 L94 26 Q100 23 110 23 L128 23 L128 42 Z" opacity=".6"/>
  <path d="M136 23 L152 23 Q166 24 178 40 L136 42 Z" opacity=".6"/>
  <circle cx="60" cy="72" r="15"/><circle cx="60" cy="72" r="6"/>
  <circle cx="184" cy="72" r="15"/><circle cx="184" cy="72" r="6"/>
  <path d="M75 72 L169 72"/><path d="M14 70 L45 70"/><path d="M199 70 L227 70"/>
  <path d="M8 88 L232 88" stroke-dasharray="10 8" opacity=".5"/>
@endif
</svg>
