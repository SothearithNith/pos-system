@extends('errors.standalone', ['title' => __('Be right back')])

@section('content')
    <x-errors.card code="503" tone="sky" retry :title="__('Be right back')" :message="__('We are doing some maintenance. Please check back shortly.')" />
@endsection
