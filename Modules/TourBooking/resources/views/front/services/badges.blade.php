@php
    $__sbList = gscardBadges($service);
    if (!empty($prepend)) {
        $__sbList = array_values(array_unique(array_merge([$prepend], $__sbList)));
    }
    $__sbList = array_slice($__sbList, 0, (int) ($limit ?? 4));
@endphp
@if (count($__sbList))
    <div class="gs-sbadges {{ $class ?? '' }}">
        @foreach ($__sbList as $__sb)
            <span class="gs-sbadge">{{ $__sb }}</span>
        @endforeach
    </div>
@endif
