@extends('app.layout')
@section('title','Resto Dashboard')

@section('content')
@include('app.partials.dashboard-content')
@endsection

@push('scripts')
@include('app.partials.dashboard-scripts')
@endpush
