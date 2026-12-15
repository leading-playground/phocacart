// Load before Playground. Preserve the explicit start=0 inspection route.
(() => {
  const url = new URL(location.href);
  if (url.searchParams.get('start') !== '0' && url.searchParams.get('immediate') !== '1') {
    url.searchParams.set('immediate', '1');
    history.replaceState(history.state, '', url);
  }

  // Return to the clean demo address once Playground has read the launch options.
  const ready = new MutationObserver(() => {
    if (document.documentElement.dataset.playgroundEnvironment !== 'ready') return;
    ready.disconnect();
    const current = new URL(location.href);
    if (current.searchParams.get('immediate') === '1') {
      current.searchParams.delete('immediate');
      history.replaceState(history.state, '', current);
    }
  });
  ready.observe(document.documentElement, { attributes: true, attributeFilter: ['data-playground-environment'] });

  // Move the native control intact. Playground owns the prompt, storage and relaunch.
  const reset = document.getElementById('reset-button');
  const navigation = document.querySelector('.site-navigation');
  if (!reset || !navigation) return;
  reset.classList.add('tool-button');
  navigation.append(reset);

  // The stock reset prompt names JCB even when a different recipe is the default.
  document.addEventListener('beforetoggle', event => {
    const dialog = event.target;
    if (event.newState !== 'open' || !dialog.matches('dialog[data-live-replacement]')) return;
    const title = dialog.querySelector('#live-replacement-title');
    const action = dialog.querySelector('[data-replace-choice="continue"]');
    if (!title || !action || !/JCB|Joomla Component Builder/i.test(title.textContent + action.textContent)) return;
    if (document.documentElement.lang.startsWith('en')) {
      title.textContent = 'Reset this demo? Your local files and database will be replaced with a fresh copy.';
      action.textContent = 'Reset site';
    } else {
      const name = document.getElementById('preview-label').textContent.trim() || document.title;
      for (const node of [title, action]) node.textContent = node.textContent.replace(/Joomla Component Builder|JCB/gi, name);
    }
  }, true);
})();
