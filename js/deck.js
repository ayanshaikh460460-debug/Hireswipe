/* Job seeker Home: swipe deck (D1-D3, D5, D7, D8).
   Deck({el, jobs, onDecide(job, 'interested'|'rejected'), onOpen(job)}) */
const deckEsc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
const deckLogo = j => j.logo ? `<img src="${deckEsc(j.logo)}" alt="">` : deckEsc((j.company || '?').trim().charAt(0).toUpperCase());

function Deck(o) {
  let i = 0, busy = false;
  const el = o.el;
  const st = o.stamps || ['INTERESTED', 'NOPE'], act = o.actions || ['interested', 'rejected'], ic = o.icons || ['✕', '♥'], inner = o.inner || Deck.jobInner;
  const card = (j, behind) => `<div class="swipe-card${behind ? ' behind' : ''}"><span class="stamp like">${st[0]}</span><span class="stamp nope">${st[1]}</span>${inner(j)}</div>`;

  function render() {
    if (i >= o.jobs.length) {            // D5
      el.innerHTML = '<div class="empty"><h2 style="margin-bottom:6px">No data found</h2><p style="margin:0 auto">' + (o.emptyText || 'You have seen every job for now. Check back soon, or use the search icon to look for jobs.') + '</p></div>';
      return;
    }
    const j = o.jobs[i], n = o.jobs[i + 1];
    el.innerHTML = `<div class="deck-stage">${n ? card(n, true) : ''}${card(j, false)}</div>
      <div class="deck-actions"><button class="round no" >Pass</button><button class="round yes" >${st[0].charAt(0) + st[0].slice(1).toLowerCase()}</button></div>
      <p class="deck-left" style="max-width:none">${o.jobs.length - i} ${o.noun || 'job'}${o.jobs.length - i === 1 ? '' : 's'} left</p>`;
    el.querySelector('.round.no').onclick = () => decide(-1);
    el.querySelector('.round.yes').onclick = () => decide(1);
    bind(el.querySelector('.swipe-card:not(.behind)'));
  }

  function decide(dir) {                  // D2 / D3 (button or swipe)
    const c = el.querySelector('.swipe-card:not(.behind)');
    if (!c || busy) return;
    busy = true;
    c.classList.remove('dragging');
    c.style.transform = `translateX(${dir * 700}px) rotate(${dir * 28}deg)`;
    c.style.opacity = 0;
    setTimeout(() => {
      const job = o.jobs[i];
      i++; busy = false;
      o.onDecide(job, dir > 0 ? act[0] : act[1]);
      render();
    }, 260);
  }

  function bind(c) {                      // D8 drag-to-swipe
    if (!c) return;
    let sx = 0, dx = 0, drag = false, moved = false;
    c.addEventListener('pointerdown', e => { if (busy) return; drag = true; moved = false; sx = e.clientX; dx = 0; c.setPointerCapture(e.pointerId); c.classList.add('dragging'); });
    c.addEventListener('pointermove', e => {
      if (!drag) return;
      dx = e.clientX - sx;
      if (Math.abs(dx) > 6) moved = true;
      c.style.transform = `translateX(${dx}px) rotate(${dx / 18}deg)`;
      c.style.setProperty('--like', Math.max(0, Math.min(1, dx / 110)));
      c.style.setProperty('--nope', Math.max(0, Math.min(1, -dx / 110)));
    });
    const end = () => {
      if (!drag) return;
      drag = false; c.classList.remove('dragging');
      if (!moved) { c.style.transform = ''; (o.onOpen || Deck.details)(o.jobs[i]); return; }   // D7 tap
      if (Math.abs(dx) > 110) return decide(dx > 0 ? 1 : -1);
      c.style.transform = ''; c.style.setProperty('--like', 0); c.style.setProperty('--nope', 0);
    };
    c.addEventListener('pointerup', end);
    c.addEventListener('pointercancel', end);
  }
  render();
}

