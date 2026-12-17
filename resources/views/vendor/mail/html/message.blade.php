@component('mail::layout')
{{-- Header --}}
@slot('header')

{{-- Check that the $amsSettings variable is set, images are set to be shown, and setup is complete --}}
<style>

    th, td {
        vertical-align: top;
    }
    hr {
        display: block;
        height: 1px;
        border: 0;
        border-top: 1px solid #edeff2;
        margin: 1em 0;
        padding: 0;
    }
</style>

@if (isset($amsSettings) && ($amsSettings::setupCompleted()))

    @if ($amsSettings->show_url_in_emails=='1' )
        @component('mail::header', ['url' => config('app.url')])
    @else
        @component('mail::header', ['url' => ''])
    @endif

    {{-- Show images in email!  --}}
    @if (($amsSettings->show_images_in_email=='1') && ($amsSettings->email_logo!='') && ($amsSettings->brand != '1'))

        {{-- $amsSettings->brand = 1 = Text  --}}
        {{-- $amsSettings->brand = 2 = Logo  --}}
        {{-- $amsSettings->brand = 3 = Logo + Text  --}}
        @if ($amsSettings->brand == '3')

            <img style="max-height: 100px; vertical-align:middle;" src="{{ \Storage::disk('public')->url(e($amsSettings->email_logo)) }}" alt="">
            <br><br>
            {{ $amsSettings->site_name }}
            <br><br>

        {{-- else if branding type is just logo --}}
        @elseif ($amsSettings->brand == '2')
           <img style="max-height: 100px; vertical-align:middle;" src="{{ \Storage::disk('public')->url(e($amsSettings->email_logo)) }}" alt="">
        @endif

    @else
        {{ $amsSettings->site_name ?? config('app.name') }}
    @endif

@endif
@endcomponent
@endslot

{{-- Body --}}
{{ $slot }}

{{-- Subcopy --}}
@isset($subcopy)
@slot('subcopy')
@component('mail::subcopy')
{{ $subcopy }}
@endcomponent
@endslot
@endisset

{{-- Footer --}}
@slot('footer')
@component('mail::footer')
@if($amsSettings::setupCompleted())
© {{ date('Y') }} {{ $amsSettings->site_name }}. {{ trans('mail.rights_reserved') }}
@else
© {{ date('Y') }} {{ config('app.name') }}. {{ trans('mail.rights_reserved') }}
@endif

@if ($amsSettings->privacy_policy_link!='')
<a href="{{ $amsSettings->privacy_policy_link }}">{{ trans('admin/settings/general.privacy_policy') }}</a>
@endif

@endcomponent
@endslot
@endcomponent
