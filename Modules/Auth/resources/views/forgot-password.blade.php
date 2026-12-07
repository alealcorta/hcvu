@extends('layouts.guest')

@section('title', 'Recuperar contraseña')

@section('content')
    <formulario-olvide-password
        action="{{ route('password.email') }}"
        csrf="{{ csrf_token() }}"
        url-login="{{ route('login') }}"
        email-anterior="{{ old('email') }}"
        estado="{{ session('status') }}"
        :errores='@json($errors->getMessages())'
    ></formulario-olvide-password>
@endsection
