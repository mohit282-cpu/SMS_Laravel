@extends('errors.layout')
@section('code', '503')
@section('title', __('Service Temporarily Unavailable'))
@section('message', __('The school portal cannot process requests right now, but it will be back shortly.'))
@php
    $unavailableReason = $reason ?? (isset($exception) && $exception->getMessage() ? $exception->getMessage() : '');
    if (empty($unavailableReason)) {
        $unavailableReason = __('Scheduled system maintenance, an active software update, or temporary server/database overload.');
    }
@endphp
@section('reason', $unavailableReason)
@section('help', __('Please wait a few moments and click Try Again. If this continues for several minutes, contact your school administrator or IT support.'))
