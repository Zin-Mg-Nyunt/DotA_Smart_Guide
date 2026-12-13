{{-- Plain text: nothing is HTML-escaped, so the signed URL stays intact. --}}
{!! __('mail.verify.heading') !!}

{!! __('mail.verify.intro', ['app' => config('app.name')]) !!}

{!! $url !!}

{!! __('mail.verify.expire', ['count' => $expiresInMinutes]) !!}

{!! __('mail.verify.ignore') !!}
