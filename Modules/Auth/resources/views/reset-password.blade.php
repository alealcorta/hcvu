@extends('layouts.guest')

@section('title', 'Nueva contraseña')

@section('content')
    <formulario-restablecer-password
        action="{{ route('password.update') }}"
        csrf="{{ csrf_token() }}"
        token="{{ $request->route('token') }}"
        email-anterior="{{ old('email', $request->email) }}"
        url-login="{{ route('login') }}"
        :errores='@json($errors->getMessages())'
    ></formulario-restablecer-password>
@endsection
