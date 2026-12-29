/* Dnorqobulov V1 — non-destructive Uzbek Latin/Cyrillic switch.
   Opt in: <script defer src="/js/uz-cyrillic.js"></script>
   Exclude technical text with data-no-transliterate.
*/
(() => {
  'use strict';
  const forceCyrillic = new URLSearchParams(location.search).has('kr');
  const SKIP = 'script,style,noscript,code,pre,textarea,select,option,svg,math,input,[contenteditable],[data-no-transliterate]';
  const original = new WeakMap();
  let mode = 'latin';
  let observer;
  const rendered = new WeakMap();
  const pairs = [
    ["yo‘",'йў'],["yoʻ",'йў'],["yo’",'йў'],["yo'",'йў'],
    ['sh','ш'],['ch','ч'],['yo','ё'],['yu','ю'],['ya','я'],['ye','е'],
    ["o‘",'ў'],["oʻ",'ў'],["o’",'ў'],["o'",'ў'],["g‘",'ғ'],["gʻ",'ғ'],["g’",'ғ'],["g'",'ғ'],
    ['ng','нг'],['a','а'],['b','б'],['d','д'],['e','е'],['f','ф'],['g','г'],['h','ҳ'],['i','и'],['j','ж'],['k','к'],['l','л'],['m','м'],['n','н'],['o','о'],['p','п'],['q','қ'],['r','р'],['s','с'],['t','т'],['u','у'],['v','в'],['x','х'],['y','й'],['z','з']
  ];
  const map = new Map(pairs);
  const tokens = pairs.map(([key]) => key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|');
  const re = new RegExp(tokens, 'giu');
  // Preserve technical terminology and common product names.
  const protectedTerms = /\b(?:JavaScript|TypeScript|HTML|CSS|JSON|PHP|API|GitHub|GitLab|Node\.?js|React|Vue|Tailwind|Alpine|SQLite|SQL|HTTP|HTTPS|URL|UI|UX|C\+\+|Qt|Full-Stack|Software Engineer|Backend|Frontend|Dashboard|Docker|Linux|Windows|Android|iOS|Python|Telegram|Google|Yandex|OpenAI|ChatGPT|Git|npm|Vite|REST|AJAX|DOM|SEO|CMS|JWT|OAuth|WebSocket|WebGL|WebGPU|Canvas|SVG|XML|PDF|PNG|JPG|JPEG|WebP|MP4|FPS|GPU|CPU|RAM|SSD|HDD|VDS|VPS|DNS|CDN|IP|SSL|TLS)\b/gi;
  function transliterate(value) {
    // Apostrophes after consonants denote ъ; o‘/g‘/yo‘ are handled as digraphs.
    value = value.replace(/([A-Za-z])['‘’ʻ]/g, (whole, letter) =>
      /[ogy]/i.test(letter) ? whole : letter + 'ъ');
    // Uzbek initial E/e is Э/э (eshik → эшик); elsewhere е.
    value = value.replace(/(^|[^A-Za-zÀ-žʻ‘’'])e/gi, (match, prefix) => prefix + (match.slice(prefix.length) === 'E' ? 'Э' : 'э'));
    return value.replace(re, token => {
      const result = map.get(token.toLowerCase());
      if (!result) return token;
      if (token === token.toUpperCase()) return result.toUpperCase();
      if (token[0] === token[0].toUpperCase()) return result[0].toUpperCase() + result.slice(1);
      return result;
    });
  }
  function convert(value) {
    let last = 0;
    let output = '';
    protectedTerms.lastIndex = 0;
    for (const match of value.matchAll(protectedTerms)) {
      output += transliterate(value.slice(last, match.index)) + match[0];
      last = match.index + match[0].length;
    }
    return output + transliterate(value.slice(last));
  }
  function eligible(node) {
    return node.nodeType === Node.TEXT_NODE && node.parentElement &&
      !node.parentElement.closest(SKIP) && !node.parentElement.closest('a[href^="mailto:"],a[href^="tel:"]');
  }
  function apply(node) {
    if (!eligible(node)) return;
    if (!original.has(node)) original.set(node, node.nodeValue);
    const source = original.get(node);
    const desired = mode === 'cyrillic' ? convert(source) : source;
    rendered.set(node, desired);
    if (node.nodeValue !== desired) node.nodeValue = desired;
  }
  function walk(root) {
    if (root.nodeType === Node.TEXT_NODE) return apply(root);
    if (root.nodeType !== Node.ELEMENT_NODE && root.nodeType !== Node.DOCUMENT_NODE && root.nodeType !== Node.DOCUMENT_FRAGMENT_NODE) return;
    if (root.nodeType === Node.ELEMENT_NODE && root.closest(SKIP)) return;
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) apply(walker.currentNode);
  }
  function setMode() {
    mode = forceCyrillic ? 'cyrillic' : 'latin';
    document.documentElement.dataset.script = mode;
    walk(document.body);
  }
  function init() {
    setMode(forceCyrillic ? 'cyrillic' : 'latin');
    observer = new MutationObserver(records => {
      for (const record of records) {
        if (record.type === 'characterData') {
          const node = record.target;
          if (!eligible(node)) continue;
          // Ignore our own DOM writes; capture only genuinely external edits.
          if (node.nodeValue !== rendered.get(node)) {
            original.set(node, node.nodeValue);
            apply(node);
          }
        } else for (const node of record.addedNodes) walk(node);
      }
    });
    observer.observe(document.body, {subtree:true,childList:true,characterData:true});
    window.DnorScript = { setMode, convert, getMode: () => mode };
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, {once:true});
  else init();
})();
