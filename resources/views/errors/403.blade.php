@extends('errors.layout')
@section('code', '403')
@section('title', __('Access Not Allowed'))
@section('message', __('Your current account does not have permission to open this page or perform this action.'))
@if(isset($exception) && $exception->getMessage())
    @section('reason', $exception->getMessage())
@endif
@section('help', __('If you think you should have access, please contact your school administrator or sign in with the right account.'))
