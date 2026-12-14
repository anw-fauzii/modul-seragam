@props(['name'])

@error($name)
    <div class="text-danger mt-1" style="font-style: italic; font-size: 0.75rem;">
        {{ strtolower($message) }}
    </div>
@enderror

