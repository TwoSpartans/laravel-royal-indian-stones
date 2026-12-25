@php
  $messagesActive = request()->routeIs('admin.enquiries', 'admin.enquiries.*');
  $productsActive = request()->routeIs('admin.products.*');
  $catalogueCategoriesActive = request()->routeIs('admin.categories.*');
  $cataloguePdfActive = request()->routeIs('admin.catalogues.*');
  $postsActive = request()->routeIs('admin.posts.*');
  $journalActive = request()->routeIs('admin.journal.*');
  $homeActive = request()->routeIs('admin.home.*');
  $categoriesActive = request()->routeIs('admin.post-categories.*');
  $commentsActive = request()->routeIs('admin.comments.*');
  $newsletterActive = request()->routeIs('admin.newsletter', 'admin.newsletter.*');
  $outreachActive = request()->routeIs('admin.outreach.*');
  $sitemapActive = request()->routeIs('admin.sitemap.*');
  $sampleSettingsActive = request()->routeIs('admin.sample-settings.*');
  $sampleProductsActive = request()->routeIs('admin.sample-products.*', 'admin.sample-categories.*');
  $sampleGradesActive = request()->routeIs('admin.sample-grades.*');
  $sampleOrdersActive = request()->routeIs('admin.sample-orders.*');
  $inquiriesActive = request()->routeIs('admin.inquiries.*');
