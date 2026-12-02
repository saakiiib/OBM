(() => {
  'use strict';
  const tabs = document.getElementById('obm-media-tabs');
  const results = document.getElementById('obm-media-results');
  if (!tabs || !results) return;
  tabs.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-media]');
    if (!link || !tabs.contains(link) || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const template = document.getElementById('obm-media-' + link.dataset.media);
    if (!(template instanceof HTMLTemplateElement)) return;
    event.preventDefault();
    if (link.getAttribute('aria-current') === 'true') return;
    results.replaceChildren(template.content.cloneNode(true));
    tabs.querySelectorAll('a[data-media]').forEach(tab => tab.removeAttribute('aria-current'));
    link.setAttribute('aria-current', 'true');
    const full = document.getElementById('obm-media-full');
    if (full && link.dataset.fullUrl) full.setAttribute('href', link.dataset.fullUrl);
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches && results.animate) {
      results.animate([{opacity: 0.5}, {opacity: 1}], {duration: 150, easing: 'ease-out'});
    }
  });
})();
