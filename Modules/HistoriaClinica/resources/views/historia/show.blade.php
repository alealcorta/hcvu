@extends('layouts.app')

@section('title', 'Historia clínica')

@section('content')
    <historia-cronologica
        :mascota='@json($mascota)'
        :entradas='@json($entradas)'
        :url-nueva-consulta='@json($urlNuevaConsulta)'
        :aviso='@json($aviso)'
    ></historia-cronologica>
@endsection
