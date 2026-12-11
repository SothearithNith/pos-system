@extends('errors.standalone', ['title' => __('Access denied')])

@section('content')
    <x-errors.card code="403" tone="rose" :title="__('Access denied')" :message="__('You do not have permission to open this page. Ask an administrator if you think this is a mistake.')" />
@endsection
