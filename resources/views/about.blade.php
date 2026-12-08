@extends('layouts.site')

@push('head')
@php
    $aboutPage = [
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'url' => url('/aboutus'),
        'name' => 'About Royal Indian Stones',
        'description' => 'Royal Indian Stones is part of the Royal Indian Exports Group, a certified manufacturer, exporter, and factory owner of natural stone.',
        'mainEntity' => [
            '@type' => 'Organization',
            'name' => 'Royal Indian Stones',
            'url' => url('/'),
            'parentOrganization' => [
                '@type' => 'Organization',
                'name' => 'Royal Indian Exports',
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($aboutPage, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<main id="main" class="about-page">
  <section id="breadcrumbs" class="breadcrumbs">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center">
        <p class="about-crumb">About Us</p>
      </div>
    </div>
  </section>

  <section class="about-story" aria-labelledby="about-story-title">
    <div class="container about-story-grid">
      <figure>
        <x-picture src="assets/img/about.jpg" alt="Sample slabs of Indian granite, marble, and sandstone on a showroom wall" width="1025" height="768" sizes="(max-width: 991px) calc(100vw - 32px), min(720px, 50vw)" fetchpriority="high" />
        <figcaption>Explore the natural colours, textures and finishes of our stone samples before production.</figcaption>
      </figure>
      <div class="about-story-copy">
        <h1 id="about-story-title">Royal Indian Exports</h1>
        <p>Royal Indian Stones, a part of the Royal Indian Exports Group, is a manufacturer and exporter of Indian natural stones. We supply a wide range of stone products for residential, commercial, architectural and landscaping projects worldwide. With a choice of sizes, thicknesses and finishes, we customise our products to meet the specific requirements of each project.</p>
        <p>Royal Indian Stones began its journey in the domestic market before expanding into international exports in 2011. Today, we supply a wide range of Indian natural stones, including granite, marble, sandstone, limestone, slate, quartzite, travertine and basalt. Our collection also includes stone chips, pebbles and cobbles for construction, landscaping and decorative applications worldwide.</p>
        <p>With a team of over 50 professionals, we work closely with our customers to understand their requirements and help them find the right stone for their projects. From sourcing and processing to quality checks and timely delivery, we take care at every step. We believe in building lasting relationships through honest communication, consistent quality, ethical sourcing and environmentally responsible practices.</p>
        <p class="about-identity">Manufacturer · Exporter · Factory Owner</p>
      </div>
    </div>
  </section>

  <section class="about-principles" aria-labelledby="about-principles-title">
    <div class="container">
      <div class="about-section-head about-company-head">
        <p class="eyebrow" id="about-principles-title">The company</p>
        <p>Royal Indian Stones, a part of the Royal Indian Exports Group, is a manufacturer and exporter of Indian natural stones. We supply a wide range of stone products for residential, commercial, architectural and landscaping projects worldwide. With a choice of sizes, thicknesses and finishes, we customise our products to meet the specific requirements of each project.</p>
      </div>
      <div class="about-principle-grid about-company-grid">
        <article class="about-principle">
          <h3>01. Quality at Every Stage</h3>
          <p>Every natural stone has its own character, colour and texture. Our quality control team carefully selects and inspects each stone, checking its dimensions, finish and overall quality before dispatch.</p>
        </article>
        <article class="about-principle">
          <h3>02. Customers Around the World</h3>
          <p>We work with architects, builders, wholesalers, importers and landscapers across international markets. Understanding their individual requirements, maintaining clear communication and providing dependable service have helped us build lasting business relationships.</p>
        </article>
        <article class="about-principle">
          <h3>03. Strong Supplier Relationships</h3>
          <p>Our long-standing relationships with stone suppliers across India give us access to a diverse selection of natural stones. These partnerships help us maintain consistent availability, plan production and meet delivery schedules.</p>
        </article>
        <article class="about-principle">
          <h3>04. Our Experienced Team</h3>
          <p>Behind every order is a team of over 50 professionals who manage sourcing, processing, finishing, inspection and shipping. Their experience and attention to detail help ensure that each order meets our customers' expectations.</p>
        </article>
      </div>
      <div class="about-company-note">
        <h2>Quality Natural Stone at Competitive Prices</h2>
        <p>Our knowledge of India's stone quarries and close relationships with suppliers allow us to offer a wide selection of natural stones at competitive prices. We help customers choose the right material, finish and size to suit their design preferences, project requirements and budget.</p>
      </div>
    </div>
  </section>
</main>
@endsection
