@extends('layouts.app')

@section('title', 'Provincias')

@section('content')
    <abm-provincias
        url="{{ route('administracion.provincias.index') }}"
        :provincias='@json($provincias)'
    ></abm-provincias>
@endsection
