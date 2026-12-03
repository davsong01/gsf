<h2>{{ $nomination->title }}</h2>
<p>Your campaign registration grants you nomination access.</p>
<p>Your access code: <strong>{{ $code }}</strong></p>
<p><a href="{{ $url }}">Open your nomination form</a></p>
<p>Opens {{ $nomination->opens_at->format('d M Y H:i') }}. Closes {{ $nomination->closes_at->format('d M Y H:i') }}.</p>
<p>You can return with this code or link and change your nominations until closing. Keep these credentials private. Authorized reviewers can see your selections.</p>
