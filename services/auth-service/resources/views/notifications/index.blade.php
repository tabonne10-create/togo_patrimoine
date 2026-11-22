@extends('layouts.app')

@section('titre', 'Notifications')
@section('fil-ariane', 'Notifications')
@section('titre-page', 'Notifications')
@section('sous-titre', 'Alertes et événements de la plateforme')

@section('content')

@php($nonLues = $notifications->whereNull('read_at')->count())

<div class="actions" style="margin-top:0;margin-bottom:1rem">
    @if($nonLues > 0)
    <form method="POST" action="/notifications/tout-lu">
        @csrf
        <button type="submit" class="btn secondaire">Tout marquer lu ({{ $nonLues }})</button>
    </form>
    @endif
</div>

<div class="carte" style="padding:0; overflow-x:auto;">
    @if($notifications->isEmpty())
        <p class="vide" style="padding:2rem; text-align:center;">Aucune notification pour le moment.</p>
    @else
    <table class="liste">
        <thead>
            <tr>
                <th style="width:2.5rem"></th>
                <th>Notification</th>
                <th style="width:11rem">Date</th>
                <th style="width:8rem"></th>
            </tr>
        </thead>
        <tbody>
            @foreach($notifications as $n)
                <tr style="{{ $n->read_at ? 'opacity:.65' : '' }}">
                    <td>@if(!$n->read_at)<span class="badge perm">Nouvelle</span>@endif</td>
                    <td>
                        <div style="font-weight:{{ $n->read_at ? '400' : '600' }}">{{ $n->title }}</div>
                        @if($n->body)
                            <div style="font-size:.82rem;color:var(--gris)">{{ $n->body }}</div>
                        @endif
                    </td>
                    <td style="white-space:nowrap">{{ $n->created_at->format('d/m/Y H:i') }}</td>
                    <td>
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                            @if($n->link)
                                <a class="btn secondaire" href="{{ $n->link }}">Voir</a>
                            @endif
                            @if(!$n->read_at)
                            <form method="POST" action="/notifications/{{ $n->id }}/lu">
                                @csrf
                                <button type="submit" class="btn secondaire">Marquer lu</button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="padding:1rem">
        {{ $notifications->links() }}
    </div>
    @endif
</div>

@endsection
