@php $filtered = $list->search !== '' || $gap !== '' || $show === 'ignored'; @endphp
<x-admin.layout title="SEO warnings" description="Pages where the saved title, description or photo is not what visitors and Google end up seeing.">
  <div class="ap-card">
    <x-admin.filter-tabs label="Warnings" route="admin.outreach.index" parameter="show" :list="$list" :current="$show === 'ignored' ? 'ignored' : ''" :tabs="['' => 'Open', 'ignored' => 'Ignored']" :counts="$showCounts" />

    <form class="ap-filters" method="get" action="{{ route('admin.outreach.index') }}" role="search" aria-label="SEO warnings">
      @if($show === 'ignored')<input type="hidden" name="show" value="ignored">@endif
      <x-admin.field class="is-wide" label="Stone or article" name="q" id="warning-search">
        <input class="ap-input" id="warning-search" type="search" name="q" value="{{ $list->search }}" maxlength="100">
      </x-admin.field>
      <x-admin.field class="is-problem" label="Problem" name="gap" id="warning-gap">
        <select class="ap-select" id="warning-gap" name="gap">
          <option value="">All problems</option>
          @foreach($gaps as $key => $label)
            @if(($counts[$key] ?? 0) > 0 || $gap === $key)
              <option value="{{ $key }}" @selected($gap === $key)>{{ $label }} ({{ $counts[$key] ?? 0 }})</option>
            @endif
          @endforeach
        </select>
      </x-admin.field>
      <x-admin.field class="is-narrow" label="Per page" name="per_page" id="list-per-page">
        <select class="ap-select" id="list-per-page" name="per_page">
          @foreach($list::PAGE_SIZES as $size)
            <option value="{{ $size }}" @selected($list->perPage === $size)>{{ $size }}</option>
          @endforeach
        </select>
      </x-admin.field>
      <button class="ap-btn" type="submit">Apply</button>
      @if($filtered)<a class="ap-btn ap-btn-quiet" href="{{ route('admin.outreach.index') }}">Reset filters</a>@endif
    </form>

    @if($rule)<p class="ap-card-note">{{ $rule }}</p>@endif
    <x-admin.list-summary :total="$warnings->total()" one="warning" many="warnings" />

    @if($warnings->isEmpty())
      @if($gap !== '')
        <x-admin.empty icon="check-circle" title="No warnings in this problem." text="Choose another problem, or reset the filters." />
      @elseif($list->search !== '')
        <x-admin.empty icon="search" title="No warning matched." text="Try a shorter name, or reset the filters." />
      @elseif($show === 'ignored')
        <x-admin.empty icon="eye-slash" title="No warnings are ignored." text="Ignore a warning when the saved text should stay as it is." />
      @else
        <x-admin.empty icon="check-circle" title="Nothing to fix" text="Every public page has a title, description, and photograph." />
      @endif
    @else
      <div class="ap-table-wrap">
        <table class="ap-table is-top">
          <caption class="ap-sr">SEO warnings</caption>
          <thead>
            <tr>
              <th scope="col" class="is-check"><input type="checkbox" data-bulk-all aria-label="Select all warnings on this page"></th>
              <th scope="col">Page</th>
              <th scope="col">Problem</th>
              <th scope="col">What is saved</th>
              <th scope="col">What visitors see</th>
              <th scope="col"><span class="ap-sr">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach($warnings as $warning)
              <tr>
                <td class="is-check"><input type="checkbox" name="warnings[]" value="{{ $warning['subject_type'].':'.$warning['subject_id'].':'.$warning['gap'] }}" form="warning-bulk" data-bulk-item aria-label="Select {{ $gaps[$warning['gap']] }}, {{ $warning['name'] }}"></td>
                <td class="is-lead">
                  <a class="ap-item-name" href="{{ $warning['edit_url'] }}">{{ $warning['name'] }}</a>
                  <span class="ap-item-note">{{ $warning['kind'] === 'Journal' ? 'Article' : $warning['kind'] }}</span>
                </td>
                <td data-label="Problem"><x-admin.badge tone="warn">{{ $gaps[$warning['gap']] }}</x-admin.badge></td>
                <td class="is-text" data-label="What is saved">
                  {{ $warning['saved'] }}
                  @if($warning['measure'] !== '')<span class="ap-item-note">{{ $warning['measure'] }}</span>@endif
                </td>
                <td class="is-text" data-label="What visitors see">{{ $warning['used'] }}</td>
                <td>
                  <div class="ap-row-actions">
                    <a class="ap-icon-btn" href="{{ $warning['edit_url'] }}" aria-label="Edit {{ $warning['name'] }}" title="Edit"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    @if($warning['public_url'])
                      <a class="ap-icon-btn" href="{{ $warning['public_url'] }}" target="_blank" rel="noopener" aria-label="View {{ $warning['name'] }} on the website, opens a new tab" title="View on website"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                    <form method="post" action="{{ route($show === 'ignored' ? 'admin.outreach.warnings.restore' : 'admin.outreach.warnings.ignore', \Illuminate\Support\Arr::except($list->parameters, ['gap', 'show'])) }}">
                      @csrf
                      @if($show === 'ignored')@method('DELETE')@endif
                      @foreach(['subject_type' => $warning['subject_type'], 'subject_id' => $warning['subject_id'], 'gap' => $warning['gap'], 'show' => $show, 'return_gap' => $gap] as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                      @endforeach
                      <button class="ap-btn is-small" type="submit" aria-label="{{ $show === 'ignored' ? 'Restore' : 'Ignore' }} this warning for {{ $warning['name'] }}">{{ $show === 'ignored' ? 'Restore' : 'Ignore' }}</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <form class="ap-bulk" id="warning-bulk" method="post" action="{{ route('admin.outreach.warnings.bulk', \Illuminate\Support\Arr::except($list->parameters, ['gap', 'show'])) }}" data-bulk hidden>
        @csrf
        <input type="hidden" name="show" value="{{ $show }}">
        <input type="hidden" name="return_gap" value="{{ $gap }}">
        <strong aria-live="polite" data-bulk-count>0 selected</strong>
        @if($show === 'ignored')
          <button class="ap-btn" type="submit" name="action" value="restore">Restore</button>
        @else
          <button class="ap-btn" type="submit" name="action" value="ignore">Ignore</button>
        @endif
        <button class="ap-btn" type="button" data-bulk-clear>Clear</button>
      </form>

      {{ $warnings->links('admin.partials.pagination') }}
    @endif
  </div>
</x-admin.layout>
