const { useState, useMemo, useEffect, useRef, useId } = React;

const MAX_BACKOFF_STEPS = 3;
const COLUMNS = [
  ['DO_ZROBIENIA', 'Do zrobienia'], ['W_TRAKCIE', 'W trakcie'], ['DO_WERYFIKACJI', 'Do weryfikacji'], ['ZAKONCZONE', 'Zakończone'],
];
const STATUS_LABEL = Object.fromEntries(COLUMNS.map(([id, label]) => [id, label]));
const PRIORITIES = { NISKI: 'Niski', SREDNI: 'Średni', WYSOKI: 'Wysoki', KRYTYCZNY: 'Krytyczny' };
const PRIORITY_REWARD = { NISKI: [50, 25], SREDNI: [100, 50], WYSOKI: [150, 75], KRYTYCZNY: [250, 125] };
const PRIORITY_KEYS = Object.keys(PRIORITIES);
const THEME_LABEL = { DEFAULT: 'Standardowy', BUSINESS: 'Biznesowy', FANTASY: 'Fantasy', SCIFI: 'Sci-Fi' };

const AVATARS = { crown: '👑', sword: '⚔️', rocket: '🚀', cpu: '🤖', shield: '🛡️' };
const Avatar = ({ name }) => <span>{AVATARS[name] || '👤'}</span>;
const Gold = ({ n }) => <span className="whitespace-nowrap">🪙 {n}</span>;

const BASE_THEME = { dark: false, header: 'bg-slate-800 text-white', page: 'bg-stone-100 text-gray-900 font-sans', card: 'bg-white border-gray-300 text-gray-900', inset: 'bg-gray-100 border-gray-300 text-gray-900', field: 'bg-white border-gray-400 text-gray-900', btn: 'bg-slate-700 hover:bg-slate-800 text-white', bar: 'bg-slate-600', muted: 'text-gray-600', line: 'border-gray-300' };
const BACKGROUNDS = {
  burgund: 'bg-gradient-to-br from-stone-800 via-rose-950 to-stone-900',
  las: 'bg-gradient-to-br from-stone-800 via-emerald-950 to-stone-900',
  mglawica: 'bg-gradient-to-br from-zinc-900 via-violet-950 to-zinc-950',
  blok: 'bg-gradient-to-br from-zinc-950 via-neutral-900 to-black',
};
const buildTheme = (key, bg) => {
  const base = BASE_THEME;
  return { ...base, key, page: bg ? `${BACKGROUNDS[bg]} text-gray-100 ${base.page.split(' ').pop()}` : base.page, panel: bg ? `${base.page} border-x border-t ${base.line} mt-4` : '' };
};

const nickClass = (cls, dark) => (cls ? cls.replace(/text-(\w+)-500/g, dark ? 'text-$1-300' : 'text-$1-800') : 'font-medium');
const getLevel = (xp) => Math.floor((Number(xp) || 0) / 100) + 1;
const getProgress = (xp) => (Number(xp) || 0) % 100;
const BUSINESS_ROLES = { Backend: 'Programista backend', UI: 'Specjalista UI/UX', QA: 'Tester oprogramowania', DB: 'Analityk baz danych' };
const getClass = (klasa, themeKey) => {
  const parts = (klasa || '').split(' | ');
  if (themeKey === 'BUSINESS') return BUSINESS_ROLES[(parts[0].match(/\((\w+)\)/) || [])[1]] || parts[0];
  return themeKey === 'SCIFI' ? parts[1] || parts[0] : parts[0];
};
const medal = (n) => ['🥇', '🥈', '🥉'][n - 1] || `${n}.`;
const fmtDate = (v) => (v ? new Date(String(v).replace(' ', 'T')).toLocaleDateString('pl-PL') : '');
const daysLeft = (termin) => {
  if (!termin) return null;
  const today = new Date(); today.setHours(0, 0, 0, 0);
  return Math.round((new Date(`${String(termin).slice(0, 10)}T00:00:00`) - today) / 86400000);
};
const deadlineLabel = (d) => (d < 0 ? `Po terminie (${-d} dni)` : d === 0 ? 'Termin: dziś' : d === 1 ? 'Termin: jutro' : `Za ${d} dni`);
const byUrgency = (a, b) =>
  PRIORITY_KEYS.indexOf(b.priorytet) - PRIORITY_KEYS.indexOf(a.priorytet) ||
  String(a.termin || '9999').localeCompare(String(b.termin || '9999')) || a.id_zadania - b.id_zadania;
const statValue = (a, stats) => Number(stats?.[a.metryka]) || 0;
const unlockedIds = (stats) => ACHIEVEMENTS.filter((a) => statValue(a, stats) >= a.prog).map((a) => a.id);
const NUMERIC = {
  uzytkownicy: ['id_uzytkownika'], gildie: ['id_gildii'],
  czlonkowie_gildii: ['id_czlonka', 'id_uzytkownika', 'id_gildii', 'punkty_xp', 'wirtualna_waluta'],
  zadania: ['id_zadania', 'id_gildii', 'utworzone_przez', 'nagroda_xp', 'nagroda_waluta', 'zarchiwizowane'],
  przypisanie_zadan: ['id_czlonka', 'id_zadania'], komentarze: ['id_komentarza', 'id_zadania', 'id_czlonka'],
};
const EMPTY = { ...Object.fromEntries(Object.keys(NUMERIC).map((k) => [k, []])), statystyki: {} };
const NO_NOTES = { lista: [], nieprzeczytane: 0 };

const BTN = 'rounded-sm px-3 py-1.5 text-sm disabled:opacity-50';
const INPUT = 'w-full px-2 py-1.5 border rounded-sm text-sm';

const LOGO_FILE = { DEFAULT: 'main', BUSINESS: 'business', FANTASY: 'fantasy', SCIFI: 'scifi' };
const LOGO_TEXT = { DEFAULT: 'text-white', BUSINESS: 'text-sky-300', FANTASY: 'text-amber-300', SCIFI: 'text-cyan-300' };
function Logo({ theme, big }) {
  return <img src={`${ASSET_BASE}/logo-${LOGO_FILE[theme] || 'main'}.svg`} alt="e-Gildia" className={big ? 'w-20' : 'w-9'} />;
}

function Bar({ t, pct }) {
  return <div className={`w-full h-2 rounded-sm ${t.dark ? 'bg-gray-700' : 'bg-gray-300'}`}><div className={`h-2 rounded-sm ${t.bar}`} style={{ width: `${Math.min(100, pct)}%` }} /></div>;
}

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
function Modal({ title, onClose, t, children, dirty = false }) {
  const titleId = useId();
  const box = useRef(null);
  const content = useRef(null);
  const closeRef = useRef(onClose);
  closeRef.current = onClose;
  const [confirming, setConfirming] = useState(false);
  const confirmingRef = useRef(false);
  confirmingRef.current = confirming;
  const dirtyRef = useRef(dirty);
  dirtyRef.current = dirty;

  const confirmBtn = useRef(null);
  const lastFocus = useRef(null);
  const requestClose = () => {
    if (confirmingRef.current) setConfirming(false);
    else if (dirtyRef.current) { lastFocus.current = document.activeElement; setConfirming(true); }
    else closeRef.current();
  };
  const requestCloseRef = useRef(requestClose);
  requestCloseRef.current = requestClose;

  useEffect(() => {
    if (confirming) confirmBtn.current?.focus();
    else if (lastFocus.current) { const el = lastFocus.current; lastFocus.current = null; if (document.contains(el)) el.focus(); }
  }, [confirming]);

  useEffect(() => {
    const opener = document.activeElement;
    const first = box.current.querySelector('[data-autofocus]') || content.current.querySelector('input:not([type=hidden]),textarea,select,button') || box.current;
    first.focus();
    document.body.style.overflow = 'hidden';
    const onKey = (e) => {
      if (e.key === 'Escape' && !e.defaultPrevented && !e.isComposing) { e.preventDefault(); requestCloseRef.current(); return; }
      if (e.key !== 'Tab') return;
      const items = [...box.current.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null || el === document.activeElement);
      if (!items.length) { e.preventDefault(); return; }
      const [head, tail] = [items[0], items[items.length - 1]];
      if (!box.current.contains(document.activeElement)) { e.preventDefault(); head.focus(); }
      else if (e.shiftKey && document.activeElement === head) { e.preventDefault(); tail.focus(); }
      else if (!e.shiftKey && document.activeElement === tail) { e.preventDefault(); head.focus(); }
    };
    document.addEventListener('keydown', onKey);
    return () => {
      document.removeEventListener('keydown', onKey);
      document.body.style.overflow = '';
      if (opener && opener !== document.body && document.contains(opener)) opener.focus();
    };
  }, []);

  return (
    <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto">
      <div ref={box} tabIndex={-1} role="dialog" aria-modal="true" aria-labelledby={titleId} className={`border rounded-sm w-full max-w-lg p-5 space-y-3 outline-none ${t.card}`}>
        <div className="flex justify-between items-center">
          <h3 id={titleId} className="font-bold text-lg">{title}</h3>
          <button onClick={requestClose} aria-label="Zamknij">✕</button>
        </div>
        {confirming && (
          <div role="alertdialog" aria-label="Niezapisane zmiany" className={`border rounded-sm p-3 text-sm space-y-2 ${t.inset}`}>
            <p>Masz niezapisane zmiany. Zamknąć okno bez zapisywania?</p>
            <div className="flex justify-end gap-2">
              <button type="button" ref={confirmBtn} onClick={() => setConfirming(false)} className={`${BTN} border`}>Wróć do edycji</button>
              <button type="button" onClick={() => closeRef.current()} className={`${BTN} bg-red-600 text-white`}>Zamknij bez zapisu</button>
            </div>
          </div>
        )}
        <div ref={content} className="space-y-3">{children}</div>
      </div>
    </div>
  );
}

function Toasts({ items }) {
  return (
    <div className="fixed bottom-4 right-4 z-[60] space-y-2" role="status">
      {items.map((n) => (
        <div key={n.id} className={`px-4 py-2 rounded-sm text-sm text-white shadow ${n.error ? 'bg-red-600' : 'bg-green-700'}`}>
          <b>{n.title}</b> {n.message}
        </div>
      ))}
    </div>
  );
}

