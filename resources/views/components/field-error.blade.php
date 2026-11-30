@props(['bag', 'field'])

@if ($errors->{$bag}->has($field))
    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $errors->{$bag}->first($field) }}</p>
@endif
