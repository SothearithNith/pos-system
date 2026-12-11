@extends('errors.standalone', ['title' => __('Page not found')])

@section('content')
    <x-errors.card code="404" tone="indigo" :title="__('Page not found')" :message="__('The page you are looking for does not exist or has been moved.')" />
@endsection
