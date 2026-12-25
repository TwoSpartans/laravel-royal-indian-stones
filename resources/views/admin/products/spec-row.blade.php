<div class="ap-spec" data-spec-row>
  <button type="button" class="ap-icon-btn is-handle" draggable="true" data-spec-handle aria-label="Drag to change the order" title="Drag to change the order"><i class="bi bi-grip-vertical" aria-hidden="true"></i></button>
  <input class="ap-input" data-spec-label name="specs[{{ $index }}][label]" value="{{ $label }}" maxlength="120" placeholder="Label" aria-label="Specification label" autocomplete="off">
  <input class="ap-input" data-spec-value name="specs[{{ $index }}][value]" value="{{ $value }}" maxlength="1000" placeholder="Value" aria-label="Specification value" autocomplete="off">
  <div class="ap-spec-actions">
    <button type="button" class="ap-icon-btn" data-spec-up aria-label="Move up" title="Move up"><i class="bi bi-arrow-up" aria-hidden="true"></i></button>
    <button type="button" class="ap-icon-btn" data-spec-down aria-label="Move down" title="Move down"><i class="bi bi-arrow-down" aria-hidden="true"></i></button>
    <button type="button" class="ap-icon-btn" data-duplicate-spec aria-label="Duplicate row" title="Duplicate"><i class="bi bi-files" aria-hidden="true"></i></button>
    <button type="button" class="ap-icon-btn is-danger" data-remove-spec aria-label="Remove row" title="Remove"><i class="bi bi-trash" aria-hidden="true"></i></button>
  </div>
</div>
