@props([
    'items' => [],
])

@foreach ($items as $item)
    @if (($item['children'] ?? []) !== [])
        <details class="ui-nav-group" @if ($item['active']) open @endif>
            <summary class="ui-nav-group__summary">
                @if (filled($item['href']))
                    <a
                        href="{{ $item['href'] }}"
                        class="ui-nav-group__title {{ $item['active'] ? 'is-active' : '' }}"
                        @click.stop
                    >{{ $item['label'] }}</a>
                @else
                    <span class="ui-nav-group__title {{ $item['active'] ? 'is-active' : '' }}">{{ $item['label'] }}</span>
                @endif
                <span class="ui-nav-group__chevron" aria-hidden="true">‹</span>
            </summary>
            <div class="ui-nav-group__children">
                @foreach ($item['children'] as $child)
                    @if (filled($child['href']))
                        <x-nav-link :href="$child['href']" :active="$child['active']">
                            {{ $child['label'] }}
                        </x-nav-link>
                    @endif
                @endforeach
            </div>
        </details>
    @elseif (filled($item['href']))
        <x-nav-link :href="$item['href']" :active="$item['active']">
            {{ $item['label'] }}
        </x-nav-link>
    @endif
@endforeach
