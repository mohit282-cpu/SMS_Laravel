@extends('layouts.master')
@section('page_title', __('Publish Notice'))
@section('content')

    <div class="sms-page-header mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
            <div>
                <h1 class="h4 font-weight-bold mb-1">{{ __('Publish New Notice') }}</h1>
                <p class="text-muted mb-0">{{ __('Create an institutional announcement for students, parents, or staff.') }}</p>
            </div>
            <a href="{{ route('notices.index') }}" class="btn btn-light btn-sm">
                <i class="icon-arrow-left7 mr-1"></i> {{ __('Back to Noticeboard') }}
            </a>
        </div>
    </div>

    <div class="sms-card">
        <div class="card-body">
            <form method="post" action="{{ route('notices.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-8 form-group">
                        <label class="font-weight-semibold">{{ __('Title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" value="{{ old('title') }}" class="form-control" required maxlength="255">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="font-weight-semibold">{{ __('Target Audience') }}</label>
                        <select name="role_visibility" class="form-control">
                            <option value="all" {{ old('role_visibility') === 'all' ? 'selected' : '' }}>{{ __('All Users') }}</option>
                            <option value="student" {{ old('role_visibility') === 'student' ? 'selected' : '' }}>{{ __('Students') }}</option>
                            <option value="parent" {{ old('role_visibility') === 'parent' ? 'selected' : '' }}>{{ __('Parents') }}</option>
                            <option value="teacher" {{ old('role_visibility') === 'teacher' ? 'selected' : '' }}>{{ __('Teachers') }}</option>
                            <option value="accountant" {{ old('role_visibility') === 'accountant' ? 'selected' : '' }}>{{ __('Accountants') }}</option>
                            <option value="librarian" {{ old('role_visibility') === 'librarian' ? 'selected' : '' }}>{{ __('Librarians') }}</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-semibold">{{ __('Class (Optional)') }}</label>
                        <select name="my_class_id" class="form-control select-search">
                            <option value="">{{ __('All Classes') }}</option>
                            @foreach($my_classes as $c)
                                <option value="{{ $c->id }}" {{ old('my_class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="font-weight-semibold">{{ __('Notice Date (BS)') }}</label>
                        <input type="text" name="notice_date_bs" value="{{ old('notice_date_bs') }}" class="form-control" placeholder="YYYY-MM-DD">
                    </div>
                    <div class="col-md-12 form-group">
                        <label class="font-weight-semibold">{{ __('Content') }} <span class="text-danger">*</span></label>
                        <textarea name="content" rows="5" class="form-control" required>{{ old('content') }}</textarea>
                    </div>
                    <div class="col-md-12 form-group">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="notice_is_published" name="is_published" value="1" {{ old('is_published', true) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-semibold" for="notice_is_published">{{ __('Publish immediately') }}</label>
                        </div>
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary">{{ __('Save Notice') }} <i class="icon-paperplane ml-2"></i></button>
                </div>
            </form>
        </div>
    </div>

@endsection
