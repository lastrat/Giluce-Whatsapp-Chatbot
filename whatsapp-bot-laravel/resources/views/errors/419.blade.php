@extends('errors.layout')
@section('code', '419')
@section('icon', 'ph-clock-countdown')
@section('tone', 'tone-yellow')
@section('title', "Page expirée")
@section('message', "Par sécurité, votre formulaire a expiré. Rechargez la page et réessayez.")
@section('actions')<a href="javascript:history.back()" class="btn btn-primary"><i class="ph ph-arrow-counter-clockwise"></i> Revenir et réessayer</a>@endsection
