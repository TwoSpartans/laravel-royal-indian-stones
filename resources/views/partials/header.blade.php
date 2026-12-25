<a class="skip-link" href="#main">Skip to content</a>
<section id="topbar" class="d-flex align-items-center">
  <div class="container d-flex justify-content-center justify-content-md-between">
    <div class="contact-info d-flex align-items-center">
      <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:info@royalindianstones.com">info@royalindianstones.com</a></i>
    </div>
    <div class="social-links d-none d-md-flex align-items-center">
      <a href="https://www.facebook.com/RoyalIndianStones" target="_blank" rel="noopener noreferrer" class="facebook" title="Facebook" aria-label="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
      <a href="https://twitter.com/Indian_Stones" target="_blank" rel="noopener noreferrer" class="twitter" title="Twitter" aria-label="Twitter"><i class="bi bi-twitter" aria-hidden="true"></i></a>
      <a href="https://www.instagram.com/indianstoneexports" target="_blank" rel="noopener noreferrer" class="instagram" title="Instagram" aria-label="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
      <a href="https://www.linkedin.com/company/royal-indian-stones" target="_blank" rel="noopener noreferrer" class="linkedin" title="Linkedin" aria-label="LinkedIn"><i class="bi bi-linkedin" aria-hidden="true"></i></a>
      <a href="https://in.pinterest.com/royalindianstones" target="_blank" rel="noopener noreferrer" class="pinterest" title="Pinterest" aria-label="Pinterest"><i class="bi bi-pinterest" aria-hidden="true"></i></a>
      <a href="https://www.youtube.com/@royalindianstones" target="_blank" rel="noopener noreferrer" class="youtube" title="Youtube" aria-label="YouTube"><i class="bi bi-youtube" aria-hidden="true"></i></a>
    </div>
  </div>
</section>
<header id="header" class="d-flex align-items-center">
  <div class="container d-flex justify-content-between align-items-center">
    <a class="logo" href="{{ url('/') }}">Royal Indian Stones</a>
    <nav id="navbar" class="navbar" aria-label="Main navigation">
      <ul>
        <li><a href="{{ url('/') }}" @class(['active' => ($active ?? '') === 'home']) @if(($active ?? '') === 'home') aria-current="page" @endif>Home</a></li>
        <li><a href="{{ url('/aboutus') }}" @class(['active' => ($active ?? '') === 'about']) @if(($active ?? '') === 'about') aria-current="page" @endif>About Us</a></li>
        <li class="dropdown"><a href="{{ url('/products') }}" @class(['active' => ($active ?? '') === 'products']) @if(($active ?? '') === 'products') aria-current="page" @endif><span>Our Stones</span><i class="bi bi-chevron-down" aria-hidden="true"></i></a>
          <ul>
            <li class="nav-all-stones"><a href="{{ url('/products') }}">All stones</a></li>
            <li><a href="{{ url('/sandstone') }}">Sandstone</a></li>
            <li><a href="{{ url('/limestone') }}">Limestone</a></li>
            <li><a href="{{ url('/marble') }}">Marble</a></li>
            <li><a href="{{ url('/granite') }}">Granite</a></li>
            <li><a href="{{ url('/slate') }}">Slate</a></li>
            <li><a href="{{ url('/quartzite') }}">Quartzite</a></li>
            <li><a href="{{ url('/stone-pebbles') }}">Pebbles</a></li>
            <li><a href="{{ url('/stone-cobbles') }}">Cobbles</a></li>
            <li><a href="{{ url('/stone-chips') }}">Stone chips</a></li>
            <li><a href="{{ url('/stone-basalt') }}">Basalt</a></li>
            <li><a href="{{ url('/stone-soap') }}">Soapstone</a></li>
            <li><a href="{{ url('/stone-travertine') }}">Travertine</a></li>
          </ul>
        </li>
        <li><a href="{{ url('/stone-articles') }}" @class(['active' => ($active ?? '') === 'articles']) @if(($active ?? '') === 'articles') aria-current="page" @endif>Stone Articles</a></li>
        <li><a href="{{ url('/blog') }}" @class(['active' => ($active ?? '') === 'blog']) @if(($active ?? '') === 'blog') aria-current="page" @endif>Blogs</a></li>
        <li><a href="{{ route('contact') }}" @class(['active' => ($active ?? '') === 'contact']) @if(($active ?? '') === 'contact') aria-current="page" @endif>Contact Us</a></li>
      </ul>
      <a class="header-sample-cart" href="{{ route('samples.index') }}" aria-label="{{ ($sampleCartCount ?? 0) > 0 ? 'Your samples, '.$sampleCartCount.' chosen' : 'Order samples' }}">
        <i class="bi bi-bag" aria-hidden="true"></i>
        <span class="header-sample-cart-count" data-sample-cart-count @if(($sampleCartCount ?? 0) < 1) hidden @endif>{{ $sampleCartCount ?? 0 }}</span>
      </a>
      <button type="button" class="header-search" aria-label="Search" aria-expanded="false" aria-controls="header-search-panel"><i class="bi bi-search" aria-hidden="true"></i></button>
      <button class="mobile-nav-toggle bi bi-list" type="button" aria-label="Open navigation" aria-controls="navbar" aria-expanded="false"></button>
    </nav>
  </div>
  <div id="header-search-panel" class="header-search-panel" hidden>
    <form class="container" action="{{ route('catalogue') }}" method="get" role="search">
      <input id="header-search-input" type="search" name="q" maxlength="120" placeholder="Try Raj Green, black granite or pebbles" aria-label="Search products" value="{{ request('q') }}">
      <button type="submit">Search</button>
    </form>
  </div>
</header>