// D7: full details
Deck.details = j => {
  const d = document.createElement('div');
  d.className = 'modal-back';
  const f = (l, v) => `<div class="fact"><div class="label">${l}</div><div class="value">${deckEsc(v || 'Not specified')}</div></div>`;
  d.innerHTML = `<div class="modal"><button class="modal-x" aria-label="Close">✕</button>
    <div class="job-top"><span class="avatar-sm c${j.id % 4}">${deckLogo(j)}</span><div><div class="position" style="font-family:var(--head);font-size:1.3rem">${deckEsc(j.position)}</div><div class="company" style="color:var(--muted)">${deckEsc(j.company)}</div></div></div>
    <div class="facts">${f('Employment type', j.type)}${f('Job type', j.jobType)}${f('Workplace type', j.workplace)}${f('Experience', j.experience)}${f('Salary', j.salary)}</div>
    <h3>Description</h3><p class="body-copy" style="max-width:none">${deckEsc(j.description || 'No description provided.')}</p>
    <h3>Address</h3><p style="max-width:none">${deckEsc(j.address || j.location || 'Not provided')}</p></div>`;
  d.onclick = e => { if (e.target === d || e.target.classList.contains('modal-x')) d.remove(); };
  document.body.appendChild(d);
};

Deck.jobInner = j => `<div class="sw-logo c${j.id % 4}">${deckLogo(j)}</div>
    <div class="sw-co">${deckEsc(j.company)}</div>
    <h2 class="sw-title">${deckEsc(j.position)}</h2>
    <div class="tags"><span class="tag type">${deckEsc(j.type || 'Not specified')}</span><span class="tag">${deckEsc(j.experience || 'Any experience')}</span></div>
    <div class="sw-salary">${deckEsc(j.salary || 'Salary not listed')}</div>
    <div class="sw-hint">Tap the card for details</div>`;

// Employer Home: candidate (job seeker) card
const deckPhoto = c => c.photo ? `<img src="${deckEsc(c.photo)}" alt="">` : deckEsc((c.name || '?').trim().charAt(0).toUpperCase());
Deck.candidateInner = c => `<div class="sw-photo c${c.id % 4}">${deckPhoto(c)}</div>
  <h2 class="sw-title">${deckEsc(c.name)}</h2>
  <div class="tags"><span class="tag type">${deckEsc(c.experience || 'Experience not given')}</span><span class="tag">${deckEsc(c.industry || 'Industry not given')}</span></div>
  <div class="sw-salary"><small>Expected salary</small>${deckEsc(c.salary || 'Not given')}</div>
  <div class="sw-hint">Tap the card for details</div>`;

Deck.candidateDetails = c => {
  const d = document.createElement('div');
  d.className = 'modal-back';
  const f = (l, v) => `<div class="fact"><div class="label">${l}</div><div class="value">${deckEsc(v || 'Not given')}</div></div>`;
  d.innerHTML = `<div class="modal"><button class="modal-x" aria-label="Close">✕</button>
    <div class="job-top"><span class="avatar-sm c${c.id % 4}">${deckPhoto(c)}</span><div><div class="position" style="font-family:var(--head);font-size:1.3rem">${deckEsc(c.name)}</div><div class="company" style="color:var(--muted)">${deckEsc(c.qualification || '')}</div></div></div>
    <div class="facts">${f('Experience', c.experience)}${f('Industry', c.industry)}${f('Expected salary', c.salary)}${f('Preferred job type', c.type)}${f('Age', c.age)}${f('Location', c.location)}${f('Nationality', c.nationality)}${f('Qualification', c.qualification)}</div>
    ${c.cv ? `<a class="btn btn-outline" href="${deckEsc(c.cv)}" target="_blank" rel="noopener">View CV</a>` : ''}</div>`;
  d.onclick = e => { if (e.target === d || e.target.classList.contains('modal-x')) d.remove(); };
  document.body.appendChild(d);
};

// Search bar on Home: filters the cards by industry or location. Decided cards stay gone.
Deck.search = (o, input, fields) => {
  const all = o.jobs.slice(), done = new Set(), decide = o.onDecide;
  const run = () => {
    const q = input.value.trim().toLowerCase();
    const list = all.filter(x => !done.has(x.id) && (!q || fields.some(f => String(x[f] || '').toLowerCase().includes(q))));
    const anyLeft = all.some(x => !done.has(x.id));
    Deck(Object.assign({}, o, {
      jobs: list,
      emptyText: q && anyLeft ? 'Nothing matches your search. Clear it, or try a different industry or location.' : o.emptyText,
      onDecide: (it, a) => { done.add(it.id); decide(it, a); }
    }));
  };
  input.addEventListener('input', run);
  run();
};

