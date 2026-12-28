{{-- One Google tag e-commerce event, only when the tag is set and the event is switched on. $once keys a session guard (purchase). --}}
@if (setting('ga_id') && setting('ga_event_'.$event, '1') === '1')
    @push('scripts')
        <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            if (!window.gtag) return;
            @isset($once)
            try { if (sessionStorage.getItem(@json('ga_'.$once))) return; sessionStorage.setItem(@json('ga_'.$once), '1'); } catch (e) {}
            @endisset
            window.gtag('event', @json($event), @json($params));
        })();
        </script>
    @endpush
@endif
