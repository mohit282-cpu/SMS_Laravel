@extends('errors.layout')
@section('code', '422')
@section('title', __('Please Check Your Details'))
@section('message', __('Some of the information submitted could not be saved because required fields were missing or invalid.'))
@if(isset($exception) && $exception->getMessage())
    @section('reason', $exception->getMessage())
@endif
@section('help', __('Go back to the form, review any highlighted fields, and try submitting again.'))
