<nav class="ap-switch" aria-label="Outreach">
  @foreach(['mentions' => 'Mentions', 'profiles' => 'Profiles', 'topics' => 'Topics'] as $key => $name)
    <a href="{{ route('admin.outreach.'.$key.'.index') }}" @if(request()->routeIs('admin.outreach.'.$key.'.*')) aria-current="page" @endif>{{ $name }}</a>
  @endforeach
</nav>