function ResetForm({ t, onRequest, onSet, onDone, onBack }) {
  const [step, setStep] = useState(1);
  const [f, setF] = useState({ email: '', code: '', password: '', again: '' });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = async (e) => {
    e.preventDefault();
    setError('');
    if (step === 2 && f.password !== f.again) return setError('Hasła nie są takie same.');
    setBusy(true);
    const res = step === 1 ? await onRequest(f.email.trim()) : await onSet(f.code.trim(), f.password);
    setBusy(false);
    if (!res?.success) return;
    if (step === 1) setStep(2); else onDone(f.email.trim());
  };
  return (
    <form onSubmit={submit} className="p-6 space-y-3">
      <div className="flex gap-4 border-b pb-2"><b>Reset hasła</b></div>
      {step === 1 ? (
        <>
          <p className={`text-xs ${t.muted}`}>Podaj e-mail konta. Jeśli istnieje, wyślemy na niego jednorazowy kod (ważny 30 minut).</p>
          <input required type="email" placeholder="E-mail" value={f.email} onChange={set('email')} className={`${INPUT} ${t.field}`} />
          <button disabled={busy} className={`w-full ${BTN} ${t.btn}`}>{busy ? 'Wysyłam…' : 'Wyślij kod'}</button>
          <button type="button" onClick={() => setStep(2)} className="text-xs underline">Mam już kod</button>
        </>
      ) : (
        <>
          <p className={`text-xs ${t.muted}`}>Wpisz kod z wiadomości i ustaw nowe hasło. Przy lokalnej instalacji (bez serwera poczty) wiadomość trafia do pliku {MAIL_LOG_HINT}.</p>
          <input required placeholder="Kod (np. AB12C-D3E4F)" value={f.code} onChange={set('code')} autoComplete="one-time-code" className={`${INPUT} ${t.field}`} />
          <input required type="password" minLength={PASSWORD_MIN_LENGTH} placeholder={`Nowe hasło (min. ${PASSWORD_MIN_LENGTH} znaków)`} value={f.password} onChange={set('password')} autoComplete="new-password" className={`${INPUT} ${t.field}`} />
          <input required type="password" placeholder="Powtórz nowe hasło" value={f.again} onChange={set('again')} autoComplete="new-password" className={`${INPUT} ${t.field}`} />
          {error && <p role="alert" className="text-xs text-red-600">{error}</p>}
          <button disabled={busy} className={`w-full ${BTN} ${t.btn}`}>{busy ? 'Zapisuję…' : 'Ustaw nowe hasło'}</button>
          <button type="button" onClick={() => setStep(1)} className="text-xs underline">Wyślij kod ponownie</button>
        </>
      )}
      <button type="button" onClick={onBack} className="block text-xs underline">Wróć do logowania</button>
    </form>
  );
}

