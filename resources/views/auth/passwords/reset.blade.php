@extends('layouts.app')

@section('content')
<div class="container">
     <div class="reset_password_box">
        <div class="reset_password_header">{{ __('Reset Password') }}</div>

        <div class="reset_password_form">
            <form id="resetPasswordForm">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <input type="email" name="email" class="form-control" placeholder="Email" required>

            <input type="password" name="password" class="form-control" placeholder="New Password" required>

            <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm Password" required>

            <button type="submit" class="tf-btn btn-out-line-dark2">Reset Password</button>

            <div id="response"></div>
        </form>

        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$('#resetPasswordForm').on('submit', function(e){
    e.preventDefault();

    $.post("{{ route('password.update') }}", $(this).serialize(), function(res){
        $('#response').html('<div style="color:green">'+res.message+'</div>');
    }).fail(function(xhr){
        $('#response').html('<div style="color:red">'+xhr.responseJSON.message+'</div>');
    });
});
</script>
@endsection
