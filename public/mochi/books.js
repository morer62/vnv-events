(() => {
  'use strict';
  function cover(card,book,marked,node) {
    card.classList.add('book-front');
    card.dataset.cloth=['ruby','navy','pine','plum','amber'][Number(book.id.split('-')[1])%5]||'ruby';
    const portrait=card.firstChild;
    const caption=node('span','cover-title',card.textContent);
    const frame=node('span','cover-frame');
    portrait.className='cover-portrait';
    frame.append(portrait,caption);
    card.replaceChildren(frame);
    if (marked) card.append(node('span','bookmark-ribbon'));
  }
  window.MochiBooks={...window.MochiReader,cover};
})();
