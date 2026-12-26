@php
  $waiting = [
    ['label' => 'New messages', 'count' => $navCounts['messages'], 'icon' => 'envelope', 'url' => route('admin.enquiries', ['state' => 'new'])],
    ['label' => 'New bulk inquiries', 'count' => $navCounts['inquiries'], 'icon' => 'inboxes', 'url' => route('admin.inquiries.index', ['status' => 'new'])],
    ['label' => 'Paid orders to prepare', 'count' => $navCounts['orders'], 'icon' => 'bag-check', 'url' => route('admin.sample-orders.index', ['status' => 'paid', 'payment' => 'paid'])],
    ['label' => 'Comments to review', 'count' => $navCounts['comments'], 'icon' => 'chat-left-text', 'url' => route('admin.comments.index')],
  ];
@endphp
<x-admin.layout title="Dashboard" :description="array_sum(array_column($waiting, 'count')) > 0 ? 'Here is what is waiting for you.' : 'Nothing is waiting for you.'">
  <ul class="ap-waiting" aria-label="Waiting for you">
    @foreach($waiting as $item)
      <li>
        <a href="{{ $item['url'] }}" @class(['is-clear' => $item['count'] === 0])>
          <i class="bi bi-{{ $item['icon'] }}" aria-hidden="true"></i>
          <strong>{{ $item['count'] }}</strong>
          <span>{{ $item['label'] }}</span>
        </a>
      </li>
    @endforeach
  </ul>

  <div class="ap-columns">
    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="recent-inbox">
        <div class="ap-card-head"><h2 id="recent-inbox">Recent messages and inquiries</h2><a href="{{ route('admin.enquiries') }}">Open inbox</a></div>
        @if($recentEnquiries->isEmpty())
          <p class="ap-card-body ap-help">No messages yet.</p>
        @else
          <ul class="ap-rows">
            @foreach($recentEnquiries as $enquiry)
              <li>
                <a href="{{ $enquiry->isBulk() ? route('admin.inquiries.show', $enquiry) : route('admin.enquiries.show', $enquiry) }}">
                  <span class="ap-rows-main"><strong>{{ $enquiry->name }}</strong><span class="ap-item-note">{{ $enquiry->subject }}</span></span>
                  @if(in_array($enquiry->status, [\App\Enums\EnquiryStatus::New, \App\Enums\EnquiryStatus::Spam], true))<x-admin.message-state :status="$enquiry->status" />@endif
                  <span class="ap-rows-date"><x-admin.time :at="$enquiry->created_at" /></span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </section>

      <section class="ap-card" aria-labelledby="recent-orders">
        <div class="ap-card-head"><h2 id="recent-orders">Recent sample orders</h2><a href="{{ route('admin.sample-orders.index') }}">See all orders</a></div>
        <p class="ap-card-note">
          Paid in the last {{ $salesDays }} days:
          @forelse($sales as $row)
            <strong>{{ $row->currency }} {{ number_format((float) $row->total, 2) }}</strong> from {{ $row->orders }} {{ (int) $row->orders === 1 ? 'order' : 'orders' }}{{ $loop->last ? '.' : ', ' }}
          @empty
            no orders.
          @endforelse
        </p>
        @if($recentOrders->isEmpty())
          <p class="ap-card-body ap-help">No sample orders yet.</p>
        @else
          <ul class="ap-rows">
            @foreach($recentOrders as $order)
              <li>
                <a href="{{ route('admin.sample-orders.show', $order) }}">
                  <span class="ap-rows-main"><strong>{{ $order->customer_name }}</strong><span class="ap-item-note">{{ $order->reference }}, {{ $order->money($order->total) }}</span></span>
                  <x-admin.order-status :status="$order->status" />
                  <span class="ap-rows-date"><x-admin.time :at="$order->created_at" /></span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>

    <div class="ap-stack">
      <section class="ap-card" aria-labelledby="site-totals">
        <div class="ap-card-head"><h2 id="site-totals">Your website</h2></div>
        <ul class="ap-rows is-figures">
          <li><a href="{{ route('admin.products.index') }}"><span class="ap-rows-main">Products</span><strong>{{ $productCount }}</strong></a></li>
          <li><a href="{{ route('admin.products.index', ['shown' => 'hidden']) }}"><span class="ap-rows-main">Hidden products</span><strong>{{ $hiddenProductCount }}</strong></a></li>
          <li><a href="{{ route('admin.posts.index') }}"><span class="ap-rows-main">Articles</span><strong>{{ $postCount }}</strong></a></li>
          <li><a href="{{ route('admin.enquiries') }}"><span class="ap-rows-main">Messages</span><strong>{{ $messageCount }}</strong></a></li>
          <li><a href="{{ route('admin.inquiries.index') }}"><span class="ap-rows-main">Bulk inquiries</span><strong>{{ $inquiryCount }}</strong></a></li>
          <li><a href="{{ route('admin.newsletter') }}"><span class="ap-rows-main">Newsletter subscribers</span><strong>{{ $subscriberCount }}</strong></a></li>
        </ul>
        @if($productsWithoutPhotos > 0)
          <p class="ap-card-note">{{ $productsWithoutPhotos }} {{ $productsWithoutPhotos === 1 ? 'product has' : 'products have' }} no photograph.</p>
        @endif
      </section>

      <section class="ap-card" aria-labelledby="recent-articles">
        <div class="ap-card-head"><h2 id="recent-articles">Latest articles</h2><a href="{{ route('admin.posts.index') }}">See all</a></div>
        @if($recentPosts->isEmpty())
          <p class="ap-card-body ap-help">No articles yet.</p>
        @else
          <ul class="ap-rows">
            @foreach($recentPosts as $post)
              <li><a href="{{ route('admin.posts.studio', $post) }}"><span class="ap-rows-main"><strong>{{ $post->title }}</strong><span class="ap-item-note">{{ $post->published_on?->format('j M Y') ?? 'No date' }}</span></span></a></li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>
  </div>
</x-admin.layout>
