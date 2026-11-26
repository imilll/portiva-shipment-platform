@extends('layouts.app')

@section('title', 'Edit ' . $shipment->shipment_number)
@section('page-title', 'Edit Shipment ' . $shipment->shipment_number)
@section('page-subtitle', 'Update freight details, cargo manifest, or revised ETA')

@section('content')
<form action="{{ route('shipments.update', $shipment) }}" method="POST">
    @csrf
    @method('PUT')
    @include('shipments._form', ['shipment' => $shipment])
</form>
@endsection
