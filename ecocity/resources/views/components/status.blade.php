@props(['status'])
<span {{ $attributes->merge(['class' => 'status '.$status->cssClass()]) }}>{{ $status->label() }}</span>
