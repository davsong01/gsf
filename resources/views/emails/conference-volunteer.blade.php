<h2>New GSF conference volunteer application</h2>
<ul>
    <li><strong>Application number</strong> {{ $application->id }}</li>
    @foreach($fields as $key => $label)
        @php($value = $application->fieldValue($key))
        <li>
            <strong>{{ $label }}</strong>
            @if($key === 'portfolio' && Str::isUrl($value ?? '', ['http', 'https']))
                <a href="{{ $value }}">{{ $value }}</a>
            @else
                {{ $value ?? '—' }}
            @endif
        </li>
    @endforeach
</ul>
