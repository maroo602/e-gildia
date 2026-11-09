const { useState, useMemo, useEffect } = React;

const COLUMNS = [
  ['DO_ZROBIENIA', 'Do zrobienia'], ['W_TRAKCIE', 'W trakcie'], ['DO_WERYFIKACJI', 'Do weryfikacji'], ['ZAKONCZONE', 'Zakończone'],
];
const STATUS_LABEL = Object.fromEntries(COLUMNS.map(([id, label]) => [id, label]));

const THEME_LABEL = { FANTASY: 'Fantasy', SCIFI: 'Sci-Fi', DEFAULT: 'Standardowy' };

const Gold = ({ n }) => <span className="whitespace-nowrap">🪙 {n}</span>;

const THEMES = {
  DEFAULT: { dark: false, header: 'bg-slate-800 text-white', page: 'bg-stone-100 text-gray-900 font-sans', card: 'bg-white border-gray-300 text-gray-900', inset: 'bg-gray-100 border-gray-300 text-gray-900',
    field: 'bg-white border-gray-400 text-gray-900', btn: 'bg-slate-700 hover:bg-slate-800 text-white', bar: 'bg-slate-600', muted: 'text-gray-600', line: 'border-gray-300' },
  FANTASY: { dark: false, header: 'bg-[#5d4037] text-[#fff8e1]', page: 'bg-[#f4ebd8] text-[#3e2723] font-serif', card: 'bg-[#fff8e1] border-[#bcaaa4] text-[#3e2723]', inset: 'bg-[#f3e5c0] border-[#d7ccc8] text-[#3e2723]',
    field: 'bg-white border-[#8d6e63] text-[#3e2723]', btn: 'bg-[#5d4037] hover:bg-[#4e342e] text-white', bar: 'bg-[#5d4037]', muted: 'text-[#6d4c41]', line: 'border-[#d7ccc8]' },
  SCIFI: { dark: true, header: 'bg-black text-cyan-300 border-b border-cyan-900', page: 'bg-gray-900 text-cyan-50 font-mono', card: 'bg-gray-800 border-cyan-900 text-cyan-50', inset: 'bg-gray-900 border-cyan-900 text-cyan-50',
    field: 'bg-gray-900 border-cyan-800 text-cyan-50', btn: 'bg-cyan-600 hover:bg-cyan-500 text-gray-950 font-bold', bar: 'bg-cyan-400', muted: 'text-slate-300', line: 'border-cyan-900' },
};
const buildTheme = (key) => ({ ...(THEMES[key] || THEMES.DEFAULT), key });

const nickClass = (cls, dark) => (cls ? cls.replace(/text-(\w+)-500/g, dark ? 'text-$1-300' : 'text-$1-800') : 'font-medium');
const getClass = (klasa, themeKey) => {
  const parts = (klasa || '').split(' | ');
  return themeKey === 'SCIFI' ? parts[1] || parts[0] : parts[0];
};
const fmtDate = (v) => (v ? new Date(String(v).replace(' ', 'T')).toLocaleDateString('pl-PL') : '');
const NUMERIC = {
  uzytkownicy: ['id_uzytkownika'], gildie: ['id_gildii'],
  czlonkowie_gildii: ['id_czlonka', 'id_uzytkownika', 'id_gildii', 'punkty_xp', 'wirtualna_waluta'],
  zadania: ['id_zadania', 'id_gildii', 'utworzone_przez', 'nagroda_xp', 'nagroda_waluta', 'zarchiwizowane'],
  przypisanie_zadan: ['id_czlonka', 'id_zadania'],
};
const EMPTY = { ...Object.fromEntries(Object.keys(NUMERIC).map((k) => [k, []])) };

const BTN = 'rounded-sm px-3 py-1.5 text-sm disabled:opacity-50';
const INPUT = 'w-full px-2 py-1.5 border rounded-sm text-sm';

