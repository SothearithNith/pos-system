@extends('errors.standalone', ['title' => __('Too many requests')])

@section('content')
    <x-errors.card code="429" tone="amber" retry :title="__('Too many requests')" :message="__('You are doing that too often. Please wait a moment and try again.')" />
@endsection
