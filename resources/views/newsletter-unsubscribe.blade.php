@extends('layouts.site')

@section('content')
<main id="main">
  <section class="contact">
    <div class="container">
      <form class="quote-form newsletter-unsubscribe" action="{{ route('newsletter.unsubscribe.store') }}" method="post">
        @csrf
        <h1>Unsubscribe from our newsletter</h1>
        <p>Enter the email address that receives our newsletter. We will remove it from the list straight away.</p>
        <div><label for="unsubscribe_email">Email address</label><input id="unsubscribe_email" name="email_address" type="email" autocomplete="email" required maxlength="254"></div>
        <button type="submit" class="ris-button">Unsubscribe</button>
        <p>This does not affect quotes or orders. Need help? Write to <a href="mailto:info@royalindianstones.com">info@royalindianstones.com</a>.</p>
      </form>
    </div>
  </section>
</main>
@endsection
