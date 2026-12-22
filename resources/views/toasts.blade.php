<style>
  #toasts {
    position: fixed;
    top: calc(var(--header-height, 64px) + 12px);
    right: 16px;
    z-index: 100;
    width: min(380px, 100% - 32px);
    display: grid;
    gap: 10px;
  }

  .toast {
    --tone: var(--accent);
    display: flex;
    align-items: start;
    gap: 12px;
    padding: 14px;
    background: white;
    border-left: 5px solid var(--tone);
    border-radius: 8px;
    box-shadow: 0 5px 24px #14253a30;
  }

  .toast.success {
    --tone: var(--go);
  }

  .toast.warning {
    --tone: var(--warn);
  }

  .toast.failure {
    --tone: var(--err);
  }

  .toast strong {
    color: var(--tone);
    display: block;
    margin-bottom: 3px;
  }

  .toast div {
    flex: 1;
    overflow-wrap: anywhere;
    white-space: pre-line;
    font-size: 14px;
    max-height: 20vh;
    overflow: auto;
  }

  .toast button {
    background: transparent;
    color: var(--muted);
    padding: 0 6px;
    font-size: 20px;
    line-height: 1.2;
  }
</style>
<div id="toasts" aria-label="Notifications"></div>
<script>
  function toast(type, message) {
    const stack = document.getElementById('toasts');
    const item = document.createElement('div');
    item.className = 'toast ' + type;
    const content = document.createElement('div');
    content.setAttribute('role', ['failure', 'warning'].includes(type) ? 'alert' : 'status');
    const title = document.createElement('strong');
    title.textContent = { success: 'Success', warning: 'Check your input', failure: 'Error', info: 'Notice' }[type];
    content.append(title, message);
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.setAttribute('aria-label', 'Dismiss notification');
    item.append(content, close);
    for (const previous of [...stack.children]) {
      if (previous.className === item.className) previous.remove();
    }
    stack.append(item);
    while (stack.childElementCount > 3) stack.firstElementChild.remove();
    let timer;
    function dismiss() { clearTimeout(timer); item.remove(); }
    function schedule() {
      clearTimeout(timer);
      if (!item.matches(':hover, :focus-within')) {
        timer = setTimeout(dismiss, type === 'success' ? 4500 : 8500);
      }
    }
    close.onclick = dismiss;
    item.onmouseenter = () => clearTimeout(timer);
    item.onmouseleave = schedule;
    item.addEventListener('focusin', () => clearTimeout(timer));
    item.addEventListener('focusout', () => setTimeout(schedule, 0));
    schedule();
  }

  document.addEventListener('invalid', event => {
    event.preventDefault();
    const field = event.target;
    field.focus();
    const label = field.labels?.[0]?.textContent.trim() || field.getAttribute('aria-label') || 'Field';
    toast('warning', label + ': ' + field.validationMessage);
  }, true);
  @if($errors->any())
    toast('warning', @js($errors->first()));
  @endif
</script>
