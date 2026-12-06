@extends('errors.layout')
@section('code', '403')
@section('icon', 'ph-lock')
@section('tone', 'tone-red')
@section('title', 'Accès refusé')
@section('message')
    {{ $exception->getMessage() ?: "Vous n'avez pas accès à cette page." }}
@endsection
@section('actions')
    @auth <a href="{{ route('dashboard') }}" class="btn btn-primary"><i class="ph ph-squares-four"></i> Mon espace</a> @endauth
@endsection
