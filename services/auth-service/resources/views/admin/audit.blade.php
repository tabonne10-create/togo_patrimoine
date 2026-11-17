@extends('layouts.app')

@section('titre', 'Journal d\'audit')
@section('fil-ariane', 'Administration / Audit')
@section('titre-page', 'Journal d\'audit')
@section('sous-titre', 'Traçabilité des actions sensibles — lecture seule.')

@section('content')

<div class="carte" style="padding:0; overflow-x:auto;">
    <table class="liste">
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>Détail</th><th>IP</th></tr></thead>
        <tbody>
            @forelse($logs as $a)
                <tr>
                    <td style="white-space:nowrap">{{ $a->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $a->user?->email ?? '—' }}</td>
                    <td>{{ $a->action }}</td>
                    <td style="font-size:.8rem">{{ $a->entity_type }}{{ $a->entity_id ? ' #'.\Illuminate\Support\Str::limit($a->entity_id, 8) : '' }}</td>
                    <td style="font-size:.78rem;max-width:280px;overflow:hidden;text-overflow:ellipsis">{{ $a->new_values ?? $a->old_values ?? '—' }}</td>
                    <td style="font-size:.78rem">{{ $a->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vide" style="text-align:center;padding:1.5rem">Aucune entrée.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('partials.pagination', ['paginator' => $logs->toArray()])
@endsection
