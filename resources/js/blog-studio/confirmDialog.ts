/**
 * Asks before an action that cannot be undone, in the same dialog style as the
 * rest of the admin panel. Resolves to true when the person agrees.
 */
export function confirmDialog(title: string, text: string, action: string): Promise<boolean> {
  return new Promise((resolve) => {
    const dialog = document.createElement('dialog');
    dialog.className = 'studio-dialog is-confirm';
    dialog.setAttribute('aria-labelledby', 'studio-confirm-title');

    const heading = document.createElement('h2');
    heading.id = 'studio-confirm-title';
    heading.textContent = title;

    const copy = document.createElement('p');
    copy.textContent = text;

    const button = (label: string, className: string, value: string) => {
      const node = document.createElement('button');
      node.type = 'button';
      node.className = `studio-btn ${className}`.trim();
      node.textContent = label;
      node.addEventListener('click', () => dialog.close(value));

      return node;
    };

    const row = document.createElement('div');
    row.className = 'studio-row';
    row.append(button('Go back', '', ''), button(action, 'studio-btn-primary', 'yes'));

    const inner = document.createElement('div');
    inner.className = 'studio-dialog__inner';
    inner.append(heading, copy, row);
    dialog.append(inner);
    dialog.addEventListener('close', () => {
      resolve(dialog.returnValue === 'yes');
      dialog.remove();
    });

    (document.querySelector('.studio-shell') ?? document.body).append(dialog);
    dialog.showModal();
  });
}
