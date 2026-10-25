{{--
    Kopfzeile eines Support-Eintrags.

    Bewusst als eigenes Teilstück: Für Benutzer mit Schreibrecht steckt es im
    <summary> eines aufklappbaren Eintrags, für alle anderen wird es unverändert
    ohne Aufklappmechanik ausgegeben. So gibt es die Darstellung nur einmal.

    Erwartet: $event
--}}
<div class="support-entry">
    <div class="support-entry-meta">
        <span class="nowrap">{{ $event->occurred_on->format('d.m.Y') }}</span>
        <span class="badge badge-gray">{{ $event->typeLabel() }}</span>
        <span class="spacer"></span>
        <span class="muted nowrap">{{ $event->creator?->name ?? '—' }}</span>
    </div>

    @if ($event->title)
        <div class="support-entry-title">{{ $event->title }}</div>
    @endif

    @if ($event->description)
        <div class="muted" style="white-space:pre-line">{{ $event->description }}</div>
    @endif
</div>
