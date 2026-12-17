@component('mail::layout')
{{-- Header --}}
@slot('header')
@component('mail::header', ['url' => config('app.url')])
@if (($amsSettings->show_images_in_email=='1' ) && ($amsSettings::setupCompleted()))

@if ($amsSettings->brand == '3')
@if ($amsSettings->logo!='')
<img class="navbar-brand-img logo" src="{{ Storage::disk('public')->url($amsSettings->logo) }}" alt="">
@endif
{{ $amsSettings->site_name }}

@elseif ($amsSettings->brand == '2')
@if ($amsSettings->logo!='')
<img class="navbar-brand-img logo" src="{{ Storage::disk('public')->url($amsSettings->logo) }}" alt="">
@endif
@else
{{ $amsSettings->site_name }}
@endif
@else
{{ $amsSettings->site_name ?? config('app.name') }}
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
