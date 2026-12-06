{{-- Expects: $sessions (collection of objects from BotApi::sessionsForUser) --}}
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Appareil</th>
                <th>Numéro</th>
                <th>Statut</th>
                <th>Dernière activité</th>
                <th style="text-align: right;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sessions as $session)
                @php([$stateLabel, $stateColor] = \App\Services\BotApi::stateBadge($session->state))
                <tr>
                    <td>
                        <div class="device">
                            <span class="icon-tile {{ $session->state === 'authenticated' ? 'tone-green' : 'tone-ink' }}"><i class="ph ph-device-mobile"></i></span>
                            <div>
                                <b>{{ $session->name }}</b>
                                <small>Ajouté {{ $session->createdAt?->diffForHumans() }}</small>
                            </div>
                        </div>
                    </td>
                    <td>{{ $session->phoneNumber ? '+' . $session->phoneNumber : '—' }}</td>
                    <td><span class="badge badge-{{ $stateColor }}">{{ $stateLabel }}</span></td>
                    <td class="text-muted">{{ $session->lastSeen ? \Carbon\Carbon::parse($session->lastSeen)->diffForHumans() : 'Jamais' }}</td>
                    <td>
                        <div class="actions">
                            @if ($session->state === 'authenticated')
                                <a href="{{ route('sessions.show', $session->id) }}" class="btn btn-outline btn-sm"><i class="ph ph-eye"></i> Détails</a>
                            @else
                                <a href="{{ route('sessions.show', $session->id) }}" class="btn btn-primary btn-sm"><i class="ph ph-qr-code"></i> Connecter</a>
                            @endif
                            <form method="POST" action="{{ route('sessions.destroy', $session->id) }}"
                                  data-confirm="Supprimer « {{ $session->name }} » ? Le bot sera déconnecté de ce numéro.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-icon" title="Supprimer" aria-label="Supprimer"><i class="ph ph-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
