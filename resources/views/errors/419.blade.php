@extends('errors.standalone', ['title' => __('Session expired')])

@section('content')
    <x-errors.card code="419" tone="sky" retry :title="__('Session expired')" :message="__('Your session has expired. Refresh the page and try again.')" />
@endsection
