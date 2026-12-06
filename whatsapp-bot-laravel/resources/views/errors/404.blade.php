@extends('errors.layout')
@section('code', '404')
@section('icon', 'ph-compass')
@section('tone', 'tone-blue')
@section('title', "Page introuvable")
@section('message', "Cette page n'existe pas ou a été déplacée.")
@section('actions')<a href="javascript:history.back()" class="btn btn-primary"><i class="ph ph-arrow-left"></i> Retour</a>@endsection
