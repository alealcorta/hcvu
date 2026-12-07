@extends('layouts.guest')

@section('title', 'Crear cuenta')

@section('content')
    <formulario-registro
        action="{{ route('register') }}"
        csrf="{{ csrf_token() }}"
        url-login="{{ route('login') }}"
        nombre-anterior="{{ old('name') }}"
        email-anterior="{{ old('email') }}"
        :errores='@json($errors->getMessages())'
    ></formulario-registro>
@endsection