function Logo({ theme, big }) {
  return <img src={`materialy/logo-${theme === 'SCIFI' ? 'scifi' : 'fantasy'}.svg`} alt="e-Gildia" className={big ? 'w-20' : 'w-9'} />;
}

function Modal({ title, onClose, t, children }) {
  return (
    <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4 overflow-y-auto">
      <div role="dialog" aria-modal="true" className={`border rounded-sm w-full max-w-lg p-5 space-y-3 ${t.card}`}>
        <div className="flex justify-between items-center">
          <h3 className="font-bold text-lg">{title}</h3>
          <button onClick={onClose} aria-label="Zamknij">✕</button>
        </div>
        {children}
      </div>
    </div>
  );
}

const TEST_ACCOUNTS = [['admin', 'admin123', 'Mistrz Gry'], ['czlonek1', 'gracz123', 'Gracz'], ['czlonek2', 'gracz123', 'Gracz']];

function AuthScreen({ t, onSubmit }) {
  const [mode, setMode] = useState('login');
  const [f, setF] = useState({ username: '', email: '', password: '', fantasy: FANTASY_CLASSES[0], scifi: SCIFI_CLASSES[0] });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const login = mode === 'login';
  return (
    <div className={`min-h-screen flex items-center justify-center p-4 ${t.page}`}>
      <div className={`w-full max-w-3xl border rounded-sm grid md:grid-cols-2 ${t.card}`}>
        <form onSubmit={(e) => { e.preventDefault(); onSubmit(mode, f); }} className="p-6 space-y-3">
          <div className="flex gap-4 border-b pb-2">
            <button type="button" onClick={() => setMode('login')} className={login ? 'font-bold' : 'opacity-60'}>Logowanie</button>
            <button type="button" onClick={() => setMode('register')} className={login ? 'opacity-60' : 'font-bold'}>Rejestracja</button>
          </div>
          {!login && <input required placeholder="Nazwa użytkownika" value={f.username} onChange={set('username')} className={`${INPUT} ${t.field}`} />}
          <input required placeholder={login ? 'Login lub e-mail' : 'E-mail'} value={f.email} onChange={set('email')} className={`${INPUT} ${t.field}`} />
          <input required type="password" placeholder="Hasło" value={f.password} onChange={set('password')} className={`${INPUT} ${t.field}`} />
          {!login && (
            <>
              <select aria-label="Klasa fantasy" value={f.fantasy} onChange={set('fantasy')} className={`${INPUT} ${t.field}`}>{FANTASY_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
              <select aria-label="Klasa sci-fi" value={f.scifi} onChange={set('scifi')} className={`${INPUT} ${t.field}`}>{SCIFI_CLASSES.map((c) => <option key={c}>{c}</option>)}</select>
            </>
          )}
          <button className={`w-full ${BTN} ${t.btn}`}>{login ? 'Zaloguj się' : 'Zarejestruj się'}</button>
          {login && (
            <div className="text-xs pt-2 space-y-1">
              <div className="font-semibold">Konta testowe (kliknij):</div>
              {TEST_ACCOUNTS.map(([l, p, r]) => (
                <button type="button" key={l} onClick={() => setF({ ...f, email: l, password: p })} className="block underline">{l} / {p} ({r})</button>
              ))}
            </div>
          )}
        </form>
        <aside className={`hidden md:flex flex-col items-center justify-center text-center gap-3 p-8 border-l ${t.inset}`}>
          <Logo theme={t.key} big />
          <h1 className="font-pixel font-bold text-3xl">e-Gildia</h1>
          <p className={`text-sm ${t.muted}`}>Praca inżynierska Marceli Budny</p>
        </aside>
      </div>
    </div>
  );
}

const ROLE_LABEL = { MISTRZ_GRY: 'Mistrz Gry', GRACZ: 'Gracz' };
const TABS = [['kanban', 'Tablica'], ['guild', 'Gildia'], ['shop', 'Sklep'], ['profile', 'Profil']];

function TaskModal({ t, task, members, initialAssignments, onClose, onSubmit, onGenerate, onThemeChange }) {
  const [f, setF] = useState(task ? {
    title: task.tytul, basic: task.opis_podstawowy || '', ai: '', theme: 'FANTASY', xp: task.nagroda_xp, gold: task.nagroda_waluta,
    assignments: initialAssignments,
  } : { title: '', basic: '', ai: '', theme: 'FANTASY', xp: 100, gold: 50, assignments: [] });
  const [busy, setBusy] = useState(false);
  const [note, setNote] = useState('');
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
    <Modal title={task ? 'Edytuj zadanie' : 'Nowe zadanie'} onClose={onClose} t={t}>
      <form onSubmit={(e) => { e.preventDefault(); onSubmit(f); }} className="space-y-3">
        <input required placeholder="Tytuł zadania" value={f.title} onChange={(e) => set('title', e.target.value)} className={field} />
        <textarea rows={2} placeholder="Opis techniczny" value={f.basic} onChange={(e) => set('basic', e.target.value)} className={field} />
        {!task && (
          <div className={`p-2 border rounded-sm space-y-2 ${t.inset}`}>
            <div className="flex gap-2">
              <select aria-label="Klimat zadania" value={f.theme} onChange={(e) => { set('theme', e.target.value); onThemeChange(e.target.value); }} className={`${field} flex-1`}>
                {Object.entries(THEME_LABEL).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
              </select>
              <button type="button" onClick={generate} disabled={busy || !f.title.trim()} className={`${BTN} border ${t.field}`}>{busy ? 'Generuję…' : 'Generuj AI'}</button>
            </div>
            <textarea rows={3} placeholder="Opis fabularny" value={f.ai} onChange={(e) => set('ai', e.target.value)} className={`${field} italic`} />
            {note && <p className={`text-xs ${t.muted}`}>{note}</p>}
          </div>
        )}
        <div className="grid grid-cols-2 gap-2">
          <label className="text-xs">Nagroda XP<input type="number" min="0" value={f.xp} onChange={(e) => set('xp', e.target.value)} className={field} /></label>
          <label className="text-xs">Nagroda złota<input type="number" min="0" value={f.gold} onChange={(e) => set('gold', e.target.value)} className={field} /></label>
        </div>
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

function TaskDetail({ t, task, assigns, membersById, onClose }) {
  return (
    <Modal title={task.tytul} onClose={onClose} t={t}>
      <p className="text-xs">{STATUS_LABEL[task.status]}{task.zarchiwizowane ? ' (archiwum)' : ''} · {task.nagroda_xp} XP · <Gold n={task.nagroda_waluta} /></p>
      {task.opis_fabularny_ai && <p className={`italic text-sm ${t.muted}`}>{task.opis_fabularny_ai}</p>}
      {task.opis_podstawowy && <p className="text-sm whitespace-pre-wrap">{task.opis_podstawowy}</p>}
      {assigns.map((a) => (
        <p key={a.id_czlonka} className="text-xs"><b>{membersById.get(a.id_czlonka)?.user?.nazwa_uzytkownika}</b>: {a.czynnosc} ({STATUS_LABEL[a.status_zad]})</p>
      ))}
    </Modal>
  );
}

function TaskCard({ task, assigns, membersById, me, isGM, t, onOpen, onDragStart, onEdit, onDelete, onSubtask, onPickTheme, onArchive }) {
  const done = task.status === 'ZAKONCZONE';
  const finished = assigns.filter((a) => a.status_zad === 'ZAKONCZONE').length;
  return (
    <div draggable={!done} onDragStart={onDragStart} onClick={(e) => { if (!e.target.closest('select, button')) onPickTheme(task.theme || 'DEFAULT'); }}
      className={`p-3 border rounded-sm space-y-2 ${done ? '' : 'cursor-grab'} ${t.inset}`}>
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
      {done && isGM && <button onClick={() => onArchive(task.id_zadania)} className="text-xs underline">Do archiwum</button>}
    </div>
  );
}

function KanbanBoard({ t, guild, tasksByStatus, archived, assignsByTask, membersById, me, isGM, handlers }) {
  const [dragged, setDragged] = useState(null);
  const [view, setView] = useState('board');
  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-3">
        <h2 className="text-xl font-bold flex-1">{view === 'board' ? 'Tablica zadań' : 'Archiwum'} – {guild?.nazwa}</h2>
        <button onClick={() => setView(view === 'board' ? 'archive' : 'board')} className={`${BTN} border`}>{view === 'board' ? `Archiwum (${archived.length})` : 'Tablica'}</button>
        {isGM && <button onClick={handlers.onNew} className={`${BTN} ${t.btn}`}>+ Nowe zadanie</button>}
      </div>
      {view === 'archive' ? (
        <div className="grid md:grid-cols-3 gap-3">
          {archived.length === 0 && <p className={`text-sm border rounded-sm p-3 ${t.card}`}>Archiwum jest puste.</p>}
          {archived.map((x) => (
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
              <div className="font-semibold text-sm flex justify-between">{label}<span>{tasksByStatus[id].length}</span></div>
              {id === 'ZAKONCZONE' && isGM && tasksByStatus[id].length > 1 && <button onClick={handlers.onArchiveAll} className="text-xs underline">Archiwizuj wszystkie</button>}
              {tasksByStatus[id].map((x) => (
                <TaskCard key={x.id_zadania} task={x} assigns={assignsByTask.get(x.id_zadania) || []} membersById={membersById} me={me} isGM={isGM} t={t}
                  onDragStart={() => setDragged(x.id_zadania)} {...handlers} />
              ))}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}

function GuildTab({ t, themeKey, guilds, currentGuild, members, on }) {
  const [name, setName] = useState('');
  const [desc, setDesc] = useState('');
  const head = (title) => <h2 className={`font-bold border-b pb-1 ${t.line}`}>{title}</h2>;
  if (!currentGuild) {
    return (
      <div className="max-w-3xl mx-auto space-y-8">
        <h1 className="text-2xl font-bold">Nie należysz do żadnej gildii</h1>
        <section className="space-y-2">
          {head('Dołącz do gildii')}
          <ul>
            {guilds.map((g) => (
              <li key={g.id_gildii} className={`py-2 flex items-center gap-3 border-b ${t.line}`}>
                <div className="flex-1">
                  <div className="font-semibold text-sm">🛡️ {g.nazwa}</div>
                  <div className={`text-xs ${t.muted}`}>{g.opis}</div>
                </div>
                <button onClick={() => on.join(g.id_gildii)} className={`${BTN} ${t.btn}`}>Dołącz</button>
              </li>
            ))}
          </ul>
        </section>
        <section className="space-y-2">
          {head('Załóż gildię')}
          <form className="space-y-2 max-w-md" onSubmit={(e) => { e.preventDefault(); on.create(name.trim(), desc.trim()); setName(''); setDesc(''); }}>
            <input required placeholder="Nazwa gildii" value={name} onChange={(e) => setName(e.target.value)} className={`${INPUT} ${t.field}`} />
            <textarea rows={2} placeholder="Opis" value={desc} onChange={(e) => setDesc(e.target.value)} className={`${INPUT} ${t.field}`} />
            <button className={`${BTN} ${t.btn}`}>Utwórz gildię</button>
          </form>
        </section>
      </div>
    );
  }
  return (
    <div className="max-w-3xl mx-auto space-y-8">
      <div>
        <h1 className="text-2xl font-bold">🛡️ {currentGuild.nazwa}</h1>
        {currentGuild.opis && <p className={`text-sm ${t.muted}`}>{currentGuild.opis}</p>}
      </div>
      <section className="space-y-2">
        {head(`Członkowie (${members.length})`)}
        <ul>
          {members.map((m) => (
            <li key={m.id_czlonka} className={`py-2 flex flex-wrap items-center gap-x-4 gap-y-1 border-b text-sm ${t.line}`}>
              <div className="flex-1 min-w-[11rem]">
                <span className={nickClass(m.kolor_nicku, t.dark)}>👤 {m.user?.nazwa_uzytkownika}</span>
                <div className={`text-xs ${t.muted}`}>{getClass(m.klasa_postaci, themeKey)} · {m.punkty_xp} XP</div>
              </div>
              <span>{ROLE_LABEL[m.rola] || m.rola}</span>
              <Gold n={m.wirtualna_waluta} />
            </li>
          ))}
        </ul>
      </section>
    </div>
  );
}

function ShopTab({ t, member, userName, isGM, owned, opisy, onRefresh, onBuy }) {
  const [busy, setBusy] = useState(false);
  const gold = Number(member?.wirtualna_waluta) || 0;
  return (
    <div className="max-w-3xl mx-auto space-y-6">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h1 className="text-2xl font-bold">Sklep</h1>
        <div className="flex flex-wrap items-baseline gap-x-4 text-sm">
          <span className="text-base font-bold">Masz: <Gold n={gold} /></span>
          {isGM && <button disabled={busy} onClick={async () => { setBusy(true); await onRefresh(); setBusy(false); }} className="underline">{busy ? 'Generuję…' : 'Odśwież opisy AI'}</button>}
        </div>
      </div>
      {['FANTASY', 'SCIFI'].map((group) => (
        <section key={group} className="space-y-2">
          <h2 className={`font-bold border-b pb-1 ${t.line}`}>{THEME_LABEL[group]}</h2>
          <ul>
            {REWARDS_CATALOG.filter((r) => r.motyw === group).map((r) => {
          const has = owned.includes(r.id_nagrody);
          const equipped = has && member?.kolor_nicku === r.wartosc;
          return (
            <li key={r.id_nagrody} className={`py-3 grid grid-cols-[5rem_1fr] sm:grid-cols-[5rem_1fr_auto] gap-x-3 gap-y-2 items-center border-b text-sm ${t.line}`}>
              <div className={`h-10 flex items-center justify-center border rounded-sm overflow-hidden ${t.inset}`}><span className={`truncate text-xs ${nickClass(r.wartosc, t.dark)}`}>{userName}</span></div>
              <div className="min-w-0">
                <div className="font-semibold">{r.nazwa}</div>
                <div className={`text-xs ${t.muted}`}>{opisy[r.id_nagrody] || r.opis}</div>
              </div>
              <div className="col-span-2 sm:col-span-1 flex sm:flex-col items-center justify-between gap-2 sm:w-32">
                <b>{has ? 'Masz' : <Gold n={r.koszt} />}</b>
                <button onClick={() => onBuy(r)} disabled={equipped || (!has && gold < r.koszt)} className={`sm:w-full ${BTN} ${t.btn}`}>
                  {equipped ? 'Założone' : has ? 'Załóż' : gold < r.koszt ? 'Za mało złota' : 'Kup i załóż'}
                </button>
              </div>
            </li>
          );
            })}
          </ul>
        </section>
      ))}
    </div>
  );
}

function ProfileTab({ t, user, member, guild }) {
  const row = (label, value) => <div className={`flex justify-between py-1 border-b ${t.line}`}><span className={t.muted}>{label}</span><b>{value}</b></div>;
  const [fantasy, scifi] = (member?.klasa_postaci || '').split(' | ');
  return (
    <div className="max-w-2xl mx-auto space-y-8 text-center">
      <div>
        <h1 className="text-2xl font-bold">👤 <span className={nickClass(member?.kolor_nicku, t.dark)}>{user.nazwa_uzytkownika}</span></h1>
        {member && <div className="text-lg font-semibold">{ROLE_LABEL[member.rola] || member.rola}</div>}
        <div className={`text-sm ${t.muted}`}>{user.email}</div>
      </div>
      {member && (
        <section className="space-y-2">
          <h2 className={`font-bold border-b pb-1 ${t.line}`}>Postać</h2>
          <div className="text-sm max-w-md mx-auto text-left">
            {row('Gildia', guild?.nazwa)}
            {row('Klasa (Fantasy)', fantasy)}
            {row('Klasa (Sci-Fi)', scifi)}
            {row('Doświadczenie', `${member.punkty_xp} XP`)}
            {row('Złoto', <Gold n={member.wirtualna_waluta} />)}
          </div>
        </section>
      )}
    </div>
  );
}

function App() {
  const [data, setData] = useState(EMPTY);
  const [userId, setUserId] = useState(null);
  const [tab, setTab] = useState('kanban');
  const [globalTheme, setGlobalTheme] = useState('DEFAULT');
  const [modal, setModal] = useState(null);
  const [aiDesc, setAiDesc] = useState({});
  const [chosenClass, setChosenClass] = useState(`${FANTASY_CLASSES[0]} | ${SCIFI_CLASSES[0]}`);

  const notify = (title, message) => alert(`${title}: ${message}`);
  const resetSession = () => { setUserId(null); setData(EMPTY); setGlobalTheme('DEFAULT'); setTab('kanban'); setModal(null); setAiDesc({}); };

  const api = async (method, path, body, errorTitle = 'Błąd') => {
    try {
      const res = await fetch(`api.php/${path}`, { method, headers: { 'Content-Type': 'application/json' }, body: method === 'GET' ? undefined : JSON.stringify(body || {}) });
      const json = await res.json();
      if (!json.success) {
        if (json.code === 'AUTH' && userId) resetSession();
        notify(errorTitle, json.error || 'Operacja nie powiodła się.');
      }
      return json;
    } catch (e) {
      notify('Błąd sieci', 'Nie udało się połączyć z serwerem.');
      return null;
    }
  };
  const fetchData = async () => {
    const res = await api('GET', 'dane');
    if (!res?.success) return null;
    const fixed = {};
    for (const [table, keys] of Object.entries(NUMERIC)) {
      fixed[table] = res.data[table].map((row) => { const o = { ...row }; keys.forEach((k) => { if (o[k] != null) o[k] = Number(o[k]); }); return o; });
    }
    setData(fixed);
    return fixed;
  };
  const act = async (method, path, body, after) => {
    const res = await api(method, path, body);
    if (res?.success) {
      await fetchData();
      after?.(res);
    }
    return res;
  };

  const usersById = useMemo(() => new Map(data.uzytkownicy.map((u) => [u.id_uzytkownika, u])), [data.uzytkownicy]);
  const taskById = useMemo(() => new Map(data.zadania.map((z) => [z.id_zadania, z])), [data.zadania]);
  const user = usersById.get(userId);
  const guildId = data.czlonkowie_gildii.find((m) => m.id_uzytkownika === userId)?.id_gildii ?? null;
  const guild = data.gildie.find((g) => g.id_gildii === guildId);
  const members = useMemo(() => data.czlonkowie_gildii.filter((m) => m.id_gildii === guildId).map((m) => ({ ...m, user: usersById.get(m.id_uzytkownika) })), [data.czlonkowie_gildii, guildId, usersById]);
  const membersById = new Map(members.map((m) => [m.id_czlonka, m]));
  const me = members.find((m) => m.id_uzytkownika === userId);
  const isGM = me?.rola === 'MISTRZ_GRY';
  const guildTasks = data.zadania.filter((x) => x.id_gildii === guildId);
  const group = (list, key) => list.reduce((map, x) => map.set(x[key], [...(map.get(x[key]) || []), x]), new Map());
  const assignsByTask = useMemo(() => group(data.przypisanie_zadan, 'id_zadania'), [data.przypisanie_zadan]);
  const tasksByStatus = Object.fromEntries(COLUMNS.map(([id]) => [id, guildTasks.filter((x) => !x.zarchiwizowane && x.status === id).sort((a, b) => a.id_zadania - b.id_zadania)]));
  const archived = guildTasks.filter((x) => x.zarchiwizowane).sort((a, b) => String(b.data_archiwizacji).localeCompare(String(a.data_archiwizacji)));
  const owned = (() => { try { return JSON.parse(me?.zakupione_nagrody || '[]') || []; } catch (e) { return []; } })();
  const theme = buildTheme(globalTheme);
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
    setTab(fresh.czlonkowie_gildii.some((m) => m.id_uzytkownika === res.id_uzytkownika) ? 'kanban' : 'guild');
  };
  const logout = async () => { await api('DELETE', 'sesje'); resetSession(); };

  const taskPayload = (f) => ({
    tytul: f.title.trim(), opis: f.basic.trim(), xp: Number(f.xp) || 0, gold: Number(f.gold) || 0,
    assignments: f.assignments.filter((a) => a.id_czlonka),
  });
  const moveTask = (id, status) => {
    const task = taskById.get(id);
    if (!task || task.status === status) return;
    if (task.status === 'ZAKONCZONE') return notify('Zadanie zamknięte', 'Zakończone zadanie można tylko zarchiwizować.');
    if (status !== 'ZAKONCZONE') return act('PATCH', `zadania/${id}/status`, { status });
    if (!isGM) return notify('Brak uprawnień', 'Tylko Mistrz Gry zatwierdza misję.');
    return act('POST', `zadania/${id}/zatwierdzenie`);
  };
  const deleteTask = async () => {
    const id = modal.task.id_zadania;
    setModal(null);
    await act('DELETE', `zadania/${id}`);
  };
  const refreshDescriptions = async () => {
    const res = await api('POST', `gildie/${guildId}/opisy`, {}, 'Opisy AI');
    if (res?.success) setAiDesc(res.opisy || {});
  };
  const buyReward = (r) => {
    const has = owned.includes(r.id_nagrody);
    if (!has && me.wirtualna_waluta < r.koszt) return notify('Brak złota', 'Nie masz wystarczającej ilości złota.');
    return act('POST', `gildie/${guildId}/zakupy`, { id_nagrody: r.id_nagrody });
  };

  const handlers = {
    onNew: () => setModal({ type: 'task' }),
    onOpen: (id) => setModal({ type: 'detail', id }),
    onMove: moveTask,
    onEdit: (task) => setModal({ type: 'task', task }),
    onDelete: (task) => setModal({ type: 'delete', task }),
    onPickTheme: setGlobalTheme,
    onSubtask: (id_czlonka, id_zadania, status_zad) => act('PATCH', `zadania/${id_zadania}/przypisania/${id_czlonka}`, { status_zad }),
    onArchive: (id_zadania) => act('POST', `zadania/${id_zadania}/archiwum`),
    onArchiveAll: () => act('POST', `gildie/${guildId}/archiwum`),
  };
  const guildActions = {
    create: (nazwa, opis) => act('POST', 'gildie', { nazwa, opis, klasa_postaci: chosenClass }, () => setTab('kanban')),
    join: (id_gildii) => act('POST', `gildie/${id_gildii}/czlonkowie`, { klasa_postaci: chosenClass }, () => setTab('kanban')),
  };

  useEffect(() => {
    if (userId) api('GET', 'opisy').then((res) => res?.success && setAiDesc(res.opisy || {}));
  }, [userId]);

  if (!userId) return <AuthScreen t={theme} onSubmit={handleAuth} />;

  return (
    <div className={`min-h-screen flex flex-col ${theme.page}`}>
      <header className={theme.header}>
        <div className="max-w-6xl mx-auto px-4 py-2 flex flex-wrap items-center gap-x-6 gap-y-1">
          <button onClick={() => setTab('kanban')} className="flex items-center gap-2">
            <Logo theme={theme.key} />
            <span className="font-pixel font-bold text-xl">e-Gildia</span>
          </button>
          <nav className="flex gap-4 flex-1 text-sm">
            {TABS.map(([id, label]) => (
              <button key={id} onClick={() => setTab(id)} className={tab === id ? 'underline underline-offset-4 font-semibold' : 'opacity-80 hover:opacity-100'}>{label}</button>
            ))}
          </nav>
          <div className="flex items-center gap-4 text-sm">
            <span>👤 {user?.nazwa_uzytkownika}</span>
            <button onClick={logout} className="underline">Wyloguj</button>
          </div>
        </div>
        {me && (
          <div className="bg-black/20 text-sm">
            <div className="max-w-6xl mx-auto px-4 py-1 flex flex-wrap gap-x-6 gap-y-0.5">
              {guild && <span>🛡️ {guild.nazwa}</span>}
              <span>Klasa: <b>{getClass(me.klasa_postaci, theme.key)}</b></span>
              <span>XP: <b>{me.punkty_xp}</b></span>
              <span>Złoto: <b><Gold n={me.wirtualna_waluta} /></b></span>
            </div>
          </div>
        )}
      </header>
      <main className="w-full max-w-6xl mx-auto px-4 py-6 flex-1">
        {!guildId && !['guild', 'profile'].includes(tab) && (
          <div className={`border rounded-sm p-6 text-center mb-4 ${theme.card}`}>
            <p className="mb-3">Nie należysz do żadnej gildii.</p>
            <button onClick={() => setTab('guild')} className={`${BTN} ${theme.btn}`}>Przejdź do gildii</button>
          </div>
        )}
        {tab === 'kanban' && guildId && <KanbanBoard t={theme} guild={guild} tasksByStatus={tasksByStatus} archived={archived} assignsByTask={assignsByTask}
          membersById={membersById} me={me} isGM={isGM} handlers={handlers} />}
        {tab === 'guild' && <GuildTab t={theme} themeKey={theme.key} guilds={data.gildie} currentGuild={guild} members={members} on={guildActions} />}
        {tab === 'shop' && guildId && <ShopTab t={theme} member={me} userName={user?.nazwa_uzytkownika} isGM={isGM} owned={owned} opisy={aiDesc} onRefresh={refreshDescriptions} onBuy={buyReward} />}
        {tab === 'profile' && user && <ProfileTab t={theme} user={user} member={me} guild={guild} />}
      </main>

      {modal?.type === 'task' && (
        <TaskModal t={theme} task={modal.task} members={members} onClose={() => setModal(null)} onThemeChange={setGlobalTheme}
          initialAssignments={modal.task ? (assignsByTask.get(modal.task.id_zadania) || []).map((a) => ({ ...a })) : []}
          onGenerate={(p) => api('POST', `gildie/${guildId}/fabula`, p, 'Generator fabuły')}
          onSubmit={(f) => modal.task
            ? act('PATCH', `zadania/${modal.task.id_zadania}`, taskPayload(f), () => setModal(null))
            : act('POST', `gildie/${guildId}/zadania`, { opis_ai: f.ai.trim(), theme: f.theme, ...taskPayload(f) }, () => { setGlobalTheme(f.theme); setModal(null); setTab('kanban'); })} />
      )}
      {modal?.type === 'delete' && (
        <Modal title="Usunąć zadanie?" onClose={() => setModal(null)} t={theme}>
          <p className="text-sm">Zadanie „{modal.task.tytul}” zostanie usunięte. Nie da się tego cofnąć.</p>
          <div className="flex justify-end gap-2">
            <button onClick={() => setModal(null)} className={`${BTN} border`}>Anuluj</button>
            <button onClick={deleteTask} className={`${BTN} bg-red-600 text-white`}>Usuń</button>
          </div>
        </Modal>
      )}
      {openTask && (
        <TaskDetail t={theme} task={openTask} assigns={assignsByTask.get(openTask.id_zadania) || []} membersById={membersById} onClose={() => setModal(null)} />
      )}
    </div>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
