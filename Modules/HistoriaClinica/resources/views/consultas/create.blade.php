@extends('layouts.app')

{{-- Alta de consulta, o corrección si viene $consulta (la versión que se corrige) --}}
@section('title', $consulta ? 'Corregir consulta' : 'Nueva consulta')

@section('content')
    <alta-consulta
        url="{{ $consulta
            ? route('historiaclinica.consultas.correcciones.store', [$mascota['id'], $consulta['id']])
            : route('historiaclinica.consultas.store', $mascota['id']) }}"
        historia-url="{{ route('historiaclinica.historia', $mascota['id']) }}"
        :mascota='@json($mascota)'
        :clinicas='@json($clinicas)'
        :corrige='@json($consulta)'
    ></alta-consulta>
@endsection
