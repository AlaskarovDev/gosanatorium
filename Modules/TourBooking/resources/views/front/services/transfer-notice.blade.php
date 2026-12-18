{{-- Free transfer note on the sanatorium page (services.free_transfer + services.transfer_info, editable in admin) --}}
@php
    $gsTransferText = trim((string) ($service->transfer_info ?? ''));
@endphp
@if (! empty($service->free_transfer) && $gsTransferText !== '')
    <div class="gs-transfer-notice" role="note" id="section-transfer">
        <span class="gs-transfer-notice__icon" aria-hidden="true">🚐</span>
        <span><strong>Трансфер:</strong> {{ $gsTransferText }}</span>
    </div>
@endif
