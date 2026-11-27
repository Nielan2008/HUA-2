// Speurtocht voor kinderen: zoekopdrachten en meerkeuzevragen bij hotspots. Geen tijdsdruk (WCAG 2.2.1).
const $ = id => document.getElementById(id);

export function createQuiz({ getItems, t, onSeek, onEnd }) {
  const panel = $('quiz');
  let items = [], i = 0, score = 0, answered = false;

  function button(text, onClick) {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'btn';
    b.textContent = text;
    b.addEventListener('click', onClick);
    return b;
  }

  function show() {
    const q = items[i];
    answered = false;
    $('quiz-feedback').textContent = '';
    $('quiz-next').hidden = true;
    const opts = $('quiz-options');
    opts.replaceChildren();

    if (!q) { // einde
      $('quiz-progress').textContent = '';
      $('quiz-question').textContent = t('score', { score, total: items.length });
      opts.append(button(t('again'), start));
      return;
    }
    $('quiz-progress').textContent = t('question', { n: i + 1, total: items.length });
    $('quiz-question').textContent = q.question;
    onSeek(q.hotspot_id);

    if (q.type === 'find' || !q.options.length) {
      opts.append(button(t('found'), () => answer(true, null)), button(t('skipQ'), () => answer(false, null)));
    } else {
      q.options.forEach((text, n) => {
        const b = button(text, () => answer(n === q.correct_answer, b));
        opts.append(b);
      });
    }
    opts.querySelector('button')?.focus();
  }

  function answer(ok, btn) {
    if (answered) return;
    if (!ok && btn) { // fout bij meerkeuze: opnieuw proberen, zonder straf
      btn.disabled = true;
      $('quiz-feedback').textContent = t('wrong');
      return;
    }
    answered = true;
    if (ok) score++;
    btn?.classList.add('correct');
    $('quiz-feedback').textContent = ok ? items[i].feedback : '';
    $('quiz-next').hidden = false;
    $('quiz-next').focus();
  }

  function start() {
    items = getItems();
    i = 0; score = 0;
    panel.hidden = false;
    show();
  }

  function stop() {
    if (panel.hidden) return;
    panel.hidden = true;
    onEnd();
  }

  $('quiz-next').addEventListener('click', () => { i++; show(); });
  $('quiz-stop').addEventListener('click', stop);

  return { start, stop, get open() { return !panel.hidden; } };
}
