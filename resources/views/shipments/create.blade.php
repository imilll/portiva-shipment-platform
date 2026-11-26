@extends('layouts.app')

@section('title', 'Create Shipment')
@section('page-title', 'Create New Shipment')
@section('page-subtitle', 'Register freight booking, cargo manifest, and initial origin milestone')

@section('content')
<form action="{{ route('shipments.store') }}" method="POST">
    @csrf
    @include('shipments._form')
</form>
@endsection