function AuthScreen({ t, onSubmit, onRequestReset, onSetPassword, testAccounts = [] }) {
  const [mode, setMode] = useState('login');
  const [f, setF] = useState({ username: '', email: '', password: '', fantasy: FANTASY_CLASSES[0], scifi: SCIFI_CLASSES[0] });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const login = mode === 'login';
  return (
    <div className={`min-h-screen flex items-center justify-center p-4 ${t.page}`}>
      <div className={`w-full max-w-3xl border rounded-sm grid md:grid-cols-2 ${t.card}`}>
        {mode === 'reset' ? <ResetForm t={t} onRequest={onRequestReset} onSet={onSetPassword} onBack={() => setMode('login')} onDone={(email) => { setF({ ...f, email, password: '' }); setMode('login'); }} /> : (
        <form onSubmit={(e) => { e.preventDefault(); onSubmit(mode, f); }} className="p-6 space-y-3">
          <div className="flex gap-4 border-b pb-2">
            <button type="button" onClick={() => setMode('login')} className={login ? 'font-bold' : 'opacity-60'}>Logowanie</button>
            <button type="button" onClick={() => setMode('register')} className={login ? 'opacity-60' : 'font-bold'}>Rejestracja</button>
          </div>
          {!login && <input required placeholder="Nazwa użytkownika" value={f.username} onChange={set('username')} className={`${INPUT} ${t.field}`} />}
          <input required type={login ? 'text' : 'email'} placeholder={login ? 'Login lub e-mail' : 'E-mail'} value={f.email} onChange={set('email')} className={`${INPUT} ${t.field}`} />
          <input required type="password" minLength={login ? undefined : PASSWORD_MIN_LENGTH} placeholder={login ? 'Hasło' : `Hasło (min. ${PASSWORD_MIN_LENGTH} znaków)`} value={f.password} onChange={set('password')} autoComplete={login ? 'current-password' : 'new-password'} className={`${INPUT} ${t.field}`} />
          {!login && (
            <>
              <select aria-label="Klasa fantasy" value={f.fantasy} onChange={set('fantasy')} className={`${INPUT} ${t.field}`}>{FANTASY_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
              <select aria-label="Klasa sci-fi" value={f.scifi} onChange={set('scifi')} className={`${INPUT} ${t.field}`}>{SCIFI_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
            </>
          )}
          <button className={`w-full ${BTN} ${t.btn}`}>{login ? 'Zaloguj się' : 'Zarejestruj się'}</button>
          {login && <button type="button" onClick={() => setMode('reset')} className="block text-xs underline">Nie pamiętasz hasła?</button>}
          <p className={`md:hidden text-xs text-center ${t.muted}`}>e-Gildia · wersja {APP_VERSION}</p>
          {login && testAccounts.length > 0 && (
            <div className="text-xs pt-2 space-y-1">
              <div className="font-semibold">Konta testowe (kliknij):</div>
              {testAccounts.map(([l, p, r]) => (
                <button type="button" key={l} onClick={() => setF({ ...f, email: l, password: p })} className="block underline">{l} / {p} ({r})</button>
              ))}
            </div>
          )}
        </form>
        )}
        <aside className={`hidden md:flex flex-col items-center justify-center text-center gap-3 p-8 border-l ${t.inset}`}>
          <Logo theme="DEFAULT" big />
          <h1 className="font-pixel font-bold text-3xl">e-Gildia</h1>
          <p className={`text-sm ${t.muted}`}>Praca inżynierska Marceli Budny</p>
          <p className={`text-xs ${t.muted}`}>Wersja {APP_VERSION}</p>
        </aside>
      </div>
    </div>
  );
}

const ROLE_LABEL = { MISTRZ_GRY: 'Mistrz Gry', GRACZ: 'Gracz' };
const TABS = [['kanban', 'Tablica'], ['guild', 'Gildia'], ['ranking', 'Ranking'], ['shop', 'Sklep'], ['profile', 'Profil']];

const NOTE_ICON = { PRZYPISANIE: '📌', ZATWIERDZENIE: '✅', TERMIN: '⏰', SEZON: '🏆', ODZNAKA: '🏅' };
const fmtTime = (v) => (v ? new Date(String(v).replace(' ', 'T')).toLocaleString('pl-PL', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '');

function NotificationBell({ t, notes, onOpen, onReadAll }) {
  const [open, setOpen] = useState(false);
  const [side, setSide] = useState('right');
  const box = useRef(null);
  const toggle = () => {
    if (!open) setSide((box.current?.getBoundingClientRect().right ?? 999) < 340 ? 'left' : 'right');
    setOpen(!open);
  };
  useEffect(() => {
    if (!open) return undefined;
    const close = (e) => { if (e.type === 'keydown' ? e.key === 'Escape' : !box.current?.contains(e.target)) setOpen(false); };
    document.addEventListener('mousedown', close);
    document.addEventListener('keydown', close);
    return () => { document.removeEventListener('mousedown', close); document.removeEventListener('keydown', close); };
  }, [open]);
  const unread = notes.nieprzeczytane;
  return (
    <div ref={box} className="relative">
      <button onClick={toggle} aria-expanded={open} aria-label={`Powiadomienia${unread ? `: ${unread} nowych` : ''}`} className="relative px-1">
        🔔{unread > 0 && <span className="absolute -top-1.5 -right-2 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-600 text-white text-[10px] leading-[1.1rem] text-center">{unread > 9 ? '9+' : unread}</span>}
      </button>
      {open && (
        <div role="dialog" aria-label="Powiadomienia" className={`absolute ${side === 'left' ? 'left-0' : 'right-0'} mt-2 w-80 max-w-[85vw] border rounded-sm shadow-lg z-40 text-sm ${t.card}`}>
          <div className={`flex justify-between items-center px-3 py-2 border-b ${t.line}`}>
            <b>Powiadomienia</b>
            <button onClick={onReadAll} disabled={unread === 0} className="text-xs underline disabled:opacity-40">Oznacz wszystkie</button>
          </div>
          <ul className="max-h-80 overflow-y-auto">
            {notes.lista.length === 0 && <li className={`px-3 py-4 text-center ${t.muted}`}>Brak powiadomień.</li>}
            {notes.lista.map((n) => (
              <li key={n.id_powiadomienia} className={`border-b ${t.line}`}>
                <button onClick={() => { setOpen(false); onOpen(n); }} className={`w-full text-left px-3 py-2 flex gap-2 hover:bg-black/5 ${Number(n.przeczytane) ? 'opacity-70' : 'font-semibold'}`}>
                  <span aria-hidden="true">{NOTE_ICON[n.typ] || '•'}</span>
                  <span className="flex-1 min-w-0"><span className="block">{n.tresc}</span><span className={`block text-xs font-normal ${t.muted}`}>{fmtTime(n.data)}</span></span>
                  {!Number(n.przeczytane) && <span className="w-2 h-2 mt-1.5 rounded-full bg-red-600 shrink-0" aria-label="nowe" />}
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
}

function Header({ t, tab, setTab, guild, member, user, onLogout, notes, onOpenNote, onReadAll, onRefresh, refreshing }) {
  return (
    <header className={t.header}>
      <div className="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center gap-x-5 gap-y-1">
        <button onClick={() => setTab('kanban')} className="flex items-center gap-2">
          <Logo theme={t.key} />
          <span className={`font-pixel font-bold text-xl ${LOGO_TEXT[t.key] || LOGO_TEXT.DEFAULT}`}>e-Gildia</span>
        </button>
        <nav className="flex gap-4 text-sm">
          {TABS.map(([id, label]) => (
            <button key={id} onClick={() => setTab(id)} className={tab === id ? 'underline underline-offset-4 font-semibold' : 'opacity-80 hover:opacity-100'}>{label}</button>
          ))}
        </nav>
        {member && (
          <div className="flex flex-wrap items-center gap-x-4 gap-y-0.5 text-sm md:ml-auto md:pl-4 md:border-l border-white/30">
            {guild && <span><Avatar name={guild.avatar_gildii} /> {guild.nazwa}</span>}
            <span>Klasa: <b>{getClass(member.klasa_postaci, t.key)}</b></span>
            <span>Poziom: <b>{getLevel(member.punkty_xp)}</b></span>
            <span>Złoto: <b><Gold n={member.wirtualna_waluta} /></b></span>
          </div>
        )}
        <div className={`flex items-center gap-4 text-sm ${member ? '' : 'ml-auto'}`}>
          <button onClick={onRefresh} disabled={refreshing} title="Odśwież dane" aria-label="Odśwież dane" className={`px-1 ${refreshing ? 'animate-spin' : ''}`}>↻</button>
          <NotificationBell t={t} notes={notes} onOpen={onOpenNote} onReadAll={onReadAll} />
          <span className={`${member?.ramka_profilu || ''} rounded-full px-2`}><Avatar name={member?.avatar_ikona} /> {user?.nazwa_uzytkownika}</span>
          <button onClick={onLogout} className="underline">Wyloguj</button>
        </div>
      </div>
    </header>
  );
}

function TaskModal({ t, task, members, initialAssignments, onClose, onSubmit, onGenerate, onThemeChange }) {
  const [f, setF] = useState(task ? {
    title: task.tytul, basic: task.opis_podstawowy || '', ai: '', theme: 'FANTASY', xp: task.nagroda_xp, gold: task.nagroda_waluta,
    termin: task.termin ? String(task.termin).slice(0, 10) : '', priorytet: task.priorytet, assignments: initialAssignments,
  } : { title: '', basic: '', ai: '', theme: 'FANTASY', xp: 100, gold: 50, termin: '', priorytet: 'SREDNI', assignments: [] });
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState('');
  const [initial] = useState(() => JSON.stringify(f));
  const set = (k, v) => setF((p) => ({ ...p, [k]: v }));
  const field = `${INPUT} ${t.field}`;
  const patchAssign = (i, p) => set('assignments', f.assignments.map((a, j) => (j === i ? { ...a, ...p } : a)));

  const generate = async () => {
    setBusy(true);
    const res = await onGenerate({ tytul: f.title.trim(), opis: f.basic.trim(), theme: f.theme });
    setBusy(false);
    if (res?.success) { set('ai', res.text); setNote(res.source === 'llm' ? 'Opis wygenerowany przez AI.' : res.note); }
  };

  return (
    <Modal title={task ? 'Edytuj zadanie' : 'Nowe zadanie'} onClose={onClose} t={t} dirty={JSON.stringify(f) !== initial}>
      <form onSubmit={(e) => { e.preventDefault(); onSubmit(f); }} className="space-y-3">
        <input required data-autofocus placeholder="Tytuł zadania" value={f.title} onChange={(e) => set('title', e.target.value)} className={field} />
        <textarea rows={2} placeholder="Opis techniczny" value={f.basic} onChange={(e) => set('basic', e.target.value)} className={field} />
        {!task && (
          <div className={`p-2 border rounded-sm space-y-2 ${t.inset}`}>
            <div className="flex gap-2">
              <select aria-label="Klimat zadania" value={f.theme} onChange={(e) => { set('theme', e.target.value); onThemeChange(e.target.value); }} className={`${field} flex-1`}>
                {Object.entries(THEME_LABEL).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
              </select>
              <button type="button" onClick={generate} disabled={busy || !f.title.trim()} className={`${BTN} border ${t.field}`}>{busy ? 'Generuję…' : 'Generuj AI'}</button>
            </div>
            <textarea rows={3} placeholder={f.theme === 'BUSINESS' ? 'Opis biznesowy (kontekst, cel, oczekiwany rezultat)' : 'Opis fabularny'} value={f.ai} onChange={(e) => set('ai', e.target.value)} className={`${field} italic`} />
            {note && <p className={`text-xs ${t.muted}`}>{note}</p>}
          </div>
        )}
        <div className="grid grid-cols-2 gap-2">
          <label className="text-xs">Termin<input type="date" value={f.termin} onChange={(e) => set('termin', e.target.value)} className={field} /></label>
          <label className="text-xs">Priorytet
            <select value={f.priorytet} onChange={(e) => setF((p) => ({ ...p, priorytet: e.target.value, ...(task ? {} : { xp: PRIORITY_REWARD[e.target.value][0], gold: PRIORITY_REWARD[e.target.value][1] }) }))} className={field}>
              {PRIORITY_KEYS.map((p) => <option key={p} value={p}>{PRIORITIES[p]}</option>)}
            </select>
          </label>
          <label className="text-xs">Nagroda XP<input type="number" min="0" value={f.xp} onChange={(e) => set('xp', e.target.value)} className={field} /></label>
          <label className="text-xs">Nagroda złota<input type="number" min="0" value={f.gold} onChange={(e) => set('gold', e.target.value)} className={field} /></label>
        </div>
        {f.termin && <p className={`text-xs ${t.muted}`}>Oddanie do końca terminu daje +{ON_TIME_BONUS_PERCENT}% XP i złota.</p>}
        <div className="space-y-1">
          <div className="flex justify-between text-xs font-semibold">
            Przypisani członkowie
            <button type="button" className="underline" onClick={() => set('assignments', [...f.assignments, { id_czlonka: members[0]?.id_czlonka, czynnosc: '', status_zad: 'DO_ZROBIENIA' }])}>+ dodaj</button>
          </div>
          {f.assignments.map((a, i) => (
            <div key={i} className="flex gap-1">
              <select aria-label="Członek" value={a.id_czlonka} onChange={(e) => patchAssign(i, { id_czlonka: Number(e.target.value) })} className={`${field} w-1/3`}>
                {members.map((m) => <option key={m.id_czlonka} value={m.id_czlonka}>{m.user?.nazwa_uzytkownika}</option>)}
              </select>
              <input placeholder="Obowiązek" value={a.czynnosc} onChange={(e) => patchAssign(i, { czynnosc: e.target.value })} className={field} />
              <button type="button" aria-label="Usuń obowiązek" onClick={() => set('assignments', f.assignments.filter((_, j) => j !== i))}>✕</button>
            </div>
          ))}
        </div>
        <button className={`w-full ${BTN} ${t.btn}`}>{task ? 'Zapisz zmiany' : 'Dodaj zadanie'}</button>
      </form>
    </Modal>
  );
}

function TaskDetail({ t, task, assigns, membersById, comments, me, isGM, onClose, onAdd, onDelete }) {
  const [text, setText] = useState('');
  const archived = !!task.zarchiwizowane;
  const submit = async (e) => {
    e.preventDefault();
    if (text.trim() && (await onAdd(task.id_zadania, text.trim()))) setText('');
  };
  return (
    <Modal title={task.tytul} onClose={onClose} t={t}>
      <p className="text-xs">{STATUS_LABEL[task.status]}{archived ? ' (archiwum)' : ''} · priorytet: {PRIORITIES[task.priorytet]} · {task.termin ? `termin: ${fmtDate(task.termin)}` : 'bez terminu'} · {task.nagroda_xp} XP · <Gold n={task.nagroda_waluta} /></p>
      {task.opis_fabularny_ai && <p className={`italic text-sm ${t.muted}`}>{task.opis_fabularny_ai}</p>}
      {task.opis_podstawowy && <p className="text-sm whitespace-pre-wrap">{task.opis_podstawowy}</p>}
      {assigns.map((a) => (
        <p key={a.id_czlonka} className="text-xs"><b>{membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika}</b>: {a.czynnosc} ({STATUS_LABEL[a.status_zad]})</p>
      ))}
      <h4 className="font-semibold border-t pt-2">Komentarze ({comments.length})</h4>
      <ul className="space-y-2 max-h-52 overflow-y-auto">
        {comments.map((c) => {
          const author = membersById.get(c.id_czlonka);
          return (
            <li key={c.id_komentarza} className={`border rounded-sm p-2 text-sm ${t.inset}`}>
              <div className="text-xs flex justify-between">
                <span><b>{author?.user?.nazwa_uzytkownika || 'Były członek'}</b> · {fmtDate(c.data_utworzenia)}</span>
                {!archived && (isGM || c.id_czlonka === me?.id_czlonka) && <button className="underline" onClick={() => onDelete(c.id_komentarza)}>Usuń</button>}
              </div>
              {c.tresc}
            </li>
          );
        })}
      </ul>
      {archived ? <p className={`text-xs ${t.muted}`}>Zadanie w archiwum, komentarze zamknięte.</p> : (
        <form onSubmit={submit} className="flex gap-2">
          <textarea rows={2} maxLength={1000} placeholder="Napisz komentarz…" value={text} onChange={(e) => setText(e.target.value)} className={`${INPUT} ${t.field}`} />
          <button className={`${BTN} ${t.btn}`} disabled={!text.trim()}>Wyślij</button>
        </form>
      )}
    </Modal>
  );
}

function TaskCard({ task, assigns, membersById, me, isGM, t, comments, onOpen, onDragStart, onEdit, onDelete, onSubtask, onPickTheme, onArchive, onMove }) {
  const done = task.status === 'ZAKONCZONE';
  const d = done ? null : daysLeft(task.termin);
  const finished = assigns.filter((a) => a.status_zad === 'ZAKONCZONE').length;
  return (
    <div draggable={!done} onDragStart={onDragStart} onClick={(e) => { if (!e.target.closest('select, button')) onPickTheme(task.theme || 'DEFAULT'); }}
      className={`p-3 border rounded-sm space-y-2 ${done ? '' : 'cursor-grab'} ${d !== null && d < 0 ? 'border-l-4 border-l-red-600' : ''} ${t.inset}`}>
      <div className="flex justify-between gap-2">
        <button onClick={() => onOpen(task.id_zadania)} className="font-semibold text-sm text-left underline">{task.tytul}</button>
        {isGM && (
          <span className="shrink-0 space-x-1">
            {!done && <button aria-label="Edytuj" onClick={() => onEdit(task)}>Edytuj</button>}
            <button aria-label="Usuń" onClick={() => onDelete(task)}>Usuń</button>
          </span>
        )}
      </div>
      {task.opis_fabularny_ai && <p className={`text-xs italic ${t.muted}`}>{task.opis_fabularny_ai}</p>}
      <div className="text-xs flex flex-wrap gap-x-3">
        <span>{task.nagroda_xp} XP</span><Gold n={task.nagroda_waluta} />
        {task.priorytet !== 'SREDNI' && <span>Priorytet: {PRIORITIES[task.priorytet]}</span>}
        {d !== null && <span className={d < 0 ? 'text-red-600 font-semibold' : ''}>{deadlineLabel(d)}</span>}
        <button onClick={() => onOpen(task.id_zadania)}>Komentarze: {comments}</button>
        {assigns.length > 0 && <span>{finished}/{assigns.length} gotowe</span>}
      </div>
      {assigns.map((a) => {
        const m = membersById.get(a.id_czlonka);
        return (
          <div key={a.id_czlonka} className={`text-xs border rounded-sm p-1.5 ${t.card}`}>
            <div className="flex justify-between gap-1">
              <b className={nickClass(m?.kolor_nicku, t.dark)}>{m?.user?.nazwa_uzytkownika}</b>
              <select aria-label={`Status: ${m?.user?.nazwa_uzytkownika}`} value={a.status_zad} disabled={done || (!isGM && me?.id_czlonka !== a.id_czlonka)}
                onChange={(e) => onSubtask(a.id_czlonka, task.id_zadania, e.target.value)} className={`border rounded-sm ${t.field}`}>
                <option value="DO_ZROBIENIA">Do zrobienia</option><option value="W_TRAKCIE">W trakcie</option><option value="ZAKONCZONE">Zakończone</option>
              </select>
            </div>
            {a.czynnosc}
          </div>
        );
      })}
      {!done && (
        <select aria-label={`Przenieś zadanie: ${task.tytul}`} value="" onChange={(e) => e.target.value && onMove(task.id_zadania, e.target.value)} className={`w-full text-xs border rounded-sm py-0.5 ${t.field}`}>
          <option value="">Przenieś do…</option>
          {COLUMNS.filter(([id]) => id !== task.status && (id !== 'ZAKONCZONE' || isGM)).map(([id, label]) => <option key={id} value={id}>{label}</option>)}
        </select>
      )}
      {done && isGM && <button onClick={() => onArchive(task.id_zadania)} className="text-xs underline">Do archiwum</button>}
    </div>
  );
}

const NO_FILTERS = { q: '', who: 'all', prio: 'all', due: 'all' };

const makeMatcher = (f, assignsByTask, membersById, me) => (x) => {
  const assigns = assignsByTask.get(x.id_zadania) || [];
  const q = f.q.trim().toLowerCase();
  if (q) {
    const people = assigns.map((a) => membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika || '').join(' ');
    const hay = [x.tytul, x.opis_podstawowy, x.opis_fabularny_ai, people, ...assigns.map((a) => a.czynnosc)].join(' ').toLowerCase();
    if (!hay.includes(q)) return false;
  }
  if (f.who === 'mine' && !assigns.some((a) => a.id_czlonka === me?.id_czlonka)) return false;
  if (f.who === 'none' && assigns.length > 0) return false;
  if (!['all', 'mine', 'none'].includes(f.who) && !assigns.some((a) => a.id_czlonka === Number(f.who))) return false;
  if (f.prio !== 'all' && x.priorytet !== f.prio) return false;
  if (f.due !== 'all') {
    const d = x.status === 'ZAKONCZONE' ? null : daysLeft(x.termin);
    if (f.due === 'overdue' && !(d !== null && d < 0)) return false;
    if (f.due === 'week' && !(d !== null && d >= 0 && d <= 7)) return false;
    if (f.due === 'none' && x.termin) return false;
  }
  return true;
};

function KanbanBoard({ t, guild, tasksByStatus, archived, assignsByTask, membersById, me, isGM, commentsByTask, handlers }) {
  const [dragged, setDragged] = useState(null);
  const [view, setView] = useState('board');
  const [flt, setFlt] = useState(NO_FILTERS);
  const setF = (k) => (e) => setFlt({ ...flt, [k]: e.target.value });
  const active = JSON.stringify(flt) !== JSON.stringify(NO_FILTERS);
  const matches = makeMatcher(flt, assignsByTask, membersById, me);
  const shown = Object.fromEntries(COLUMNS.map(([id]) => [id, tasksByStatus[id].filter(matches)]));
  const total = COLUMNS.reduce((n, [id]) => n + tasksByStatus[id].length, 0);
  const found = COLUMNS.reduce((n, [id]) => n + shown[id].length, 0);
  const archivedShown = archived.filter(matches);
  const field = `${INPUT} ${t.field} !w-auto`;
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-3">
        <h2 className="text-xl font-bold flex-1">{view === 'board' ? 'Tablica zadań' : 'Archiwum'} – {guild?.nazwa}</h2>
        <button onClick={() => setView(view === 'board' ? 'archive' : 'board')} className={`${BTN} border`}>{view === 'board' ? `Archiwum (${archived.length})` : 'Tablica'}</button>
        {isGM && <button onClick={handlers.onNew} className={`${BTN} ${t.btn}`}>+ Nowe zadanie</button>}
      </div>
      <div role="search" className="flex flex-wrap items-center gap-2 text-sm">
        <input type="search" aria-label="Szukaj zadań" placeholder="Szukaj: tytuł, opis, osoba…" value={flt.q} onChange={setF('q')} className={`${field} flex-1 min-w-[12rem]`} />
        <select aria-label="Filtr: osoba" value={flt.who} onChange={setF('who')} className={field}>
          <option value="all">Wszyscy</option><option value="mine">Moje zadania</option><option value="none">Bez przypisań</option>
          {[...membersById.values()].map((m) => <option key={m.id_czlonka} value={m.id_czlonka}>{m.user?.nazwa_uzytkownika}</option>)}
        </select>
        <select aria-label="Filtr: priorytet" value={flt.prio} onChange={setF('prio')} className={field}>
          <option value="all">Każdy priorytet</option>{PRIORITY_KEYS.map((k) => <option key={k} value={k}>{PRIORITIES[k]}</option>)}
        </select>
        <select aria-label="Filtr: termin" value={flt.due} onChange={setF('due')} className={field}>
          <option value="all">Każdy termin</option><option value="overdue">Po terminie</option><option value="week">W ciągu 7 dni</option><option value="none">Bez terminu</option>
        </select>
        {active && <button onClick={() => setFlt(NO_FILTERS)} className="underline">Wyczyść filtry</button>}
        {active && <span className={`text-xs ${t.muted}`} role="status">{view === 'board' ? `Pokazano ${found} z ${total}` : `Pokazano ${archivedShown.length} z ${archived.length}`}</span>}
      </div>
      {view === 'archive' ? (
        <div className="grid md:grid-cols-3 gap-3">
          {archivedShown.length === 0 && <p className={`text-sm border rounded-sm p-3 ${t.card}`}>{archived.length === 0 ? 'Archiwum jest puste.' : 'Żadne zadanie nie pasuje do filtrów.'}</p>}
          {archivedShown.map((x) => (
            <div key={x.id_zadania} className={`border rounded-sm p-3 text-sm space-y-1 ${t.card}`}>
              <button onClick={() => handlers.onOpen(x.id_zadania)} className="font-semibold underline">{x.tytul}</button>
              <div className="text-xs">{x.nagroda_xp} XP · <Gold n={x.nagroda_waluta} /> · zakończono {fmtDate(x.data_zakonczenia)}</div>
              <div className={`text-xs ${t.muted}`}>{(assignsByTask.get(x.id_zadania) || []).map((a) => membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika).join(', ')}</div>
            </div>
          ))}
        </div>
      ) : (
        <div className="grid md:grid-cols-4 gap-3">
          {COLUMNS.map(([id, label]) => (
            <div key={id} onDragOver={(e) => e.preventDefault()} onDrop={(e) => { e.preventDefault(); if (dragged) handlers.onMove(dragged, id); setDragged(null); }}
              className={`border rounded-sm p-3 min-h-[50vh] space-y-3 ${t.card}`}>
              <div className="font-semibold text-sm flex justify-between">{label}<span>{active ? `${shown[id].length}/${tasksByStatus[id].length}` : tasksByStatus[id].length}</span></div>
              {id === 'ZAKONCZONE' && isGM && tasksByStatus[id].length > 1 && <button onClick={handlers.onArchiveAll} className="text-xs underline">Archiwizuj wszystkie</button>}
              {shown[id].map((x) => (
                <TaskCard key={x.id_zadania} task={x} assigns={assignsByTask.get(x.id_zadania) || []} membersById={membersById} me={me} isGM={isGM} t={t}
                  comments={(commentsByTask.get(x.id_zadania) || []).length} onDragStart={() => setDragged(x.id_zadania)} {...handlers} />
              ))}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

const Section = ({ t, title, right, center, children }) => (
  <section className="space-y-2">
    <div className={`flex items-baseline border-b pb-1 ${center ? 'justify-center' : 'justify-between'} ${t.line}`}>
      <h2 className="font-bold">{title}</h2>
      {right}
    </div>
    {children}
  </section>
);

const SideMenu = ({ t, items, value, onPick }) => (
  <nav className={`flex md:flex-col flex-wrap gap-x-4 gap-y-1 md:border-r md:pr-4 text-sm ${t.line}`}>
    {items.map(([id, label, extra]) => (
      <button key={id} onClick={() => onPick(id)} className={`text-left ${value === id ? 'font-bold underline underline-offset-4' : 'opacity-75 hover:opacity-100'}`}>{label}{extra}</button>
    ))}
  </nav>
);

function GuildTab({ t, themeKey, guilds, myGuildIds, currentGuildId, currentGuild, members, ranking, rivalGap, me, isGM, on }) {
  const [name, setName] = useState('');
  const [desc, setDesc] = useState('');
  const [creating, setCreating] = useState(false);
  const [code, setCode] = useState('');
  const [copied, setCopied] = useState(false);
  const [sureCode, setSureCode] = useState(false);
  const [sureLeave, setSureLeave] = useState(false);
  const [sureRemove, setSureRemove] = useState(null);
  const masters = members.filter((m) => m.rola === 'MISTRZ_GRY').length;
  const soleMaster = (m) => m.rola === 'MISTRZ_GRY' && masters <= 1 && members.length > 1;
  const cannotLeave = me ? soleMaster(me) : false;
  const copyCode = async () => {
    try { await navigator.clipboard.writeText(currentGuild.kod_zaproszenia); setCopied(true); setTimeout(() => setCopied(false), 2000); } catch (e) { }
  };
  return (
    <div className="grid md:grid-cols-[13rem_1fr] gap-6">
      <aside className="space-y-3">
        <h2 className="font-bold">Gildie</h2>
        <ul className="space-y-1 text-sm">
          {guilds.length === 0 && <li className={t.muted}>Nie należysz jeszcze do żadnej gildii.</li>}
          {guilds.map((g) => (
            <li key={g.id_gildii}>
              <button onClick={() => on.enter(g.id_gildii)} className={currentGuildId === g.id_gildii ? 'font-bold underline underline-offset-4' : 'opacity-75 hover:opacity-100'}><Avatar name={g.avatar_gildii} /> {g.nazwa}</button>
            </li>
          ))}
        </ul>
        <form className="space-y-1" onSubmit={async (e) => { e.preventDefault(); const res = await on.join(code.trim()); if (res?.success) setCode(''); }}>
          <label className="text-xs font-semibold" htmlFor="kod-gildii">Dołącz kodem zaproszenia</label>
          <div className="flex gap-1">
            <input id="kod-gildii" required maxLength={20} placeholder="XXXX-XXXX" value={code} onChange={(e) => setCode(e.target.value.toUpperCase())} autoComplete="off" className={`${INPUT} ${t.field} uppercase`} />
            <button className={`${BTN} ${t.btn}`}>Dołącz</button>
          </div>
          <p className={`text-xs ${t.muted}`}>Kod dostaniesz od Mistrza Gry gildii.</p>
        </form>
        <button onClick={() => setCreating(!creating)} className="text-sm underline">{creating ? 'Anuluj' : '+ Załóż gildię'}</button>
        {creating && (
          <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); on.create(name.trim(), desc.trim()); setName(''); setDesc(''); setCreating(false); }}>
            <input required placeholder="Nazwa gildii" value={name} onChange={(e) => setName(e.target.value)} className={`${INPUT} ${t.field}`} />
            <textarea rows={2} placeholder="Opis" value={desc} onChange={(e) => setDesc(e.target.value)} className={`${INPUT} ${t.field}`} />
            <button className={`${BTN} ${t.btn}`}>Utwórz gildię</button>
          </form>
        )}
      </aside>

      <div className="space-y-6 min-w-0">
        <div className="flex flex-wrap items-start justify-between gap-2">
          <div>
            <h1 className="text-2xl font-bold">{currentGuild ? <><Avatar name={currentGuild.avatar_gildii} /> {currentGuild.nazwa}</> : 'Nie należysz do żadnej gildii'}</h1>
            {currentGuild?.opis && <p className={`text-sm ${t.muted}`}>{currentGuild.opis}</p>}
            {isGM && currentGuild?.kod_zaproszenia && (
              <div className={`mt-2 text-sm flex flex-wrap items-center gap-x-3 gap-y-1 border rounded-sm px-3 py-2 ${t.inset}`}>
                <span>Kod zaproszenia: <b className="font-mono tracking-wider select-all">{currentGuild.kod_zaproszenia}</b></span>
                <button onClick={copyCode} className="underline">{copied ? 'Skopiowano' : 'Kopiuj'}</button>
                {sureCode
                  ? <span>Stary kod przestanie działać. <button onClick={() => { setSureCode(false); on.newCode(currentGuild.id_gildii); }} className="underline text-red-600">Wygeneruj</button> <button onClick={() => setSureCode(false)} className="underline">Anuluj</button></span>
                  : <button onClick={() => setSureCode(true)} className="underline">Nowy kod</button>}
              </div>
            )}
          </div>
          {currentGuildId && (sureLeave
            ? <span className="text-sm">Stracisz tu punkty i złoto. <button onClick={() => { setSureLeave(false); on.leave(currentGuildId); }} className="underline text-red-600">Opuść</button> <button onClick={() => setSureLeave(false)} className="underline">Anuluj</button></span>
            : <button onClick={() => setSureLeave(true)} disabled={cannotLeave} title={cannotLeave ? 'Jesteś ostatnim Mistrzem Gry' : undefined} className="text-sm underline text-red-600 disabled:opacity-40 disabled:no-underline">Opuść gildię</button>)}
        </div>
        {cannotLeave && <p role="note" className={`text-sm ${t.muted}`}>Jesteś ostatnim Mistrzem Gry tej gildii. Nadaj rolę Mistrza Gry innemu członkowi, aby ją opuścić.</p>}

        {currentGuild && (
          <Section t={t} title={`Członkowie (${members.length})`}>
            <ul>
              {members.map((m) => (
                <li key={m.id_czlonka} className={`py-2 flex flex-wrap items-center gap-x-4 gap-y-1 border-b text-sm ${t.line}`}>
                  <div className="flex-1 min-w-[11rem]">
                    <span className={`${nickClass(m.kolor_nicku, t.dark)} ${m.ramka_profilu || ''} rounded-full px-1`}><Avatar name={m.avatar_ikona} /> {m.user?.nazwa_uzytkownika}</span>
                    {m.tytul_kosmetyczny && <span className={`text-xs italic ml-2 ${t.muted}`}>« {m.tytul_kosmetyczny} »</span>}
                    <div className={`text-xs ${t.muted}`}>{getClass(m.klasa_postaci, themeKey)} · poziom {getLevel(m.punkty_xp)}</div>
                  </div>
                  {isGM ? (
                    <select aria-label={`Rola: ${m.user?.nazwa_uzytkownika}`} value={m.rola} onChange={(e) => on.role(m.id_czlonka, e.target.value)} className={`border rounded-sm ${t.field}`}>
                      <option value="GRACZ" disabled={soleMaster(m)}>GRACZ</option><option value="MISTRZ_GRY">MISTRZ_GRY</option>
                    </select>
                  ) : <span>{m.rola}</span>}
                  <Gold n={m.wirtualna_waluta} />
                  {isGM && m.id_czlonka !== me?.id_czlonka && (sureRemove === m.id_czlonka
                    ? <span>Usunąć? <button onClick={() => { setSureRemove(null); on.remove(m.id_czlonka); }} className="underline text-red-600">Tak</button> <button onClick={() => setSureRemove(null)} className="underline">Nie</button></span>
                    : <button aria-label={`Usuń członka ${m.user?.nazwa_uzytkownika}`} className="underline text-red-600" onClick={() => setSureRemove(m.id_czlonka)}>Usuń</button>)}
                </li>
              ))}
            </ul>
          </Section>
        )}

        {ranking.length > 0 && (
          <Section t={t} title="Ranking (XP)">
            <ol className="text-sm space-y-0.5">
              {ranking.map((m, i) => <li key={m.id_czlonka} className={m.id_czlonka === me?.id_czlonka ? 'font-bold' : ''}>{medal(i + 1)} {m.user?.nazwa_uzytkownika}: poziom {getLevel(m.punkty_xp)}, {m.punkty_xp} XP</li>)}
            </ol>
            {rivalGap > 0 && <p className={`text-xs ${t.muted}`}>Do wyższego miejsca w gildii brakuje Ci {rivalGap} XP.</p>}
          </Section>
        )}
      </div>
    </div>
  );
}

const EQUIP_FIELD = { kolor: 'kolor_nicku', avatar: 'avatar_ikona', ramka: 'ramka_profilu', tytul: 'tytul_kosmetyczny' };
const isEquipped = (r, member, guild) =>
  r.typ === 'gildia_avatar' ? guild?.avatar_gildii === r.wartosc : r.typ === 'gildia_tlo' ? guild?.tlo_szablonu === r.wartosc : member?.[EQUIP_FIELD[r.typ]] === r.wartosc;

function Preview({ r, t, userName }) {
  const box = `h-10 w-20 flex items-center justify-center border rounded-sm overflow-hidden ${t.inset}`;
  if (r.typ === 'kolor') return <div className={box}><span className={`truncate text-xs ${nickClass(r.wartosc, t.dark)}`}>{userName}</span></div>;
  if (r.typ === 'avatar' || r.typ === 'gildia_avatar') return <div className={`${box} text-xl`}><Avatar name={r.wartosc} /></div>;
  if (r.typ === 'ramka') return <div className={box}><span className={`rounded-full px-2 ${r.wartosc}`}>👤</span></div>;
  if (r.typ === 'tytul') return <div className={`${box} italic text-xs text-center px-1`}>« {r.wartosc} »</div>;
  return <div className={`h-10 w-20 rounded-sm border ${BACKGROUNDS[r.wartosc]}`} />;
}

const SHOP_CATEGORIES = [['all', 'Wszystko'], ['kolor', 'Kolory nicku'], ['avatar', 'Awatary'], ['ramka', 'Ramki'], ['tytul', 'Tytuły'], ['osiag', 'Za osiągnięcia']];
const SHOP_GUILD_CATEGORIES = [['gildia_avatar', 'Herby gildii'], ['gildia_tlo', 'Tła gildii']];

function ShopTab({ t, member, guild, userName, isGM, owned, unlocked, opisy, onRefresh, onBuy, onReset }) {
  const [filter, setFilter] = useState('all');
  const [busy, setBusy] = useState(false);
  const gold = Number(member?.wirtualna_waluta) || 0;
  const categories = isGM ? [...SHOP_CATEGORIES, ...SHOP_GUILD_CATEGORIES] : SHOP_CATEGORIES;
  const items = REWARDS_CATALOG.filter((r) => (r.cel === 'GRACZ' || isGM) && (filter === 'all' || (filter === 'osiag' ? !!r.wymaga : r.typ === filter)));
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h1 className="text-2xl font-bold">Sklep</h1>
        <div className="flex flex-wrap items-baseline gap-x-4 text-sm">
          <span className="text-base font-bold">Masz: <Gold n={gold} /></span>
          <button onClick={onReset} className="underline">Przywróć ustawienia domyślne</button>
          {isGM && <button disabled={busy} onClick={async () => { setBusy(true); await onRefresh(); setBusy(false); }} className="underline">{busy ? 'Generuję…' : 'Odśwież opisy AI'}</button>}
        </div>
      </div>
      <div className="grid md:grid-cols-[11rem_1fr] gap-6">
        <SideMenu t={t} items={categories} value={filter} onPick={setFilter} />
        <ul className="min-w-0">
          {items.map((r) => {
            const has = owned.includes(r.id_nagrody);
            const need = r.wymaga && ACHIEVEMENTS.find((a) => a.id === r.wymaga);
            const locked = !has && need && !unlocked.includes(need.id);
            const equipped = has && isEquipped(r, member, guild);
            return (
              <li key={r.id_nagrody} className={`py-3 grid grid-cols-[5rem_1fr] sm:grid-cols-[5rem_1fr_auto] gap-x-3 gap-y-2 items-center border-b text-sm ${t.line}`}>
                <Preview r={r} t={t} userName={userName} />
                <div className="min-w-0">
                  <div className="font-semibold">{r.nazwa} <span className={`font-normal text-xs ${t.muted}`}>· {THEME_LABEL[r.motyw]}</span></div>
                  <div className={`text-xs ${t.muted}`}>{opisy[r.id_nagrody] || r.opis}</div>
                  {need && <div className="text-xs">{locked ? 'Wymaga osiągnięcia' : 'Odblokowane przez'}: {need.nazwa}</div>}
                </div>
                <div className="col-span-2 sm:col-span-1 flex sm:flex-col items-center justify-between gap-2 sm:w-32">
                  <b>{has ? 'Masz' : <Gold n={r.koszt} />}</b>
                  <button onClick={() => onBuy(r)} disabled={equipped || locked || (!has && gold < r.koszt)} className={`sm:w-full ${BTN} ${t.btn}`}>
                    {equipped ? 'Założone' : has ? 'Załóż' : locked ? 'Zablokowane' : gold < r.koszt ? 'Za mało złota' : 'Kup i załóż'}
                  </button>
                </div>
              </li>
            );
          })}
        </ul>
      </div>
    </div>
  );
}

function AccountSettings({ t, user, onSaveProfile, onChangePassword }) {
  const [p, setP] = useState({ username: user.nazwa_uzytkownika, email: user.email || '', password: '' });
  const [w, setW] = useState({ current: '', next: '', again: '' });
  const [error, setError] = useState('');
  const field = `${INPUT} ${t.field}`;
  const saveProfile = async (e) => {
    e.preventDefault();
    const res = await onSaveProfile(p.username.trim(), p.email.trim(), p.password);
    if (res?.success) setP({ ...p, password: '' });
  };
  const savePassword = async (e) => {
    e.preventDefault();
    setError('');
    if (w.next !== w.again) return setError('Nowe hasła nie są takie same.');
    const res = await onChangePassword(w.current, w.next);
    if (res?.success) setW({ current: '', next: '', again: '' });
  };
  return (
    <Section center t={t} title="Ustawienia konta">
      <div className="grid md:grid-cols-2 gap-6 text-left max-w-3xl mx-auto">
        <form onSubmit={saveProfile} className="space-y-2">
          <h3 className="font-semibold text-sm">Nick i e-mail</h3>
          <label className="text-xs block">Nazwa użytkownika<input required maxLength={50} value={p.username} onChange={(e) => setP({ ...p, username: e.target.value })} className={field} /></label>
          <label className="text-xs block">E-mail<input required type="email" maxLength={100} value={p.email} onChange={(e) => setP({ ...p, email: e.target.value })} className={field} /></label>
          <label className="text-xs block">Obecne hasło (potwierdzenie)<input required type="password" value={p.password} onChange={(e) => setP({ ...p, password: e.target.value })} autoComplete="current-password" className={field} /></label>
          <button className={`${BTN} ${t.btn}`}>Zapisz dane</button>
        </form>
        <form onSubmit={savePassword} className="space-y-2">
          <h3 className="font-semibold text-sm">Zmiana hasła</h3>
          <label className="text-xs block">Obecne hasło<input required type="password" value={w.current} onChange={(e) => setW({ ...w, current: e.target.value })} autoComplete="current-password" className={field} /></label>
          <label className="text-xs block">Nowe hasło (min. {PASSWORD_MIN_LENGTH} znaków)<input required type="password" minLength={PASSWORD_MIN_LENGTH} value={w.next} onChange={(e) => setW({ ...w, next: e.target.value })} autoComplete="new-password" className={field} /></label>
          <label className="text-xs block">Powtórz nowe hasło<input required type="password" value={w.again} onChange={(e) => setW({ ...w, again: e.target.value })} autoComplete="new-password" className={field} /></label>
          {error && <p role="alert" className="text-xs text-red-600">{error}</p>}
          <button className={`${BTN} ${t.btn}`}>Zmień hasło</button>
        </form>
      </div>
    </Section>
  );
}

function ProfileTab({ t, themeKey, user, member, guild, stats, badges, onClassSave, onSaveProfile, onChangePassword }) {
  const [fantasy, setFantasy] = useState(FANTASY_CLASSES[0]);
  const [scifi, setScifi] = useState(SCIFI_CLASSES[0]);
  useEffect(() => {
    const [a, b] = (member?.klasa_postaci || '').split(' | ');
    if (a) setFantasy(a);
    if (b) setScifi(b);
  }, [member?.klasa_postaci]);
  const row = (label, value) => <div className={`flex justify-between py-1 border-b ${t.line}`}><span className={t.muted}>{label}</span><b>{value}</b></div>;
  return (
    <div className="max-w-2xl mx-auto space-y-8 text-center">
      <div>
        <h1 className="text-2xl font-bold">
          <Avatar name={member?.avatar_ikona} /> <span className={`${nickClass(member?.kolor_nicku, t.dark)} ${member?.ramka_profilu || ''} rounded-full px-2`}>{user.nazwa_uzytkownika}</span>
        </h1>
        {member && <div className="text-lg font-semibold">{ROLE_LABEL[member.rola] || member.rola}</div>}
        {member?.tytul_kosmetyczny && <div className={`text-sm italic ${t.muted}`}>« {member.tytul_kosmetyczny} »</div>}
        <div className={`text-sm ${t.muted}`}>{user.email}</div>
      </div>
      {member && (
        <>
          <Section center t={t} title="Postać">
            <div className="text-sm max-w-md mx-auto text-left">
              {row('Gildia', guild?.nazwa)}
              {row('Ranga', ROLE_LABEL[member.rola] || member.rola)}
              {row('Klasa', getClass(member.klasa_postaci, themeKey))}
              {row('Złoto', <Gold n={member.wirtualna_waluta} />)}
            </div>
            <div className="max-w-md mx-auto">
              <div className="flex justify-between text-xs mb-1"><span>Poziom {getLevel(member.punkty_xp)}</span><span>{member.punkty_xp} XP</span></div>
              <Bar t={t} pct={getProgress(member.punkty_xp)} />
            </div>
          </Section>

          <Section center t={t} title="Zmiana klasy">
            <div className="grid sm:grid-cols-2 gap-3 max-w-xl mx-auto text-left">
              <label className="text-xs">Fantasy
                <select aria-label="Klasa fantasy" value={fantasy} onChange={(e) => setFantasy(e.target.value)} className={`${INPUT} ${t.field}`}>{FANTASY_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
              </label>
              <label className="text-xs">Sci-Fi
                <select aria-label="Klasa sci-fi" value={scifi} onChange={(e) => setScifi(e.target.value)} className={`${INPUT} ${t.field}`}>{SCIFI_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
              </label>
            </div>
            <button onClick={() => onClassSave(fantasy, scifi)} disabled={`${fantasy} | ${scifi}` === member.klasa_postaci} className={`${BTN} ${t.btn}`}>Zapisz klasę</button>
          </Section>

          <Section center t={t} title={`Odznaki sezonowe (${badges.length})`}>
            {badges.length === 0
              ? <p className={`text-sm ${t.muted}`}>Brak odznak. Zdobywa się je na podium sezonu lub jako MVP.</p>
              : <ul className="text-sm max-w-xl mx-auto text-left">{badges.map((b) => <li key={b.id_odznaki} className={`py-1 border-b ${t.line}`}>{b.typ === 'MVP' ? '⭐' : b.typ === 'MISTRZ' ? '🏆' : '🏅'} {b.nazwa} <span className={`text-xs ${t.muted}`}>({b.gildia})</span></li>)}</ul>}
          </Section>

          <Section center t={t} title={`Osiągnięcia (${unlockedIds(stats).length}/${ACHIEVEMENTS.length})`}>
            <ul className="text-left max-w-xl mx-auto">
              {ACHIEVEMENTS.map((a) => {
                const val = statValue(a, stats);
                return (
                  <li key={a.id} className={`py-2 border-b ${t.line} ${val >= a.prog ? '' : 'opacity-70'}`}>
                    <div className="flex justify-between text-sm"><b>{a.nazwa}</b><span>{val >= a.prog ? 'zdobyte' : `${val}/${a.prog}`}</span></div>
                    <div className={`text-xs ${t.muted}`}>{a.opis}</div>
                    <Bar t={t} pct={(val / a.prog) * 100} />
                  </li>
                );
              })}
            </ul>
          </Section>
        </>
      )}
      <AccountSettings t={t} user={user} onSaveProfile={onSaveProfile} onChangePassword={onChangePassword} />
    </div>
  );
}

function SeasonSummary({ t, s }) {
  return (
    <>
      <ol className="text-sm">
        {s.wyniki.length === 0 && <li className={t.muted}>Brak wyników.</li>}
        {s.wyniki.map((g) => <li key={g.id_gildii} className={`py-1 border-b ${t.line}`}>{medal(g.miejsce)} <Avatar name={g.avatar_gildii} /> {g.nazwa} <span className={`text-xs ${t.muted}`}>· {Number(g.wynik).toFixed(1)} pkt/os., {g.punkty} XP</span></li>)}
      </ol>
      {s.opis && <p className={`text-sm italic ${t.muted}`}>{s.opis}</p>}
      {s.mvp && <p className="text-sm">⭐ MVP sezonu: <b>{s.mvp.nazwa}</b> ({s.mvp.gildia}), {s.mvp.xp} XP.</p>}
    </>
  );
}

function RankingTab({ t, rank, myGuildIds, myMemberIds, canStart, onStart, onFinish, onGenerate }) {
  const [name, setName] = useState('');
  const [desc, setDesc] = useState('');
  const [days, setDays] = useState(SEASON_DEFAULT_DAYS);
  const [sure, setSure] = useState(false);
  const [rules, setRules] = useState(false);
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState('');
  const [openSeason, setOpenSeason] = useState(null);
  if (!rank) return <p className={`text-sm ${t.muted}`}>Wczytuję ranking…</p>;
  const { sezon, gildie, poprzedni_sezon: prev, gracze_tydzien: week, gracze_ogolem: all, nagrody } = rank;
  const history = rank.wczesniejsze_sezony || [];
  const generate = async () => {
    setBusy(true);
    const res = await onGenerate({ nazwa: name.trim() });
    setBusy(false);
    if (res?.success) { setDesc(res.text); setNote(res.source === 'llm' ? 'Opis wygenerowany przez AI.' : res.note); }
  };
  const first = gildie[0];
  const mine = gildie.find((g) => myGuildIds.has(g.id_gildii));
  const players = (list) => (
    <ol className="text-sm">
      {list.length === 0 && <li className={t.muted}>Brak punktów w tym okresie.</li>}
      {list.map((p) => (
        <li key={p.id_czlonka} className={`py-1 flex gap-3 border-b ${t.line} ${myMemberIds.has(p.id_czlonka) ? 'font-bold' : ''}`}>
          <span className="w-8">{medal(p.miejsce)}</span><span className="flex-1 min-w-0 truncate">{p.nazwa} <span className={`text-xs font-normal ${t.muted}`}>· {p.gildia}</span></span><span>{p.xp} XP</span>
        </li>
      ))}
    </ol>
  );
  return (
    <div className="space-y-8">
      <h1 className="text-2xl font-bold">Ranking</h1>

      <Section t={t} title="Sezon: konkurs między gildiami" right={sezon && <span className={`text-xs ${t.muted}`}>{fmtDate(sezon.data_start)} – {fmtDate(sezon.data_koniec)}</span>}>
        {sezon ? (
          <div className="space-y-3 text-sm">
            <p><b>{sezon.nazwa}</b>: {sezon.dni_do_konca === 0 ? 'ostatni dzień sezonu' : `zostało ${sezon.dni_do_konca} dni`}.</p>
            {sezon.opis && <p className={`italic ${t.muted}`}>{sezon.opis}</p>}
            {mine && first && mine.id_gildii !== first.id_gildii && <p>Twoja gildia jest na {mine.miejsce}. miejscu. Do lidera brakuje {(first.wynik - mine.wynik).toFixed(1)} pkt na członka.</p>}
            {mine && first && mine.id_gildii === first.id_gildii && <p>Twoja gildia prowadzi. Utrzymajcie przewagę do końca sezonu.</p>}
            {sezon.moj && (sure
              ? <p>Zakończyć sezon teraz? <button onClick={() => { setSure(false); onFinish(sezon.id_sezonu); }} className="underline text-red-600">Tak, zakończ</button> <button onClick={() => setSure(false)} className="underline">Anuluj</button></p>
              : <button onClick={() => setSure(true)} className="underline">Zakończ sezon wcześniej</button>)}
          </div>
        ) : canStart ? (
          <form className="space-y-2 text-sm" onSubmit={(e) => { e.preventDefault(); onStart(name.trim(), desc.trim(), Number(days)); setName(''); setDesc(''); setNote(''); }}>
            <div className="flex flex-wrap items-end gap-2">
              <label className="text-xs">Nazwa sezonu<input placeholder="np. Sezon jesienny" value={name} onChange={(e) => setName(e.target.value)} className={`${INPUT} ${t.field}`} /></label>
              <label className="text-xs w-24">Dni<input type="number" min="7" max="90" value={days} onChange={(e) => setDays(e.target.value)} className={`${INPUT} ${t.field}`} /></label>
              <button type="button" onClick={generate} disabled={busy || !name.trim()} className={`${BTN} border ${t.field}`}>{busy ? 'Generuję…' : 'Generuj opis AI'}</button>
              <button className={`${BTN} ${t.btn}`}>Rozpocznij sezon</button>
            </div>
            <textarea rows={2} maxLength={400} placeholder="Opis sezonu (opcjonalnie, możesz go wygenerować na podstawie nazwy)" value={desc} onChange={(e) => setDesc(e.target.value)} className={`${INPUT} ${t.field} italic`} />
            {note && <p className={`text-xs ${t.muted}`}>{note}</p>}
          </form>
        ) : <p className={`text-sm ${t.muted}`}>Brak aktywnego sezonu. Rozpocząć go może Mistrz Gry.</p>}
        <div className="text-sm">
          <button type="button" aria-expanded={rules} onClick={() => setRules(!rules)} className="underline">{rules ? 'Ukryj zasady punktacji' : 'Pokaż zasady punktacji'}</button>
          {rules && <p className={`mt-2 ${t.muted}`}>Wynik gildii to punkty XP zdobyte przez jej członków w sezonie, podzielone przez liczbę członków, więc liczy się skuteczność zespołu, a nie jego wielkość. Na koniec 1. miejsce dostaje po {nagrody.miejsca[1]} złota dla każdego członka, 2. miejsce {nagrody.miejsca[2]}, 3. miejsce {nagrody.miejsca[3]}, a najlepszy gracz (MVP) {nagrody.mvp} złota. Każdy z nich dostaje też odznakę w profilu.</p>}
        </div>
      </Section>

      {sezon && (
        <Section t={t} title="Ranking gildii w sezonie">
          <ol className="text-sm">
            {gildie.map((g) => (
              <li key={g.id_gildii} className={`py-1.5 flex flex-wrap gap-x-3 border-b ${t.line} ${myGuildIds.has(g.id_gildii) ? 'font-bold' : ''}`}>
                <span className="w-8">{medal(g.miejsce)}</span>
                <span className="flex-1 min-w-[8rem]"><Avatar name={g.avatar_gildii} /> {g.nazwa}</span>
                <span>{Number(g.wynik).toFixed(1)} pkt/os.</span>
                <span className={`font-normal text-xs ${t.muted} self-center`}>{g.punkty} XP · {g.czlonkowie} os.</span>
              </li>
            ))}
          </ol>
        </Section>
      )}

      <div className="grid md:grid-cols-2 gap-8">
        <Section t={t} title="Gracze tygodnia">{players(week)}</Section>
        <Section t={t} title="Gracze wszech czasów">{players(all)}</Section>
      </div>

      {prev && (
        <Section t={t} title={`Poprzedni sezon: ${prev.nazwa}`} right={<span className={`text-xs ${t.muted}`}>{fmtDate(prev.data_start)} – {fmtDate(prev.data_koniec)}</span>}>
          <SeasonSummary t={t} s={prev} />
        </Section>
      )}

      {history.length > 0 && (
        <Section t={t} title={`Wcześniejsze sezony (${history.length})`}>
          <ul className="text-sm">
            {history.map((h) => {
              const open = openSeason === h.id_sezonu;
              const winner = h.wyniki.find((g) => g.miejsce === 1 && g.punkty > 0);
              return (
                <li key={h.id_sezonu} className={`py-1.5 border-b ${t.line}`}>
                  <button aria-expanded={open} onClick={() => setOpenSeason(open ? null : h.id_sezonu)} className="w-full text-left flex flex-wrap gap-x-3 items-baseline">
                    <span aria-hidden="true">{open ? '▾' : '▸'}</span>
                    <b className="flex-1 min-w-[8rem]">{h.nazwa}</b>
                    {winner && <span className="text-xs">🥇 {winner.nazwa}</span>}
                    <span className={`text-xs ${t.muted}`}>{fmtDate(h.data_start)} – {fmtDate(h.data_koniec)}</span>
                  </button>
                  {open && <div className="pl-5 pt-2 space-y-2"><SeasonSummary t={t} s={h} /></div>}
                </li>
              );
            })}
          </ul>
        </Section>
      )}
    </div>
  );
}

function App() {
  const [data, setData] = useState(EMPTY);
  const [userId, setUserId] = useState(null);
  const [guildId, setGuildId] = useState(null);
  const [tab, setTab] = useState('kanban');
  const [globalTheme, setGlobalTheme] = useState('DEFAULT');
  const [toasts, setToasts] = useState([]);
  const [modal, setModal] = useState(null);
  const [aiDesc, setAiDesc] = useState({});
  const [rank, setRank] = useState(null);
  const [notes, setNotes] = useState(NO_NOTES);
  const [refreshing, setRefreshing] = useState(false);
  const [chosenClass, setChosenClass] = useState(`${FANTASY_CLASSES[0]} | ${SCIFI_CLASSES[0]}`);
  const [testAccounts, setTestAccounts] = useState([]);
  const prevUnlocked = useRef(null);
  const toastId = useRef(0);
  const seenNote = useRef(null);
  const busyFetch = useRef(false);
  const lastData = useRef(null);
  const failures = useRef(0);

  const notify = (title, message = '', error = false) => {
    const id = ++toastId.current;
    setToasts((p) => [{ id, title, message, error }, ...p.slice(0, 2)]);
    setTimeout(() => setToasts((p) => p.filter((n) => n.id !== id)), 4000);
  };
  const resetSession = () => { setUserId(null); setGuildId(null); setData(EMPTY); setGlobalTheme('DEFAULT'); setTab('kanban'); setModal(null); setAiDesc({}); setRank(null); setNotes(NO_NOTES); seenNote.current = null; lastData.current = null; };

  const api = async (method, path, body, errorTitle = 'Błąd', quiet = false) => {
    try {
      const res = await fetch(`${API_BASE}/${path}`, { method, headers: { 'Content-Type': 'application/json' }, body: method === 'GET' ? undefined : JSON.stringify(body || {}) });
      const json = await res.json();
      if (!json.success) {
        if (json.code === 'AUTH' && userId) resetSession();
        if (!quiet || json.code === 'AUTH') notify(errorTitle, json.error || 'Operacja nie powiodła się.', true);
      }
      return json;
    } catch (e) {
      if (!quiet) notify('Błąd sieci', 'Nie udało się połączyć z serwerem.', true);
      return null;
    }
  };
  const fetchData = async (quiet = false) => {
    const res = await api('GET', 'dane', undefined, 'Błąd', quiet);
    if (!res?.success) return null;
    const sig = JSON.stringify(res.data);
    if (lastData.current?.sig === sig) return lastData.current.fixed;
    const incoming = res.data.powiadomienia || NO_NOTES;
    const top = incoming.lista.reduce((m, n) => Math.max(m, Number(n.id_powiadomienia)), 0);
    if (seenNote.current !== null) incoming.lista.filter((n) => !Number(n.przeczytane) && Number(n.id_powiadomienia) > seenNote.current).slice(0, 2).reverse().forEach((n) => notify('Powiadomienie', n.tresc));
    seenNote.current = Math.max(seenNote.current ?? 0, top);
    setNotes(incoming);
    const fixed = { statystyki: Array.isArray(res.data.statystyki) ? {} : res.data.statystyki };
    for (const [table, keys] of Object.entries(NUMERIC)) {
      fixed[table] = res.data[table].map((row) => { const o = { ...row }; keys.forEach((k) => { if (o[k] != null) o[k] = Number(o[k]); }); return o; });
    }
    lastData.current = { sig, fixed };
    setData(fixed);
    return fixed;
  };
  const refresh = async (manual = false) => {
    if (busyFetch.current) return;
    busyFetch.current = true;
    if (manual) setRefreshing(true);
    const fresh = await fetchData(!manual);
    failures.current = fresh ? 0 : Math.min(failures.current + 1, MAX_BACKOFF_STEPS);
    if (tab === 'ranking' || tab === 'profile') await fetchRanking();
    if (manual) setRefreshing(false);
    busyFetch.current = false;
  };
  const fetchRanking = async () => {
    const res = await api('GET', 'ranking');
    if (res?.success) setRank(res);
  };
  const act = async (method, path, body, toast, after, errorTitle) => {
    const res = await api(method, path, body, errorTitle);
    if (res?.success) {
      await fetchData();
      after?.(res);
      if (toast) { const [title, msg] = typeof toast === 'function' ? toast(res) : toast; notify(title, msg); }
    }
    return res;
  };

  const usersById = useMemo(() => new Map(data.uzytkownicy.map((u) => [u.id_uzytkownika, u])), [data.uzytkownicy]);
  const taskById = useMemo(() => new Map(data.zadania.map((z) => [z.id_zadania, z])), [data.zadania]);
  const user = usersById.get(userId);
  const guild = data.gildie.find((g) => g.id_gildii === guildId);
  const myGuildIds = new Set(data.czlonkowie_gildii.filter((m) => m.id_uzytkownika === userId).map((m) => m.id_gildii));
  const members = useMemo(() => data.czlonkowie_gildii.filter((m) => m.id_gildii === guildId).map((m) => ({ ...m, user: usersById.get(m.id_uzytkownika) })), [data.czlonkowie_gildii, guildId, usersById]);
  const membersById = new Map(members.map((m) => [m.id_czlonka, m]));
  const me = members.find((m) => m.id_uzytkownika === userId);
  const isGM = me?.rola === 'MISTRZ_GRY';
  const myStats = (me && data.statystyki[me.id_czlonka]) || {};
  const unlocked = unlockedIds(myStats);
  const sortedMembers = [...members].sort((a, b) => b.punkty_xp - a.punkty_xp);
  const ranking = sortedMembers.slice(0, 5);
  const myPlace = sortedMembers.findIndex((m) => m.id_czlonka === me?.id_czlonka);
  const rivalGap = myPlace > 0 ? sortedMembers[myPlace - 1].punkty_xp - me.punkty_xp : 0;
  const myMemberIds = new Set(data.czlonkowie_gildii.filter((m) => m.id_uzytkownika === userId).map((m) => m.id_czlonka));
  const canStartSeason = data.czlonkowie_gildii.some((m) => m.id_uzytkownika === userId && m.rola === 'MISTRZ_GRY');
  const guildTasks = data.zadania.filter((x) => x.id_gildii === guildId);
  const group = (list, key) => list.reduce((map, x) => map.set(x[key], [...(map.get(x[key]) || []), x]), new Map());
  const assignsByTask = useMemo(() => group(data.przypisanie_zadan, 'id_zadania'), [data.przypisanie_zadan]);
  const commentsByTask = useMemo(() => group(data.komentarze, 'id_zadania'), [data.komentarze]);
  const tasksByStatus = Object.fromEntries(COLUMNS.map(([id]) => [id, guildTasks.filter((x) => !x.zarchiwizowane && x.status === id).sort(byUrgency)]));
  const archived = guildTasks.filter((x) => x.zarchiwizowane).sort((a, b) => String(b.data_archiwizacji).localeCompare(String(a.data_archiwizacji)));
  const owned = (() => { try { return JSON.parse(me?.zakupione_nagrody || '[]') || []; } catch (e) { return []; } })();
  const theme = buildTheme(globalTheme, guild?.tlo_szablonu);
  const openTask = modal?.type === 'detail' ? taskById.get(modal.id) : null;

  const handleAuth = async (mode, f) => {
    const login = mode === 'login';
    const res = login ? await api('POST', 'sesje', { identifier: f.email, password: f.password }, 'Błąd logowania')
                      : await api('POST', 'uzytkownicy', { username: f.username, email: f.email, password: f.password }, 'Błąd rejestracji');
    if (!res?.success) return;
    if (!login) setChosenClass(`${f.fantasy} | ${f.scifi}`);
    const fresh = await fetchData();
    if (!fresh) return;
    setUserId(res.id_uzytkownika);
    setGuildId(fresh.czlonkowie_gildii.find((m) => m.id_uzytkownika === res.id_uzytkownika)?.id_gildii ?? null);
    setTab(fresh.czlonkowie_gildii.some((m) => m.id_uzytkownika === res.id_uzytkownika) ? 'kanban' : 'guild');
    notify(login ? 'Zalogowano' : 'Konto utworzone', login ? '' : 'Stwórz gildię albo dołącz kodem zaproszenia od Mistrza Gry.');
  };
  const logout = async () => { await api('DELETE', 'sesje'); resetSession(); };
  const requestReset = (email) => api('POST', 'haslo/reset', { email }, 'Reset hasła').then((res) => { if (res?.success) notify('Kod wysłany', 'Jeśli konto istnieje, wiadomość z kodem jest w drodze.'); return res; });
  const setNewPassword = (code, new_password) => api('POST', 'haslo/ustaw', { code, new_password }, 'Reset hasła').then((res) => { if (res?.success) notify('Hasło zmienione', 'Zaloguj się nowym hasłem.'); return res; });
  const saveProfile = (username, email, password) => act('PATCH', 'konto', { username, email, password }, ['Zapisano dane konta', ''], null, 'Dane konta');
  const changePassword = (password, new_password) => api('PATCH', 'konto/haslo', { password, new_password }, 'Zmiana hasła').then((res) => { if (res?.success) notify('Hasło zmienione', ''); return res; });

  const readNotes = async (id) => {
    const res = await api('POST', 'powiadomienia/przeczytane', id ? { id } : {}, 'Powiadomienia', true);
    if (res?.success) setNotes({ lista: res.lista, nieprzeczytane: res.nieprzeczytane });
  };
  const openNote = (n) => {
    if (!Number(n.przeczytane)) readNotes(n.id_powiadomienia);
    const task = taskById.get(Number(n.id_obiektu));
    if (['PRZYPISANIE', 'ZATWIERDZENIE', 'TERMIN'].includes(n.typ) && task) { setGuildId(task.id_gildii); setTab('kanban'); setModal({ type: 'detail', id: task.id_zadania }); }
    else if (n.typ === 'SEZON') setTab('ranking');
    else if (n.typ === 'ODZNAKA') setTab('profile');
  };

  const taskPayload = (f) => ({
    tytul: f.title.trim(), opis: f.basic.trim(), xp: Number(f.xp) || 0, gold: Number(f.gold) || 0,
    termin: f.termin || null, priorytet: f.priorytet, assignments: f.assignments.filter((a) => a.id_czlonka),
  });
  const moveTask = (id, status) => {
    const task = taskById.get(id);
    if (!task || task.status === status) return;
    if (task.status === 'ZAKONCZONE') return notify('Zadanie zamknięte', 'Zakończone zadanie można tylko zarchiwizować.', true);
    if (status !== 'ZAKONCZONE') return act('PATCH', `zadania/${id}/status`, { status });
    if (!isGM) return notify('Brak uprawnień', 'Tylko Mistrz Gry zatwierdza misję.', true);
    return act('POST', `zadania/${id}/zatwierdzenie`, {}, (r) => ['Misja ukończona!', r.bonus ? `Premia +${ON_TIME_BONUS_PERCENT}% za terminowość.` : 'XP i złoto rozdane.']);
  };
  const deleteTask = async () => {
    const id = modal.task.id_zadania;
    setModal(null);
    await act('DELETE', `zadania/${id}`, {}, ['Usunięto zadanie', '']);
  };
  const refreshDescriptions = async () => {
    const res = await api('POST', `gildie/${guildId}/opisy`, {}, 'Opisy AI');
    if (res?.success) { setAiDesc(res.opisy || {}); notify('Opisy odświeżone', `Zapisano: ${res.zapisano}.`); }
  };
  const resetLook = () => act('DELETE', `gildie/${guildId}/zakupy`, {}, ['Ustawienia domyślne', 'Zdjęto wszystkie nagrody']);
  const buyReward = (r) => {
    const has = owned.includes(r.id_nagrody);
    if (!has && me.wirtualna_waluta < r.koszt) return notify('Brak złota', 'Nie masz wystarczającej ilości złota.', true);
    return act('POST', `gildie/${guildId}/zakupy`, { id_nagrody: r.id_nagrody }, [has ? 'Założono' : 'Kupiono i założono', r.nazwa]);
  };

  const handlers = {
    onNew: () => setModal({ type: 'task' }),
    onOpen: (id) => setModal({ type: 'detail', id }),
    onMove: moveTask,
    onEdit: (task) => setModal({ type: 'task', task }),
    onDelete: (task) => setModal({ type: 'delete', task }),
    onPickTheme: setGlobalTheme,
    onSubtask: (id_czlonka, id_zadania, status_zad) => act('PATCH', `zadania/${id_zadania}/przypisania/${id_czlonka}`, { status_zad }),
    onArchive: (id_zadania) => act('POST', `zadania/${id_zadania}/archiwum`, {}, ['Zarchiwizowano', '']),
    onArchiveAll: () => act('POST', `gildie/${guildId}/archiwum`, {}, (r) => ['Zarchiwizowano', `Zadań: ${r.liczba}.`]),
  };
  const guildActions = {
    enter: setGuildId,
    create: (nazwa, opis) => act('POST', 'gildie', { nazwa, opis, klasa_postaci: chosenClass }, ['Utworzono gildię', ''], (r) => setGuildId(r.id_gildii)),
    join: (kod) => act('POST', 'gildie/dolacz', { kod, klasa_postaci: chosenClass }, ['Dołączono do gildii', ''], (r) => setGuildId(r.id_gildii), 'Dołączanie'),
    newCode: (id_gildii) => act('POST', `gildie/${id_gildii}/kod`, {}, ['Nowy kod zaproszenia', 'Poprzedni kod przestał działać.']),
    leave: (id_gildii) => {
      const m = data.czlonkowie_gildii.find((x) => x.id_gildii === id_gildii && x.id_uzytkownika === userId);
      return m && act('DELETE', `czlonkowie/${m.id_czlonka}`, {}, ['Opuszczono gildię', ''], () => setGuildId(null));
    },
    role: (id_czlonka, rola) => act('PATCH', `czlonkowie/${id_czlonka}`, { rola }),
    remove: (id_czlonka) => act('DELETE', `czlonkowie/${id_czlonka}`),
  };

  const unlockedKey = unlocked.join(',');
  useEffect(() => {
    if (!me) { prevUnlocked.current = null; return; }
    const prev = prevUnlocked.current;
    if (prev && prev.m === me.id_czlonka) unlocked.filter((id) => !prev.list.includes(id)).forEach((id) => notify('Nowe osiągnięcie!', ACHIEVEMENTS.find((a) => a.id === id)?.nazwa || id));
    prevUnlocked.current = { m: me.id_czlonka, list: unlocked };
  }, [unlockedKey, me?.id_czlonka]);

  useEffect(() => {
    if (userId && (tab === 'ranking' || tab === 'profile')) fetchRanking();
  }, [userId, tab]);

  const refreshRef = useRef(refresh);
  refreshRef.current = refresh;
  const editing = modal?.type === 'task';
  useEffect(() => {
    if (!userId) return undefined;
    let timer;
    let stopped = false;
    const schedule = () => { timer = setTimeout(loop, REFRESH_SECONDS * 1000 * 2 ** failures.current); };
    const loop = async () => {
      if (!document.hidden && !editing) await refreshRef.current(false);
      if (!stopped) schedule();
    };
    const onVisible = () => { if (!document.hidden && !editing) { clearTimeout(timer); loop(); } };
    schedule();
    document.addEventListener('visibilitychange', onVisible);
    return () => { stopped = true; clearTimeout(timer); document.removeEventListener('visibilitychange', onVisible); };
  }, [userId, editing]);

  useEffect(() => {
    if (!userId) api('GET', 'konta-testowe', undefined, 'Konta testowe', true).then((res) => setTestAccounts(res?.success ? res.konta : []));
  }, [userId]);

  useEffect(() => {
    if (userId) api('GET', 'opisy').then((res) => res?.success && setAiDesc(res.opisy || {}));
  }, [userId]);

  if (!userId) return <><Toasts items={toasts} /><AuthScreen t={theme} onSubmit={handleAuth} onRequestReset={requestReset} onSetPassword={setNewPassword} testAccounts={testAccounts} /></>;

  return (
    <div className={`min-h-screen flex flex-col ${theme.page}`}>
      <Toasts items={toasts} />
      <Header t={theme} tab={tab} setTab={setTab} guild={guild} member={me} user={user} onLogout={logout} notes={notes} onOpenNote={openNote} onReadAll={() => readNotes(null)} onRefresh={() => refresh(true)} refreshing={refreshing} />
      <main className={`w-full max-w-6xl mx-auto px-4 py-6 flex-1 ${theme.panel}`}>
        {!guildId && !['guild', 'ranking', 'profile'].includes(tab) && (
          <div className={`border rounded-sm p-6 text-center mb-4 ${theme.card}`}>
            <p className="mb-3">Nie należysz do żadnej gildii.</p>
            <button onClick={() => setTab('guild')} className={`${BTN} ${theme.btn}`}>Przejdź do gildii</button>
          </div>
        )}
        {tab === 'kanban' && guildId && <KanbanBoard t={theme} guild={guild} tasksByStatus={tasksByStatus} archived={archived} assignsByTask={assignsByTask}
          membersById={membersById} me={me} isGM={isGM} commentsByTask={commentsByTask} handlers={handlers} />}
        {tab === 'guild' && <GuildTab t={theme} themeKey={theme.key} guilds={data.gildie} myGuildIds={myGuildIds} currentGuildId={guildId} currentGuild={guild} members={members} ranking={ranking} rivalGap={rivalGap} me={me} isGM={isGM} on={guildActions} />}
        {tab === 'ranking' && <RankingTab t={theme} rank={rank} myGuildIds={myGuildIds} myMemberIds={myMemberIds} canStart={canStartSeason}
          onStart={(nazwa, opis, dni) => act('POST', 'sezony', { nazwa, opis, dni }, ['Sezon rozpoczęty', 'Powodzenia!'], fetchRanking)}
          onGenerate={(p) => api('POST', 'sezony/opis', p, 'Generator opisu')}
          onFinish={(id) => act('POST', `sezony/${id}/zakonczenie`, {}, ['Sezon zakończony', 'Nagrody zostały przyznane.'], fetchRanking)} />}
        {tab === 'shop' && guildId && <ShopTab t={theme} member={me} guild={guild} userName={user?.nazwa_uzytkownika} isGM={isGM} owned={owned} unlocked={unlocked} opisy={aiDesc} onRefresh={refreshDescriptions} onBuy={buyReward} onReset={resetLook} />}
        {tab === 'profile' && user && <ProfileTab t={theme} themeKey={theme.key} user={user} member={me} guild={guild} stats={myStats} badges={rank?.odznaki || []}
          onClassSave={(a, b) => act('PATCH', 'profil', { klasa_fantasy: a, klasa_scifi: b }, ['Klasa zmieniona', ''], () => setChosenClass(`${a} | ${b}`))}
          onSaveProfile={saveProfile} onChangePassword={changePassword} />}
      </main>

      {modal?.type === 'task' && (
        <TaskModal t={theme} task={modal.task} members={members} onClose={() => setModal(null)} onThemeChange={setGlobalTheme}
          initialAssignments={modal.task ? (assignsByTask.get(modal.task.id_zadania) || []).map((a) => ({ ...a })) : []}
          onGenerate={(p) => api('POST', `gildie/${guildId}/fabula`, p, 'Generator fabuły')}
          onSubmit={(f) => modal.task
            ? act('PATCH', `zadania/${modal.task.id_zadania}`, taskPayload(f), ['Zapisano zmiany', ''], () => setModal(null))
            : act('POST', `gildie/${guildId}/zadania`, { opis_ai: f.ai.trim(), theme: f.theme, ...taskPayload(f) }, ['Dodano zadanie', ''], () => { setGlobalTheme(f.theme); setModal(null); setTab('kanban'); })} />
      )}
      {modal?.type === 'delete' && (
        <Modal title="Usunąć zadanie?" onClose={() => setModal(null)} t={theme}>
          <p className="text-sm">Zadanie „{modal.task.tytul}” zostanie usunięte razem z komentarzami. Nie da się tego cofnąć.</p>
          <div className="flex justify-end gap-2">
            <button data-autofocus onClick={() => setModal(null)} className={`${BTN} border`}>Anuluj</button>
            <button onClick={deleteTask} className={`${BTN} bg-red-600 text-white`}>Usuń</button>
          </div>
        </Modal>
      )}
      {openTask && (
        <TaskDetail t={theme} task={openTask} assigns={assignsByTask.get(openTask.id_zadania) || []} membersById={membersById} comments={commentsByTask.get(openTask.id_zadania) || []}
          me={me} isGM={isGM} onClose={() => setModal(null)}
          onAdd={async (id_zadania, tresc) => !!(await act('POST', `zadania/${id_zadania}/komentarze`, { tresc }, null, null, 'Komentarz'))?.success}
          onDelete={(id_komentarza) => act('DELETE', `komentarze/${id_komentarza}`, {}, null, null, 'Komentarz')} />
      )}
    </div>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