@endphp
<nav class="admin-nav" aria-label="Admin navigation">
  <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
    <i class="bi bi-speedometer2"></i>
    <span>Dashboard</span>
  </a>

  <details class="admin-nav-group" open>
    <summary>
      <span>Today</span>
      @if(($pendingCommentCount ?? 0) > 0)
        <span class="admin-count">{{ $pendingCommentCount > 99 ? '99+' : $pendingCommentCount }}</span>
      @endif
      <i class="bi bi-chevron-down"></i>
    </summary>
    <div>
      <a href="{{ route('admin.enquiries') }}" class="admin-nav-link {{ $messagesActive ? 'is-active' : '' }}" @if($messagesActive) aria-current="page" @endif>
        <i class="bi bi-envelope"></i>
        <span>Messages</span>
      </a>
      <a href="{{ route('admin.inquiries.index') }}" class="admin-nav-link {{ $inquiriesActive ? 'is-active' : '' }}" @if($inquiriesActive) aria-current="page" @endif>
        <i class="bi bi-inboxes"></i>
        <span>Bulk inquiries</span>
      </a>
      <a href="{{ route('admin.sample-orders.index') }}" class="admin-nav-link {{ $sampleOrdersActive ? 'is-active' : '' }}" @if($sampleOrdersActive) aria-current="page" @endif>
        <i class="bi bi-bag-check"></i>
        <span>Sample orders</span>
      </a>
    </div>
  </details>

  <details class="admin-nav-group" open>
    <summary>
      <span>Catalogue</span>
      <i class="bi bi-chevron-down"></i>
    </summary>
    <div>
      <a href="{{ route('admin.products.index') }}" class="admin-nav-link {{ $productsActive ? 'is-active' : '' }}" @if($productsActive) aria-current="page" @endif>
        <i class="bi bi-box-seam"></i>
        <span>Products</span>
      </a>
      <a href="{{ route('admin.categories.index') }}" class="admin-nav-link {{ $catalogueCategoriesActive ? 'is-active' : '' }}" @if($catalogueCategoriesActive) aria-current="page" @endif>
        <i class="bi bi-grid"></i>
        <span>Categories</span>
      </a>
      <a href="{{ route('admin.catalogues.index') }}" class="admin-nav-link {{ $cataloguePdfActive ? 'is-active' : '' }}" @if($cataloguePdfActive) aria-current="page" @endif>
        <i class="bi bi-file-earmark-pdf"></i>
        <span>PDF catalogues</span>
      </a>
      <a href="{{ route('admin.sample-settings.edit') }}" class="admin-nav-link {{ $sampleSettingsActive ? 'is-active' : '' }}" @if($sampleSettingsActive) aria-current="page" @endif>
        <i class="bi bi-sliders"></i>
        <span>Sample settings</span>
      </a>
      <a href="{{ route('admin.sample-products.index') }}" class="admin-nav-link {{ $sampleProductsActive ? 'is-active' : '' }}" @if($sampleProductsActive) aria-current="page" @endif>
        <i class="bi bi-box-seam"></i>
        <span>Sample products</span>
      </a>
      <a href="{{ route('admin.sample-grades.index') }}" class="admin-nav-link {{ $sampleGradesActive ? 'is-active' : '' }}" @if($sampleGradesActive) aria-current="page" @endif>
        <i class="bi bi-rulers"></i>
        <span>Size grades</span>
      </a>
    </div>
  </details>

  <details class="admin-nav-group" open>
    <summary>
      <span>Content</span>
      <i class="bi bi-chevron-down"></i>
    </summary>
    <div>
      <a href="{{ route('admin.home.edit') }}" class="admin-nav-link {{ $homeActive ? 'is-active' : '' }}" @if($homeActive) aria-current="page" @endif>
        <i class="bi bi-house"></i>
        <span>Home page</span>
      </a>
      <a href="{{ route('admin.posts.index') }}" class="admin-nav-link {{ $postsActive ? 'is-active' : '' }}" @if($postsActive) aria-current="page" @endif>
        <i class="bi bi-journal-text"></i>
        <span>Blog</span>
      </a>
      <a href="{{ route('admin.journal.edit') }}" class="admin-nav-link {{ $journalActive ? 'is-active' : '' }}" @if($journalActive) aria-current="page" @endif>
        <i class="bi bi-newspaper"></i>
        <span>Journal page</span>
      </a>
      <a href="{{ route('admin.post-categories.index') }}" class="admin-nav-link {{ $categoriesActive ? 'is-active' : '' }}" @if($categoriesActive) aria-current="page" @endif>
        <i class="bi bi-tags"></i>
        <span>Categories</span>
      </a>
      <a href="{{ route('admin.comments.index') }}" class="admin-nav-link {{ $commentsActive ? 'is-active' : '' }}" @if($commentsActive) aria-current="page" @endif>
        <i class="bi bi-chat-left-text"></i>
        <span>Comments</span>
        @if(($pendingCommentCount ?? 0) > 0)
          <span class="admin-count">{{ $pendingCommentCount > 99 ? '99+' : $pendingCommentCount }}</span>
        @endif
      </a>
    </div>
  </details>

  <details class="admin-nav-group" open>
    <summary>
      <span>Customers</span>
      <i class="bi bi-chevron-down"></i>
    </summary>
    <div>
      <a href="{{ route('admin.newsletter') }}" class="admin-nav-link {{ $newsletterActive ? 'is-active' : '' }}" @if($newsletterActive) aria-current="page" @endif>
        <i class="bi bi-envelope-paper"></i>
        <span>Newsletter</span>
      </a>
    </div>
  </details>

  <details class="admin-nav-group" open>
    <summary>
      <span>System</span>
      <i class="bi bi-chevron-down"></i>
    </summary>
    <div>
      <a href="{{ route('admin.sitemap.index') }}" class="admin-nav-link {{ $sitemapActive ? 'is-active' : '' }}" @if($sitemapActive) aria-current="page" @endif>
        <i class="bi bi-diagram-3"></i>
        <span>Sitemap</span>
      </a>
      <a href="{{ route('admin.outreach.index') }}" class="admin-nav-link {{ $outreachActive ? 'is-active' : '' }}" @if($outreachActive) aria-current="page" @endif>
        <i class="bi bi-send"></i>
        <span>Outreach</span>
      </a>
      @if (auth()->user()?->portal_role)
        <a href="{{ route('portal.home') }}" class="admin-nav-link">
          <i class="bi bi-people"></i>
          <span>Staff portal</span>
        </a>
      @endif
    </div>
  </details>
</nav>
