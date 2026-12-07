@extends('layouts.guest')

@section('title', 'Ingresar')

@section('content')
    <formulario-login
        action="{{ route('login') }}"
        csrf="{{ csrf_token() }}"
        url-registro="{{ Route::has('register') ? route('register') : '' }}"
        email-anterior="{{ old('email') }}"
        estado="{{ session('status') }}"
        :errores='@json($errors->getMessages())'
    ></formulario-login>
@endsection
