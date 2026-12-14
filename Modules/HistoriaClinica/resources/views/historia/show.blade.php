@extends('layouts.app')

@section('title', 'Historia clínica')

@section('content')
    <historia-cronologica
        :mascota='@json($mascota)'
        :entradas='@json($entradas)'
        :url-nueva-consulta='@json($urlNuevaConsulta)'
        :lugares='@json($lugares)'
        :aviso='@json($aviso)'
    ></historia-cronologica>
@endsection
