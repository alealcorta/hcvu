@extends('layouts.app')

@section('title', 'Nueva consulta')

@section('content')
    <alta-consulta
        url="{{ route('historiaclinica.consultas.store', $mascota['id']) }}"
        historia-url="{{ route('historiaclinica.historia', $mascota['id']) }}"
        :mascota='@json($mascota)'
        :clinicas='@json($clinicas)'
    ></alta-consulta>
@endsection
